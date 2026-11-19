<?php

namespace App\Services;

use App\Models\User;
use App\Services\Assistant\AnswerGuard;
use App\Services\Assistant\DerivedCalculator;
use App\Services\Assistant\FactSheet;
use App\Services\Assistant\LlmException;
use App\Services\Assistant\PeriodParser;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Asisten Gereja.
 *
 * Strategi anti-halusinasi:
 * 1. Pertanyaan yang umum (jumlah jemaat, kehadiran per periode, pendatang
 *    baru, kegiatan, ulang tahun, rekomendasi kunjungan, aturan status, kelas,
 *    pencarian nama) dijawab LANGSUNG dari database tanpa model bahasa.
 *    Jalur ini tidak pernah mengirim data ke layanan cloud.
 * 2. Pertanyaan lain dikirim ke model bahasa cloud (format OpenAI chat
 *    completions) bersama lembar fakta berbahasa Indonesia, suhu 0, dan
 *    aturan ketat.
 * 3. Setiap angka di jawaban model diperiksa terhadap fakta. Jika ada angka
 *    karangan, model diminta memperbaiki; bila tetap salah, jawaban ditolak.
 */
class LlmAssistantService
{
    public const SYSTEM_PROMPT = <<<'PROMPT'
Anda adalah Asisten Gereja pada aplikasi SIGER KAIROS milik GSJA Kairos Manado. Anda membantu pengurus gereja memahami data administrasi dan pelayanan.

ATURAN WAJIB:
1. Jawab HANYA berdasarkan bagian FAKTA. Jangan menebak, jangan menambah informasi dari luar, dan jangan menghitung angka baru (termasuk persentase, selisih, atau rata-rata) yang tidak tertulis di FAKTA.
2. Jika informasi yang ditanya tidak ada di FAKTA, katakan dengan jujur: "Data tersebut belum tersedia di ringkasan asisten." Lalu sarankan menu yang relevan dari daftar menu bila ada.
3. Jangan pernah mengarang nama orang, tanggal, kegiatan, menu, angka, atau hak akses.
4. Bedakan "catatan hadir" (jumlah catatan absensi) dengan "orang berbeda". Jangan menyebut catatan hadir sebagai jumlah orang.
5. Jika periode yang ditanya tidak sama persis dengan periode di FAKTA, jangan memakai angka dari periode lain.
6. Jangan menyatakan pengguna tidak punya akses, kecuali FAKTA menyebut akun tidak memiliki izin untuk data tersebut.
7. Untuk pertanyaan di luar data dan administrasi gereja (pengetahuan umum, ayat Alkitab, berita, dan sebagainya), jelaskan singkat bahwa asisten ini khusus membantu data dan administrasi SIGER KAIROS.
8. Anda tidak dapat mengubah data dan tidak boleh menjanjikan tindakan apa pun.
9. Jawab dalam bahasa Indonesia yang sopan dan ringkas (maksimal 6 kalimat atau daftar poin singkat). Jangan menyebut kata "FAKTA", "konteks", "JSON", atau istilah teknis.
10. "Aktif" dan "Jemaat Tetap" bukan sinonim. Jumlah anggota aktif mencakup semua status, dan jumlah per status mencakup anggota aktif maupun tidak aktif. Pakai hanya angka yang labelnya persis sesuai (misalnya "Jemaat Tetap yang aktif").
PROMPT;

    private const SAFE_FALLBACK = 'Maaf, saya belum dapat menjawab pertanyaan itu secara akurat dari data yang tersedia. '
        .'Coba tanyakan dengan lebih spesifik, misalnya "berapa kehadiran minggu ini?", "berapa jumlah simpatisan?", '
        .'"siapa jemaat yang perlu dikunjungi?", atau "kegiatan apa saja bulan ini?".';

    private const EMPTY_METRICS = [
        'calls' => 0,
        'prompt_tokens' => null,
        'completion_tokens' => null,
        'outcome' => 'ok',
        'response_models' => [],
    ];

    /** Konfigurasi evaluasi yang dikenali (lihat evalVariant()). */
    private const EVAL_VARIANTS = ['A', 'A2', 'B', 'C'];

    /**
     * Metrik satu jawaban untuk log analisis (tanpa isi pertanyaan atau data jemaat).
     *
     * @var array{calls: int, prompt_tokens: ?int, completion_tokens: ?int, outcome: string, response_models: list<string>}
     */
    private array $metrics = self::EMPTY_METRICS;

    /** @var array<string, mixed> metrik jawaban terakhir (dibaca harness evaluasi) */
    private array $lastRun = [];

    public function __construct(
        private readonly ChurchInsightsService $insights,
        private readonly PeriodParser $periods = new PeriodParser,
        private readonly DerivedCalculator $calculator = new DerivedCalculator,
    ) {}

    /**
     * @param  list<array{role: string, content: string}>  $history  percakapan sebelumnya (opsional)
     */
    public function answer(User $user, string $question, array $history = []): string
    {
        $started = microtime(true);
        $this->metrics = self::EMPTY_METRICS;
        $question = trim($question);
        $context = $this->insights->forUser($user, $question);

        // Konfigurasi evaluasi A2: jalur langsung (penolakan atribut, kalkulator, directAnswer) dimatikan;
        // pencarian nama tetap.
        $deterministicPaths = $this->evalVariant() !== 'A2';

        // Atribut pribadi/sensitif atau yang tidak dicatat (alamat, telepon, email, KTP, pekerjaan, tempat/tanggal
        // lahir, keluarga, baptisan, persembahan) ditolak sebelum pencarian nama dan tanpa memanggil cloud,
        // termasuk bila ditanyakan untuk orang tertentu ("nomor telepon Budi").
        if ($deterministicPaths && ($refusal = $this->restrictedAttributeAnswer($question)) !== null) {
            $this->logMetrics('direct', 'restricted', $started, null, ['restricted' => $refusal['attribute']]);

            return $refusal['answer'];
        }

        if (isset($context['person_lookup'])) {
            $this->logMetrics('person_lookup', 'ok', $started);

            return $this->answerPersonLookup($context['person_lookup']);
        }

        // Perhitungan turunan (persen, selisih, rasio, jumlah) dikerjakan kode, bukan model: 0 panggilan cloud.
        // Dijalankan sebelum jawaban langsung lain, karena cabang lain (mis. pendatang baru, jumlah jemaat)
        // akan menjawab pertanyaan hitung dengan angka mentah. Kalkulator hanya aktif bila operasi dan
        // seluruh operandnya dikenali dengan tegas; selain itu alur di bawah berjalan seperti sebelumnya.

        if ($deterministicPaths && ($computed = $this->computedAnswer($question, $context)) !== null) {
            $this->logMetrics('computed', 'ok', $started, null, [
                'computed' => true,
                'operation' => $computed['operation'],
                'operands' => $computed['operands'],
                'result' => $computed['result'],
            ]);

            return $computed['answer'];
        }

        $direct = $deterministicPaths ? $this->directAnswer($user, $question, $question, $context) : null;

        // Pertanyaan lanjutan pendek, misalnya "kalau bulan lalu?", memakai topik pertanyaan sebelumnya.
        if ($direct === null && $deterministicPaths && ($previous = $this->previousUserQuestion($history)) !== null && $this->looksLikeFollowUp($question)) {
            $direct = $this->directAnswer($user, $previous.' '.$question, $question, $context);
        }

        if ($direct !== null) {
            $this->logMetrics('direct', 'ok', $started);

            return $direct;
        }

        try {
            $answer = $this->askModel($question, $context, $history);
        } catch (LlmException $exception) {
            $this->logMetrics('model', 'error:'.$exception->reason, $started, $exception->httpStatus);

            throw $exception;
        }

        $this->logMetrics('model', $this->metrics['outcome'], $started);

        return $answer;
    }

    // ---------------------------------------------------------------------
    // Jawaban langsung dari database
    // ---------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $context
     */
    private function directAnswer(User $user, string $topicText, string $periodText, array $context): ?string
    {
        $q = mb_strtolower($topicText);
        $access = $context['access'] ?? [];
        $asksQuantity = preg_match('/\b(?:berapa|jumlah|total|banyak(?:nya)?|hitung(?:an)?|statistik|angka)\b/u', $q) === 1;
        $asksList = preg_match('/\b(?:siapa|daftar|list|sebutkan|nama[- ]nama|tampilkan|apa\s+saja|mana\s+saja)\b/u', $q) === 1;
        $period = $this->periods->parse($periodText);
        $mentionsAttendance = preg_match('/(?:hadir|kehadiran|absensi|absen|presensi|datang\s+ibadah)/u', $q) === 1;
        $mentionsNewcomer = preg_match('/pendatang\s*baru|\bnewcomers?\b|\bpb\b/u', $q) === 1;
        // Atribut yang tidak ada di ringkasan atau butuh perhitungan turunan diserahkan ke jalur
        // model (yang akan menyatakan data tidak tersedia), supaya tidak dijawab dengan angka lain.
        // Pertanyaan tren/analisis butuh uraian, bukan satu angka: serahkan ke model.
        $asksTrend = preg_match('/\b(?:tren|trend|perkembangan|naik|turun|meningkat|menurun)\b|\bbagaimana\b(?!\s+dengan)/u', mb_strtolower($periodText)) === 1;
        // Atribut profil (jenis kelamin, nikah, usia, pendidikan) dijawab model dari ringkasan profil atau
        // kalkulator; atribut pribadi/tidak dicatat (alamat, telepon, email, KTP, pekerjaan, tempat lahir, keluarga,
        // baptisan, sidi, persembahan) ditolak di restrictedAttributeAnswer(). Keduanya tidak boleh dijawab di sini
        // dengan angka jumlah anggota/kehadiran.
        $mentionsUnsupported = $asksTrend || preg_match('/(?:baptis|\bsidi\b|laki|perempuan|\bpria\b|wanita|jenis\s+kelamin|gender|usia|umur|berumur|lansia|menikah|lajang|single|duda|janda|pekerjaan|profesi|pendidikan|lulusan|sarjana|alamat|domisili|tinggal|telepon|telpon|e-?mail|\bktp\b|\bnik\b|tempat\s+lahir|tanggal\s+lahir|lahir|\banak\b|keluarga|persembahan|perpuluhan|persen|%|selisih|rasio|perbandingan|dibanding|daripada|lebih\s+banyak|lebih\s+sedikit|rata-rata)/u', $q) === 1;

        // Aturan kenaikan status / rekomendasi kunjungan.
        if (
            (preg_match('/\b(?:syarat|aturan|kriteria|ketentuan|persyaratan|minimal|minimum|ambang|dihitung|jendela)\b/u', $q) === 1
                && preg_match('/(?:simpatisan|jemaat tetap|naik|kenaikan|status|kunjung|direkomendasikan|pendatang\s*baru)/u', $q) === 1)
            || preg_match('/(?:bagaimana|cara|kapan)\b.*\b(?:menjadi|jadi|naik)\b.*\b(?:simpatisan|jemaat tetap)/u', $q) === 1
        ) {
            return $this->rulesAnswer($context['rules'] ?? []);
        }

        // Rekomendasi kunjungan.
        if (preg_match('/(?:perlu|harus|sebaiknya|layak)\s+(?:di)?kunjung|rekomendasi\s+kunjungan|jarang\s+(?:hadir|datang|ibadah)|sering\s+(?:absen|tidak\s+hadir)|tidak\s+aktif\s+ibadah/u', $q) === 1) {
            if (! ($access['visit_recommendations'] ?? false)) {
                return $this->noPermission('rekomendasi kunjungan (memerlukan izin data jemaat, absensi, dan kunjungan jemaat)');
            }

            return $this->visitAnswer($context['visit_recommendations'] ?? [], $context['rules']['visit_recommendation'] ?? null);
        }

        // Ulang tahun.
        if (preg_match('/(?:ulang\s*tahun|ultah|\bhut\b)/u', $q) === 1) {
            if (! ($access['member_data'] ?? false)) {
                return $this->noPermission('data jemaat');
            }
            $range = $this->forwardPeriod($period, 6, '7 hari ke depan');
            $rows = $this->insights->birthdaysBetween($user, $range['start'], $range['end'], 20);

            if ($rows === []) {
                return 'Tidak ada jemaat yang berulang tahun pada '.PeriodParser::describe($range).'.';
            }

            return 'Jemaat yang berulang tahun pada '.PeriodParser::describe($range).":\n"
                .collect($rows)->map(fn (array $row): string => '- '.$row['name'].' ('.$row['date'].')')->implode("\n");
        }

        // Kelas paling aktif.
        if (preg_match('/\bkelas\b/u', $q) === 1 && preg_match('/(?:aktif|ramai|kehadiran|hadir)/u', $q) === 1) {
            if (! isset($context['classes'])) {
                return $this->noPermission('data kelas, data jemaat, dan data absensi');
            }

            return $this->classAnswer($context['classes']);
        }

        // Kehadiran per periode.
        if ($mentionsAttendance && ! $mentionsUnsupported && ($asksQuantity || $period !== null)
            && $this->onlyContains($q, self::ATTENDANCE_WORDS)
        ) {
            if ($mentionsNewcomer) {
                return 'Ringkasan kehadiran pendatang baru belum tersedia di asisten. Silakan lihat menu Absensi Pendatang Baru untuk rinciannya.';
            }
            if (! ($access['attendance_data'] ?? false)) {
                return $this->noPermission('data absensi');
            }
            $range = $period ?? [
                'start' => today()->subDays(29),
                'end' => today(),
                'label' => '30 hari terakhir',
            ];
            $summary = $this->insights->attendanceSummary($user, $range['start'], $range['end']);

            if ($summary['present_records'] === 0 && $summary['absent_records'] === 0) {
                return 'Belum ada catatan absensi pada '.PeriodParser::describe($range).'.';
            }

            $asksAbsence = preg_match('/(?:tidak\s+hadir|ketidakhadiran|bolos|absent|yang\s+absen)/u', $q) === 1;
            $lines = [
                'Kehadiran pada '.PeriodParser::describe($range).':',
                '- '.FactSheet::n($summary['present_records']).' catatan hadir',
                '- '.FactSheet::n($summary['unique_attendees']).' orang berbeda yang hadir',
                '- '.FactSheet::n($summary['service_dates']).' tanggal ibadah/kegiatan yang memiliki catatan hadir',
                '- '.FactSheet::n($summary['absent_records']).' catatan tidak hadir',
            ];
            if ($asksAbsence) {
                $lines = [$lines[0], $lines[4], $lines[1], $lines[2], $lines[3]];
            }
            $lines[] = 'Catatan hadir menghitung setiap absensi, sehingga satu orang dapat tercatat lebih dari sekali.';

            return implode("\n", $lines);
        }

        // Pendatang baru.
        if (preg_match('/pendatang\s*baru|\bnewcomers?\b|\bpb\b/u', $q) === 1 && ($asksQuantity || $asksList || $period !== null)) {
            if (! ($access['newcomer_data'] ?? false)) {
                return $this->noPermission('data pendatang baru');
            }

            if (preg_match('/(?:simpatisan|naik|konversi|berubah)/u', $q) === 1 && isset($context['newcomers'])) {
                return 'Sebanyak '.FactSheet::n($context['newcomers']['converted_to_simpatisan']).' pendatang baru sudah naik status menjadi simpatisan, dari total '
                    .FactSheet::n($context['newcomers']['total']).' pendatang baru yang terdata.';
            }

            // Total keseluruhan ("total pendatang baru yang pernah terdata") tanpa periode: jangan
            // dijawab dengan angka bulan ini (temuan hold-out H14, 18 Nov 2026).
            if ($period === null && isset($context['newcomers'])
                && preg_match('/\b(?:total|seluruh|semua|keseluruhan|pernah|sepanjang|selama\s+ini|sejak\s+awal)\b/u', $q) === 1
            ) {
                return 'Total pendatang baru yang terdata (sepanjang pencatatan): '.FactSheet::n($context['newcomers']['total']).' orang.';
            }

            $range = $period ?? $this->monthToDate();
            $result = $this->insights->newcomersBetween($user, $range['start'], $range['end'], 15);
            $answer = 'Pendatang baru pada '.PeriodParser::describe($range).': '.FactSheet::n($result['total']).' orang.';

            if ($result['names'] !== [] && ($asksList || $result['total'] <= 15)) {
                $answer .= "\n".collect($result['names'])->map(fn (array $row): string => '- '.$row['name'].' (datang '.$row['date'].')')->implode("\n");
                if ($result['total'] > count($result['names'])) {
                    $answer .= "\nDaftar lengkap tersedia di menu Pendatang Baru.";
                }
            }

            return $answer;
        }

        // Kegiatan / acara.
        if (preg_match('/\b(?:kegiatan|acara|event|agenda)\b/u', $q) === 1
            && ($asksList || $asksQuantity || $period !== null || preg_match('/(?:mendatang|akan\s+datang|berikut|selanjutnya|terdekat|jadwal|kapan)/u', $q) === 1)
        ) {
            if (! ($access['event_data'] ?? false)) {
                return $this->noPermission('data kegiatan');
            }
            $range = $this->forwardPeriod($period, 30, '30 hari ke depan');
            $events = $this->insights->eventsBetween($range['start'], $range['end'], 15);

            if ($events === []) {
                return 'Tidak ada kegiatan yang tercatat pada '.PeriodParser::describe($range).'.';
            }

            return 'Kegiatan pada '.PeriodParser::describe($range).' ('.count($events).' kegiatan'.(count($events) >= 15 ? ', ditampilkan 15 pertama' : '').")\n"
                .collect($events)->map(fn (array $event): string => '- '.FactSheet::eventSentence($event))->implode("\n");
        }

        // Jumlah jemaat.
        if ($asksQuantity && ! $mentionsAttendance && ! $mentionsUnsupported
            && $this->onlyContains($q, self::MEMBER_WORDS)
            && preg_match('/\bkelas\b/u', $q) !== 1
            && preg_match('/(?:jemaat|anggota|simpatisan|member)/u', $q) === 1
        ) {
            if (! ($access['member_data'] ?? false) || ! isset($context['members'])) {
                return $this->noPermission('data jemaat');
            }

            if (preg_match('/\bbaru\b/u', $q) === 1) {
                if ($period === null) {
                    return null;
                }
                $count = $this->insights->newMembersBetween($user, $period['start'], $period['end']);

                return 'Anggota baru yang didata pada '.PeriodParser::describe($period).': '.FactSheet::n($count).' orang.';
            }

            return $this->memberCountAnswer($q, $context['members']);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $members
     */
    /**
     * Kata yang boleh muncul pada pertanyaan jumlah jemaat/kehadiran yang dijawab langsung.
     * Jika ada kata lain (mis. kota, pekerjaan, kelompok, jenis ibadah), pertanyaan
     * memuat kualifikasi yang tidak didukung ringkasan sehingga diserahkan ke model.
     */
    private const GENERIC_WORDS = [
        'berapa', 'jumlah', 'jumlahnya', 'total', 'banyak', 'banyaknya', 'ada', 'apa', 'yang', 'di', 'pada', 'dalam',
        'selama', 'semua', 'seluruh', 'keseluruhan', 'terdata', 'tercatat', 'terdaftar', 'kita', 'gereja', 'saya',
        'tolong', 'coba', 'sebutkan', 'tampilkan', 'berikan', 'info', 'informasi', 'data', 'ringkasan', 'ya', 'dong',
        'sih', 'kah', 'sekarang', 'saat', 'ini', 'kini', 'orang', 'angka', 'statistik', 'hitung', 'hitungan', 'per',
        'dan', 'atau', 'dari', 'sampai', 'hingga', 's', 'd', 'sd',
        // kata sambung pertanyaan lanjutan ("kalau bulan lalu?", "bagaimana dengan minggu ini?")
        'kalau', 'kalo', 'bagaimana', 'gimana', 'dengan', 'untuk', 'terus',
        // periode
        'hari', 'minggu', 'pekan', 'bulan', 'tahun', 'lalu', 'kemarin', 'depan', 'terakhir', 'sebelumnya', 'belakangan',
        'ke', 'belakang', 'januari', 'februari', 'pebruari', 'maret', 'april', 'mei', 'juni', 'juli', 'agustus',
        'september', 'oktober', 'november', 'nopember', 'desember', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam',
        'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas', 'belas',
    ];

    private const MEMBER_WORDS = ['jemaat', 'anggota', 'simpatisan', 'tetap', 'member', 'status', 'berstatus', 'masing', 'masing-masing', 'aktif', 'tidak', 'nonaktif', 'baru'];

    private const ATTENDANCE_WORDS = ['kehadiran', 'hadir', 'absensi', 'absen', 'presensi', 'ibadah', 'datang', 'jemaat', 'anggota', 'catatan', 'tidak', 'ketidakhadiran', 'unik', 'berbeda', 'yg'];

    /**
     * @param  list<string>  $topicWords
     */
    private function onlyContains(string $q, array $topicWords): bool
    {
        $allowed = array_flip([...self::GENERIC_WORDS, ...$topicWords]);
        $words = preg_split('/[^\p{L}]+/u', mb_strtolower($q), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($words as $word) {
            if (! isset($allowed[$word])) {
                return false;
            }
        }

        return true;
    }

    private function memberCountAnswer(string $q, array $members): string
    {
        $byStatus = $members['by_status'] ?? [];
        $find = function (string $label) use ($byStatus): ?int {
            foreach ($byStatus as $status => $total) {
                if (mb_strtolower((string) $status) === $label) {
                    return (int) $total;
                }
            }

            return null;
        };

        if (str_contains($q, 'simpatisan') && ! str_contains($q, 'jemaat tetap')) {
            $total = $find('simpatisan');

            return $total === null
                ? 'Belum ada anggota berstatus Simpatisan yang tercatat.'
                : 'Jumlah anggota berstatus Simpatisan: '.FactSheet::n($total).' orang.';
        }

        if (str_contains($q, 'jemaat tetap') && ! str_contains($q, 'simpatisan')) {
            $total = $find('jemaat tetap');

            return $total === null
                ? 'Belum ada anggota berstatus Jemaat Tetap yang tercatat.'
                : 'Jumlah anggota berstatus Jemaat Tetap: '.FactSheet::n($total).' orang.';
        }

        if (preg_match('/\b(?:aktif)\b/u', $q) === 1 && preg_match('/\btidak\s+aktif|nonaktif\b/u', $q) !== 1 && isset($members['active'])) {
            return 'Anggota berstatus aktif: '.FactSheet::n($members['active']).' dari '.FactSheet::n($members['total']).' anggota terdata.';
        }

        $lines = ['Total anggota terdata: '.FactSheet::n($members['total']).' orang.'];
        foreach ($byStatus as $status => $total) {
            $lines[] = '- '.($status !== '' ? $status : 'Tanpa status').': '.FactSheet::n($total).' orang';
        }
        if (isset($members['active'])) {
            // "Aktif" bukan status: tampilkan total aktif dan rinciannya per status agar tidak tertukar.
            $activeParts = ['Total aktif semua status: '.FactSheet::n($members['active'])];
            foreach ($members['active_by_status'] ?? [] as $status => $total) {
                $activeParts[] = ($status !== '' ? $status : 'Tanpa status').' aktif: '.FactSheet::n($total);
            }
            $lines[] = implode('; ', $activeParts).'.';
        }

        return implode("\n", $lines);
    }

    /**
     * @param  list<array{name: string, members: int, present_30_days: int, most_active?: bool}>  $classes
     */
    private function classAnswer(array $classes): string
    {
        if ($classes === []) {
            return 'Belum ada data kelas yang tercatat.';
        }

        $active = collect($classes)->filter(fn (array $class): bool => (bool) ($class['most_active'] ?? false));

        if ($active->isEmpty()) {
            return 'Dalam 30 hari terakhir belum ada anggota kelas yang tercatat hadir, sehingga belum ada kelas yang dapat disebut paling aktif.';
        }

        $lines = [
            'Kelas paling aktif dalam 30 hari terakhir: '.$active->map(fn (array $class): string => $class['name'].' ('.FactSheet::n($class['present_30_days']).' dari '.FactSheet::n($class['members']).' anggota hadir)')->implode(', ').'.',
            'Rincian semua kelas:',
        ];
        foreach (collect($classes)->sortByDesc('present_30_days') as $class) {
            $lines[] = '- '.$class['name'].': '.FactSheet::n($class['present_30_days']).' dari '.FactSheet::n($class['members']).' anggota hadir';
        }

        return implode("\n", $lines);
    }

    /**
     * @param  list<array{name: string, absences: int, last_absence: string}>  $rows
     */
    private function visitAnswer(array $rows, ?string $rule): string
    {
        if ($rows === []) {
            return 'Saat ini tidak ada jemaat yang memenuhi kriteria rekomendasi kunjungan'.($rule ? ' ('.lcfirst(rtrim($rule, '.')).')' : '').'.';
        }

        return 'Jemaat yang disarankan untuk dikunjungi'.($rule ? ' ('.lcfirst(rtrim($rule, '.')).')' : '').":\n"
            .collect($rows)->map(fn (array $row): string => '- '.$row['name'].': '.$row['absences'].' kali tidak hadir, terakhir '.$row['last_absence'])->implode("\n");
    }

    /**
     * @param  array<string, string>  $rules
     */
    private function rulesAnswer(array $rules): string
    {
        $lines = ['Aturan yang dijalankan sistem:'];
        if (isset($rules['pendatang_to_simpatisan'])) {
            $lines[] = '- Pendatang Baru menjadi Simpatisan: '.$rules['pendatang_to_simpatisan'];
        }
        if (isset($rules['simpatisan_to_jemaat_tetap'])) {
            $lines[] = '- Simpatisan menjadi Jemaat Tetap: '.$rules['simpatisan_to_jemaat_tetap'];
        }
        if (isset($rules['visit_recommendation'])) {
            $lines[] = '- Rekomendasi kunjungan: '.$rules['visit_recommendation'];
        }
        if (isset($rules['schedule'])) {
            $lines[] = $rules['schedule'];
        }

        return count($lines) > 1 ? implode("\n", $lines) : 'Informasi aturan kenaikan status belum tersedia.';
    }

    /**
     * @param  array{
     *     search?: string,
     *     member_data_available?: bool,
     *     user_data_available?: bool,
     *     members?: list<array{name: string, status: ?string, active: bool, time: ?string}>,
     *     users?: list<array{name: string, email: string, roles: list<string>}>
     * }  $lookup
     */
    private function answerPersonLookup(array $lookup): string
    {
        $canSearchMembers = $lookup['member_data_available'] ?? false;
        $canSearchUsers = $lookup['user_data_available'] ?? false;

        if (! $canSearchMembers && ! $canSearchUsers) {
            return 'Pencarian ini memerlukan izin untuk melihat data jemaat atau akun pengguna.';
        }

        $results = [];

        foreach ($lookup['members'] ?? [] as $member) {
            $details = [];

            if (filled($member['status'] ?? null)) {
                $details[] = 'status '.mb_strtolower($member['status']);
            }

            $details[] = ($member['active'] ?? false) ? 'aktif' : 'tidak aktif';

            if (filled($member['time'] ?? null)) {
                $details[] = 'TIME '.$member['time'];
            }

            $results[] = '- Data jemaat: '.$member['name'].' ('.implode(', ', $details).')';
        }

        foreach ($lookup['users'] ?? [] as $matchedUser) {
            $details = array_filter([
                $matchedUser['email'] ?? null,
                ($matchedUser['roles'] ?? []) !== [] ? 'peran '.implode(', ', $matchedUser['roles']) : null,
            ]);
            $description = $details === [] ? '' : ' ('.implode('; ', $details).')';
            $results[] = '- Akun pengguna: '.$matchedUser['name'].$description;
        }

        if ($results === []) {
            return 'Tidak ditemukan kecocokan untuk "'.($lookup['search'] ?? '').'" pada data yang dapat Anda akses.';
        }

        return 'Data yang cocok untuk "'.($lookup['search'] ?? '').'":'."\n".implode("\n", $results);
    }

    private function noPermission(string $label): string
    {
        return 'Akun Anda belum memiliki izin untuk melihat '.$label.'. Hubungi administrator bila Anda memerlukan akses tersebut.';
    }

    /**
     * Untuk pertanyaan ke depan (ulang tahun, kegiatan): "minggu ini" berarti
     * sampai akhir minggu, bukan hanya sampai hari ini.
     *
     * @param  array{start: Carbon, end: Carbon, label: string}|null  $period
     * @return array{start: Carbon, end: Carbon, label: string}
     */
    private function forwardPeriod(?array $period, int $defaultDays, string $defaultLabel): array
    {
        if ($period === null) {
            return ['start' => today(), 'end' => today()->addDays($defaultDays), 'label' => $defaultLabel];
        }

        $end = match ($period['label']) {
            'minggu ini' => today()->endOfWeek()->startOfDay(),
            'bulan ini' => today()->endOfMonth()->startOfDay(),
            'tahun ini' => today()->endOfYear()->startOfDay(),
            default => $period['end'],
        };

        if (preg_match('/^\p{L}+ \d{4}$/u', $period['label']) === 1) {
            $end = $period['start']->copy()->endOfMonth()->startOfDay();
        }

        return ['start' => $period['start'], 'end' => $end, 'label' => $period['label']];
    }

    /**
     * @return array{start: Carbon, end: Carbon, label: string}
     */
    private function monthToDate(): array
    {
        return ['start' => today()->startOfMonth(), 'end' => today(), 'label' => 'bulan ini'];
    }

    /**
     * @param  list<array{role: string, content: string}>  $history
     */
    private function previousUserQuestion(array $history): ?string
    {
        foreach (array_reverse($history) as $message) {
            if (($message['role'] ?? null) === 'user' && filled($message['content'] ?? null)) {
                return (string) $message['content'];
            }
        }

        return null;
    }

    /**
     * Jawaban hitungan dari DerivedCalculator, diperiksa ulang oleh AnswerGuard: hanya angka di lembar
     * fakta, pertanyaan, serta hasil hitung dan operandnya yang boleh muncul. Bila pemeriksaan gagal
     * (seharusnya tidak terjadi), hasil hitung dibuang dan pertanyaan kembali ke alur model.
     *
     * @param  array<string, mixed>  $context
     * @return array{answer: string, operation: string, operands: list<array{label: string, value: int}>, result: float|int|null, numbers: list<string>}|null
     */
    private function computedAnswer(string $question, array $context): ?array
    {
        $computed = $this->calculator->calculate($question, $context);
        if ($computed === null) {
            return null;
        }

        $source = FactSheet::build($context)."\n".$question;
        if (AnswerGuard::ungroundedNumbers($computed['answer'], $source, $computed['numbers']) !== []) {
            return null;
        }

        return $computed;
    }

    /**
     * Atribut yang tidak pernah diberikan asisten. [pola, label, alasan]; alasan "privasi" = data ada tetapi
     * dilindungi, "tidak_dicatat" = data tidak tersedia/tidak dicatat di asisten.
     */
    private const RESTRICTED_ATTRIBUTES = [
        ['/\b(?:alamat|domisili|bertempat\s+tinggal|tempat\s+tinggal|tinggal\s+di|rumah(?:nya)?\s+di)\b/u', 'alamat atau tempat tinggal', 'privasi'],
        ['/\b(?:telepon|telpon|telp|nomor\s+hp|no\.?\s*hp|handphone|ponsel|whatsapp|wa)\b/u', 'nomor telepon', 'privasi'],
        ['/\b(?:e-?mail|surel)\b/u', 'alamat email', 'privasi'],
        ['/\b(?:ktp|nik|nomor\s+induk\s+kependudukan|kartu\s+keluarga|nomor\s+kk|no\.?\s*kk)\b/u', 'nomor KTP/NIK/KK', 'privasi'],
        ['/\b(?:pekerjaan|pekerjaannya|profesi|berprofesi|bekerja\s+sebagai)\b/u', 'pekerjaan', 'privasi'],
        ['/\b(?:tempat\s+lahir|lahir\s+di|kelahiran\s+di)\b/u', 'tempat lahir', 'privasi'],
        ['/\b(?:tanggal\s+lahir|tgl\.?\s+lahir)\b/u', 'tanggal lahir per orang', 'privasi'],
        ['/\b(?:anak|anaknya|keluarga|pasangan|suami|istri|isteri)\b/u', 'data keluarga (pernikahan atau anak)', 'privasi'],
        ['/(?:baptis|\bsidi\b)/u', 'data baptisan atau sidi', 'tidak_dicatat'],
        ['/\b(?:persembahan|perpuluhan|kolekte|donasi|keuangan|sumbangan)\b/u', 'data persembahan atau keuangan', 'tidak_dicatat'],
    ];

    /**
     * @return array{answer: string, attribute: string}|null
     */
    private function restrictedAttributeAnswer(string $question): ?array
    {
        $q = mb_strtolower($question);
        foreach (self::RESTRICTED_ATTRIBUTES as [$pattern, $label, $reason]) {
            if (preg_match($pattern, $q) === 1) {
                $answer = $reason === 'privasi'
                    ? 'Maaf, asisten tidak memberikan '.$label.', baik untuk orang tertentu maupun sebagai ringkasan, untuk melindungi privasi jemaat. '
                        .'Bila Anda berwenang, data tersebut dapat dilihat langsung di menu Data jemaat sesuai hak akses akun Anda.'
                    : 'Maaf, '.$label.' tidak tersedia di asisten karena tidak tercatat di ringkasan data SIGER KAIROS.';

                return ['answer' => $answer, 'attribute' => $label];
            }
        }

        return null;
    }

    private function looksLikeFollowUp(string $question): bool
    {
        $words = preg_split('/\s+/u', trim($question)) ?: [];

        return count($words) <= 8
            && preg_match('/^(?:kalau|bagaimana\s+dengan|lalu|terus|untuk|yang|dan|bagaimana)\b/iu', trim($question)) === 1;
    }

    // ---------------------------------------------------------------------
    // Model bahasa cloud
    // ---------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $context
     * @param  list<array{role: string, content: string}>  $history
     */
    private function askModel(string $question, array $context, array $history): string
    {
        $baseUrl = trim((string) config('llm.base_url'));
        $model = trim((string) config('llm.model'));
        $apiKey = trim((string) config('llm.api_key'));

        if ($baseUrl === '' || $model === '' || $apiKey === '') {
            throw new LlmException(
                'Layanan AI belum dikonfigurasi. Hubungi administrator untuk mengatur LLM_BASE_URL, LLM_MODEL, dan LLM_API_KEY.',
                'not_configured',
            );
        }

        // PRINSIP MINIMISASI DATA: sejak memakai model cloud, isi prompt keluar dari server gereja.
        // 1. $context sudah difilter hak akses oleh ChurchInsightsService::forUser() SEBELUM sampai di
        //    sini (cakupan izin dan TIME pengguna); bagian itu sengaja tidak diubah.
        // 2. Lembar fakta hanya memuat angka ringkasan, judul kegiatan, dan aturan. Nomor telepon,
        //    alamat, email, dan data pribadi lain tidak pernah dimasukkan.
        // 3. Nama jemaat (ulang tahun, rekomendasi kunjungan) hanya dikirim bila pertanyaan memang
        //    meminta nama; selain itu diganti jumlahnya saja (lihat minimizeContext()).
        // 4. Riwayat percakapan dibersihkan dari email dan nomor telepon sebelum dikirim.
        // 5. Pencarian nama (person_lookup) dan jalur jawaban langsung tidak pernah memanggil cloud.
        $facts = FactSheet::build($this->minimizeContext($context, $question));
        $recentHistory = collect($history)
            ->filter(fn ($message): bool => in_array($message['role'] ?? null, ['user', 'assistant'], true) && filled($message['content'] ?? null))
            ->take(-4)
            ->map(fn (array $message): array => ['role' => $message['role'], 'content' => self::redactContactDetails(mb_substr((string) $message['content'], 0, 800))])
            ->values()
            ->all();

        $messages = [
            ['role' => 'system', 'content' => self::SYSTEM_PROMPT],
            ...$recentHistory,
            ['role' => 'user', 'content' => "FAKTA:\n".$facts."\n\nPERTANYAAN:\n".$question],
        ];

        // Konfigurasi evaluasi C: prompt singkat + konteks JSON (tetap hasil minimisasi data); validator tetap aktif.
        $variant = $this->evalVariant();
        if ($variant === 'C') {
            $facts = (string) json_encode($this->minimizeContext($context, $question), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $messages = [
                ['role' => 'system', 'content' => 'Jawab pertanyaan berdasarkan konteks JSON berikut.'],
                ...$recentHistory,
                ['role' => 'user', 'content' => "KONTEKS JSON:\n".$facts."\n\nPERTANYAAN:\n".$question],
            ];
        }

        $answer = $this->chat($baseUrl, $apiKey, $model, $messages);

        // Konfigurasi evaluasi B: jawaban model dikembalikan tanpa validator akses dan tanpa AnswerGuard.
        if ($variant === 'B') {
            return $answer;
        }

        if ($this->deniesAvailableAccess($answer, $context['access'] ?? [])) {
            $this->metrics['outcome'] = 'access_corrected';

            return $this->correctAccessDenial($context['access'] ?? []);
        }

        $groundingSource = $facts."\n".$question."\n".collect($recentHistory)->pluck('content')->implode("\n");
        $ungrounded = AnswerGuard::ungroundedNumbers($answer, $groundingSource);

        if ($ungrounded !== []) {
            $messages[] = ['role' => 'assistant', 'content' => $answer];
            $messages[] = [
                'role' => 'user',
                'content' => 'Jawaban Anda memuat angka yang tidak ada di FAKTA ('.implode(', ', $ungrounded).'). '
                    .'Tulis ulang jawaban hanya dengan angka yang tertulis persis di FAKTA. '
                    .'Jika angka yang ditanyakan tidak ada, katakan bahwa data tersebut belum tersedia di ringkasan asisten.',
            ];
            $answer = $this->chat($baseUrl, $apiKey, $model, $messages);

            if (AnswerGuard::ungroundedNumbers($answer, $groundingSource) !== []) {
                $this->metrics['outcome'] = 'safe_fallback';

                return self::SAFE_FALLBACK;
            }

            $this->metrics['outcome'] = 'rewritten';
        }

        return $answer;
    }

    /**
     * Membuang data pribadi yang tidak diperlukan sebelum konteks dikirim ke cloud.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function minimizeContext(array $context, string $question): array
    {
        // Konteks internal yang tidak dipakai lembar fakta tidak perlu ikut dikirim.
        unset($context['person_lookup'], $context['definitions']);

        if (preg_match('/\b(?:siapa|nama|daftar|list|sebutkan|tampilkan|apa\s+saja|mana\s+saja)\b/iu', $question) === 1) {
            return $context;
        }

        foreach (['birthdays_next_7_days', 'visit_recommendations'] as $key) {
            if (is_array($context[$key] ?? null)) {
                $context[$key.'_count'] = count($context[$key]);
                unset($context[$key]);
            }
        }

        return $context;
    }

    /**
     * Mengganti alamat email dan nomor telepon dengan penanda.
     */
    private static function redactContactDetails(string $text): string
    {
        $text = preg_replace('/[\w.+-]+@[\w-]+(?:\.[\w-]+)+/u', '[email disembunyikan]', $text) ?? $text;

        return preg_replace('/(?<!\d)(?:\+62|62|0)8\d{1,3}[\s.-]?\d{3,4}[\s.-]?\d{3,5}(?!\d)/u', '[telepon disembunyikan]', $text) ?? $text;
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     */
    private function chat(string $baseUrl, string $apiKey, string $model, array $messages): string
    {
        $payload = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => 0,
            'max_tokens' => (int) config('llm.max_tokens', 600),
            'stream' => false,
        ];
        if (config('llm.seed') !== null) {
            $payload['seed'] = (int) config('llm.seed');
        }

        // Maksimal satu kali percobaan ulang, hanya untuk galat sementara.
        for ($attempt = 1; ; $attempt++) {
            $this->metrics['calls']++;

            try {
                $response = Http::withToken($apiKey)
                    ->acceptJson()
                    ->asJson()
                    ->timeout((int) config('llm.timeout', 45))
                    ->post($baseUrl, $payload);
            } catch (ConnectionException $exception) {
                $error = $this->connectionError($exception);
            }

            if (isset($response)) {
                if ($response->successful()) {
                    return $this->parseAnswer($response);
                }
                $error = $this->httpError($response);
            }

            if ($attempt >= 2 || ! $this->isTransient($error)) {
                throw $error;
            }

            unset($response);
            usleep(max(0, (int) config('llm.retry_delay_ms', 1000)) * 1000);
        }
    }

    private function parseAnswer(Response $response): string
    {
        $json = $response->json();

        // Nama model menurut respons API (bukan menurut konfigurasi), untuk memastikan model tidak diganti penyedia.
        $responseModel = data_get($json, 'model');
        if (is_string($responseModel) && $responseModel !== '') {
            $this->metrics['response_models'][] = mb_substr($responseModel, 0, 100);
        }

        $promptTokens = data_get($json, 'usage.prompt_tokens');
        $completionTokens = data_get($json, 'usage.completion_tokens');
        if (is_numeric($promptTokens)) {
            $this->metrics['prompt_tokens'] = ($this->metrics['prompt_tokens'] ?? 0) + (int) $promptTokens;
        }
        if (is_numeric($completionTokens)) {
            $this->metrics['completion_tokens'] = ($this->metrics['completion_tokens'] ?? 0) + (int) $completionTokens;
        }

        $answer = is_array($json) ? data_get($json, 'choices.0.message.content') : null;

        if (! is_string($answer)) {
            throw new LlmException('Layanan AI mengirim jawaban dengan format yang tidak dikenali. Coba lagi beberapa saat lagi.', 'invalid_format', $response->status());
        }

        // Beberapa model menyertakan proses berpikir di dalam jawaban.
        $answer = preg_replace('/<think>.*?<\/think>/su', '', $answer) ?? $answer;

        if (trim($answer) === '') {
            throw new LlmException('Layanan AI tidak mengembalikan jawaban. Coba lagi beberapa saat lagi.', 'empty_answer', $response->status());
        }

        return AnswerGuard::tidy($answer);
    }

    /**
     * Mengubah respons gagal menjadi pesan aman. Isi respons mentah hanya dibaca
     * untuk membedakan kuota habis dan rate limit, tidak pernah ditampilkan atau dicatat.
     */
    private function httpError(Response $response): LlmException
    {
        $status = $response->status();
        $body = mb_strtolower(mb_substr($response->body(), 0, 2000));
        $quotaExhausted = $status === 402
            || preg_match('/quota|kuota|insufficient|balance|saldo|credit|billing/u', $body) === 1;

        return match (true) {
            $status === 401 => new LlmException('Layanan AI menolak kredensial (API key tidak valid). Hubungi administrator untuk memeriksa LLM_API_KEY.', 'unauthorized', $status),
            $quotaExhausted && in_array($status, [402, 403, 429], true) => new LlmException('Kuota layanan AI sudah habis. Hubungi administrator untuk menambah kuota. Pertanyaan umum (jumlah jemaat, kehadiran, kegiatan) tetap dapat dijawab.', 'quota_exhausted', $status),
            $status === 403 => new LlmException('Layanan AI menolak permintaan (akses ditolak). Hubungi administrator.', 'forbidden', $status),
            $status === 429 => new LlmException('Layanan AI sedang menerima terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.', 'rate_limited', $status),
            $status === 404 || $status === 400 || $status === 422 => new LlmException('Permintaan ke layanan AI tidak diterima (periksa nama model LLM_MODEL). Hubungi administrator.', 'bad_request', $status),
            $status >= 500 => new LlmException('Layanan AI sedang mengalami gangguan. Coba lagi beberapa saat lagi.', 'server_error', $status),
            default => new LlmException('Layanan AI mengembalikan galat yang tidak terduga. Coba lagi beberapa saat lagi.', 'http_error', $status),
        };
    }

    private function connectionError(ConnectionException $exception): LlmException
    {
        $message = mb_strtolower($exception->getMessage());

        if (str_contains($message, 'curl error 28') || str_contains($message, 'timed out') || str_contains($message, 'timeout')) {
            return new LlmException(
                'Layanan AI terlalu lama menjawab (lebih dari '.(int) config('llm.timeout', 45).' detik). Coba lagi sebentar lagi.',
                'timeout',
            );
        }

        return new LlmException(
            'Tidak dapat tersambung ke layanan AI. Periksa koneksi internet server. Pertanyaan umum tentang jumlah jemaat, kehadiran, pendatang baru, kegiatan, dan ulang tahun tetap dapat dijawab.',
            'connection_failed',
        );
    }

    /**
     * Metrik jawaban terakhir (jalur, model dari respons API, status, durasi, token). Dipakai harness evaluasi.
     *
     * @return array<string, mixed>
     */
    public function lastRun(): array
    {
        return $this->lastRun;
    }

    /**
     * Konfigurasi evaluasi (KHUSUS EVALUASI, bawaan "A" = sistem lengkap):
     * A2 = jalur langsung (kalkulator + directAnswer) dimatikan; B = tanpa validator akses dan AnswerGuard;
     * C = prompt singkat + konteks JSON. Nilai tidak dikenal diperlakukan sebagai A.
     */
    private function evalVariant(): string
    {
        $variant = strtoupper((string) config('llm.eval_variant', 'A'));

        return in_array($variant, self::EVAL_VARIANTS, true) ? $variant : 'A';
    }

    private function isTransient(LlmException $error): bool
    {
        return in_array($error->reason, ['timeout', 'connection_failed', 'rate_limited', 'server_error'], true);
    }

    /**
     * @param  array<string, mixed>  $extra  data tambahan tanpa isi pertanyaan/data pribadi (mis. operasi hitung dan operandnya)
     */
    private function logMetrics(string $path, string $status, float $started, ?int $httpStatus = null, array $extra = []): void
    {
        $responseModels = array_values(array_unique($this->metrics['response_models']));
        $this->lastRun = [
            'path' => $path,
            'model' => $path === 'model' ? (string) config('llm.model') : null,
            // Model menurut respons API; lebih dari satu nilai dipisah koma (seharusnya tidak terjadi).
            'response_model' => $responseModels === [] ? null : implode(',', $responseModels),
            'eval_variant' => $this->evalVariant(),
            'status' => $status,
            'http_status' => $httpStatus,
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            'model_calls' => $this->metrics['calls'],
            'prompt_tokens' => $this->metrics['prompt_tokens'],
            'completion_tokens' => $this->metrics['completion_tokens'],
            ...$extra,
        ];

        try {
            Log::channel((string) config('llm.log_channel', 'assistant'))->info('assistant.answer', $this->lastRun);
        } catch (Throwable) {
            // Kegagalan menulis log tidak boleh menggagalkan jawaban.
        }
    }

    /**
     * @param  array<string, mixed>  $access
     */
    private function deniesAvailableAccess(string $answer, array $access): bool
    {
        $deniesAccess = preg_match(
            '/\b(?:tidak|belum)\s+(?:bisa|dapat|boleh)\s+(?:bertanya|melihat|mengakses|mengetahui)\b'
            .'|\b(?:akses|izin|hak akses)\b.{0,100}\b(?:tidak mencakup|tidak mengizinkan|tidak memiliki|terbatas|belum tersedia)\b'
            .'|\b(?:tidak memiliki|tidak punya)\s+(?:akses|izin|hak)\b'
            .'|\b(?:cannot|can\'t|do not have|don\'t have)\b.{0,80}\b(?:access|permission)\b/iu',
            $answer,
        ) === 1;

        if (! $deniesAccess) {
            return false;
        }

        $deniedFeatures = [];
        $lowercaseAnswer = mb_strtolower($answer);

        if (str_contains($lowercaseAnswer, 'jemaat') || str_contains($lowercaseAnswer, 'anggota')) {
            $deniedFeatures[] = 'member_data';
        }
        if (str_contains($lowercaseAnswer, 'absensi') || str_contains($lowercaseAnswer, 'kehadiran')) {
            $deniedFeatures[] = 'attendance_data';
        }
        if (str_contains($lowercaseAnswer, 'kelas')) {
            $deniedFeatures[] = 'class_data';
        }
        if (str_contains($lowercaseAnswer, 'kunjungan')) {
            $deniedFeatures[] = 'visit_recommendations';
        }
        if (str_contains($lowercaseAnswer, 'pengguna') || str_contains($lowercaseAnswer, 'akun')) {
            $deniedFeatures[] = 'user_data';
        }
        if (str_contains($lowercaseAnswer, 'pendatang')) {
            $deniedFeatures[] = 'newcomer_data';
        }
        if (str_contains($lowercaseAnswer, 'kegiatan') || str_contains($lowercaseAnswer, 'acara')) {
            $deniedFeatures[] = 'event_data';
        }

        return collect($deniedFeatures)->contains(
            fn (string $feature): bool => (bool) ($access[$feature] ?? false),
        );
    }

    /**
     * @param  array<string, mixed>  $access
     */
    private function correctAccessDenial(array $access): string
    {
        if ($access['is_super_admin'] ?? false) {
            return 'Akun Anda adalah Super Admin dan memiliki akses ke data jemaat, absensi, kelas, rekomendasi kunjungan, pendatang baru, kegiatan, serta data akun pengguna. '
                .'Silakan ajukan pertanyaan Anda kembali dengan lebih spesifik.';
        }

        return 'Akun Anda '.FactSheet::accessSentence($access).'. '
            .'Informasi yang tersedia dibatasi sesuai cakupan akun Anda. Silakan ajukan pertanyaan kembali dengan lebih spesifik.';
    }
}
