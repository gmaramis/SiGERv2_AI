<?php

namespace App\Services;

use App\Models\User;
use App\Services\Assistant\AnswerGuard;
use App\Services\Assistant\FactSheet;
use App\Services\Assistant\PeriodParser;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Asisten Gereja.
 *
 * Strategi anti-halusinasi:
 * 1. Pertanyaan yang umum (jumlah jemaat, kehadiran per periode, pendatang
 *    baru, kegiatan, ulang tahun, rekomendasi kunjungan, aturan status, kelas,
 *    pencarian nama) dijawab LANGSUNG dari database tanpa model bahasa.
 * 2. Pertanyaan lain dikirim ke model bersama lembar fakta berbahasa
 *    Indonesia, suhu 0, dan aturan ketat.
 * 3. Setiap angka di jawaban model diperiksa terhadap fakta. Jika ada angka
 *    karangan, model diminta memperbaiki; bila tetap salah, jawaban ditolak.
 */
class OllamaAssistantService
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
PROMPT;

    private const SAFE_FALLBACK = 'Maaf, saya belum dapat menjawab pertanyaan itu secara akurat dari data yang tersedia. '
        .'Coba tanyakan dengan lebih spesifik, misalnya "berapa kehadiran minggu ini?", "berapa jumlah simpatisan?", '
        .'"siapa jemaat yang perlu dikunjungi?", atau "kegiatan apa saja bulan ini?".';

    public function __construct(
        private readonly ChurchInsightsService $insights,
        private readonly PeriodParser $periods = new PeriodParser,
    ) {}

    /**
     * @param  list<array{role: string, content: string}>  $history  percakapan sebelumnya (opsional)
     */
    public function answer(User $user, string $question, array $history = []): string
    {
        $question = trim($question);
        $context = $this->insights->forUser($user, $question);

        if (isset($context['person_lookup'])) {
            return $this->answerPersonLookup($context['person_lookup']);
        }

        $direct = $this->directAnswer($user, $question, $question, $context);

        // Pertanyaan lanjutan pendek, misalnya "kalau bulan lalu?", memakai topik pertanyaan sebelumnya.
        if ($direct === null && ($previous = $this->previousUserQuestion($history)) !== null && $this->looksLikeFollowUp($question)) {
            $direct = $this->directAnswer($user, $previous.' '.$question, $question, $context);
        }

        if ($direct !== null) {
            return $direct;
        }

        return $this->askModel($question, $context, $history);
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
        $mentionsUnsupported = $asksTrend || preg_match('/(?:baptis|laki|perempuan|\bpria\b|wanita|jenis\s+kelamin|gender|usia|umur|menikah|pekerjaan|pendidikan|alamat|persen|%|selisih|rasio|perbandingan|dibanding|daripada|lebih\s+banyak|lebih\s+sedikit|rata-rata)/u', $q) === 1;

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
            $lines[] = 'Dari jumlah tersebut, '.FactSheet::n($members['active']).' berstatus aktif.';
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

    private function looksLikeFollowUp(string $question): bool
    {
        $words = preg_split('/\s+/u', trim($question)) ?: [];

        return count($words) <= 8
            && preg_match('/^(?:kalau|bagaimana\s+dengan|lalu|terus|untuk|yang|dan|bagaimana)\b/iu', trim($question)) === 1;
    }

    // ---------------------------------------------------------------------
    // Model bahasa (Ollama)
    // ---------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $context
     * @param  list<array{role: string, content: string}>  $history
     */
    private function askModel(string $question, array $context, array $history): string
    {
        $baseUrl = rtrim((string) config('assistant.ollama_url'), '/');
        $model = (string) config('assistant.ollama_model');

        if ($baseUrl === '' || $model === '') {
            throw new RuntimeException('Konfigurasi Ollama belum lengkap. Atur AI_OLLAMA_URL dan AI_OLLAMA_MODEL.');
        }

        $facts = FactSheet::build($context);
        $recentHistory = collect($history)
            ->filter(fn ($message): bool => in_array($message['role'] ?? null, ['user', 'assistant'], true) && filled($message['content'] ?? null))
            ->take(-4)
            ->map(fn (array $message): array => ['role' => $message['role'], 'content' => mb_substr((string) $message['content'], 0, 800)])
            ->values()
            ->all();

        $messages = [
            ['role' => 'system', 'content' => self::SYSTEM_PROMPT],
            ...$recentHistory,
            ['role' => 'user', 'content' => "FAKTA:\n".$facts."\n\nPERTANYAAN:\n".$question],
        ];

        $answer = $this->chat($baseUrl, $model, $messages);

        if ($this->deniesAvailableAccess($answer, $context['access'] ?? [])) {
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
            $answer = $this->chat($baseUrl, $model, $messages);

            if (AnswerGuard::ungroundedNumbers($answer, $groundingSource) !== []) {
                return self::SAFE_FALLBACK;
            }
        }

        return $answer;
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     */
    private function chat(string $baseUrl, string $model, array $messages): string
    {
        $response = Http::timeout((int) config('assistant.timeout', 45))
            ->acceptJson()
            ->post($baseUrl.'/api/chat', [
                'model' => $model,
                'stream' => false,
                'options' => [
                    'temperature' => 0,
                    'seed' => 7,
                    'num_ctx' => (int) config('assistant.context_window', 8192),
                    'num_predict' => (int) config('assistant.max_tokens', 600),
                ],
                'messages' => $messages,
            ]);

        if (! $response->successful()) {
            if ($response->status() === 404) {
                throw new RuntimeException(
                    'Model Ollama "'.$model.'" belum tersedia. Jalankan "ollama pull '.$model.'" lalu coba lagi.',
                );
            }

            throw new RuntimeException('Ollama mengembalikan HTTP '.$response->status().'. Pastikan layanan dan model berjalan.');
        }

        $answer = data_get($response->json(), 'message.content');

        if (! is_string($answer) || trim($answer) === '') {
            throw new RuntimeException('Ollama tidak mengembalikan jawaban. Coba lagi atau periksa model yang dipilih.');
        }

        // Beberapa model (mis. qwen3, deepseek-r1) menyertakan proses berpikir.
        $answer = preg_replace('/<think>.*?<\/think>/su', '', $answer) ?? $answer;

        return AnswerGuard::tidy($answer);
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
