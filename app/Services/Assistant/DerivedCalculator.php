<?php

namespace App\Services\Assistant;

/**
 * Perhitungan turunan yang deterministik untuk Asisten Gereja.
 *
 * Model bahasa tidak boleh membuat angka baru (aturan prompt + AnswerGuard). Pertanyaan yang memang
 * membutuhkan hitungan sederhana dihitung di sini oleh KODE, tanpa memanggil model:
 *   1. persentase  ("berapa persen A", "A dari B")
 *   2. selisih     ("selisih A dan B")
 *   3. rasio       ("berapa kali lipat A dibanding B")
 *   4. jumlah      ("total A dan B", dua angka atau lebih)
 *
 * Prinsip:
 * - Operand HANYA diambil dari konteks yang sudah difilter izin oleh ChurchInsightsService::forUser().
 *   Bila data suatu entitas tidak ada di konteks (tidak berhak / tidak tersedia), tidak ada hasil.
 * - Entitas dikenali dengan kamus kata dan pola tetap (tanpa model bahasa).
 * - Pertanyaan yang memuat kata di luar kosakata yang dikenal (mis. "laki-laki", "Manado"), operand
 *   yang ambigu, relasi bagian-keseluruhan yang tidak masuk akal, atau jumlah operand yang tidak tepat
 *   menghasilkan null: pemanggil kembali ke alur lama, yang akan menyatakan data tidak tersedia.
 */
class DerivedCalculator
{
    private const ALLOWED_WORDS = [
        // kata tanya dan kata umum
        'berapa', 'berapakah', 'apa', 'ada', 'adalah', 'nilai', 'hasil', 'hitung', 'hitungkan', 'hitunglah', 'tolong', 'coba',
        'mohon', 'sebutkan', 'tampilkan', 'berikan', 'saat', 'ini', 'sekarang', 'kini', 'kita', 'gereja', 'di', 'pada', 'dalam',
        'selama', 'untuk', 'yang', 'yg', 'dari', 'dan', 'serta', 'dengan', 'antara', 'terhadap', 'dibanding', 'dibandingkan',
        'banding', 'per', 'sih', 'ya', 'dong', 'kah', 'nya', 'itu', 'tersebut',
        // operasi
        'persen', 'persentase', 'prosentase', 'selisih', 'perbedaan', 'kali', 'lipat', 'rasio', 'total', 'totalnya', 'jumlah',
        'jumlahnya', 'gabungan', 'digabung', 'ditambah', 'dijumlahkan', 'keseluruhan', 'seluruh', 'semua',
        // entitas
        'anggota', 'jemaat', 'tetap', 'simpatisan', 'aktif', 'berstatus', 'status', 'kelas', 'kehadiran', 'unik', 'orang',
        'berbeda', 'hadir', 'baru', 'pendatang', 'naik', 'menjadi', 'jadi', 'ke', 'sudah', 'telah', 'pernah', 'terdata',
        'tercatat', 'terdaftar', 'bulan', 'terakhir', 'enam', 'lalu',
        // bulan dan angka romawi (nama kelas)
        'januari', 'februari', 'maret', 'april', 'mei', 'juni', 'juli', 'agustus', 'september', 'oktober', 'november',
        'desember', 'jan', 'feb', 'mar', 'apr', 'jun', 'jul', 'agt', 'agu', 'ags', 'sep', 'sept', 'okt', 'nov', 'des',
        'i', 'ii', 'iii', 'iv', 'v', 'vi',
        // atribut profil (distribusi satu atribut)
        'jenis', 'kelamin', 'berjenis', 'gender', 'pria', 'laki', 'lelaki', 'wanita', 'perempuan', 'single', 'lajang', 'belum',
        'menikah', 'duda', 'janda', 'atau', 'usia', 'umur', 'berusia', 'berumur', 'tahun', 'bawah', 'atas', 'kurang', 'lebih',
        'sampai', 'hingga', 'lansia', 'lanjut', 'pendidikan', 'berpendidikan', 'lulusan', 'tamatan', 'sekolah', 'bersekolah',
        'tk', 'sd', 'smp', 'sma', 'smk', 'diploma', 'd', 's', 'sarjana', 'pascasarjana', 'magister', 'doktor', 'kelompok',
    ];

    private const MONTHS = [
        'januari' => 1, 'jan' => 1, 'februari' => 2, 'feb' => 2, 'maret' => 3, 'mar' => 3, 'april' => 4, 'apr' => 4,
        'mei' => 5, 'juni' => 6, 'jun' => 6, 'juli' => 7, 'jul' => 7, 'agustus' => 8, 'agt' => 8, 'agu' => 8, 'ags' => 8,
        'september' => 9, 'sept' => 9, 'sep' => 9, 'oktober' => 10, 'okt' => 10, 'november' => 11, 'nov' => 11,
        'desember' => 12, 'des' => 12,
    ];

    private const MONTH_NAMES = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    /** Relasi bagian -> keseluruhan yang sah untuk persentase. */
    private const PERCENT_WHOLES = [
        'status' => ['total'],
        'active' => ['total'],
        'status_active' => ['status', 'active', 'total'],
        'class' => ['total'],
        'month' => ['month_total'],
        'nc_converted' => ['nc_total'],
        'nc_month' => ['nc_total'],
        'profile' => ['total'],
    ];

    /** Tipe yang boleh dijumlahkan (himpunannya tidak tumpang-tindih secara definisi, atau diberi catatan). */
    private const SUMMABLE = ['status', 'status_active', 'class', 'month', 'nc_month', 'profile'];

    /**
     * Pola kelompok profil: [pola, dimensi, kelompok]. Urutan penting (frasa panjang lebih dulu).
     * Kelompok harus sama dengan ProfileAggregates::GROUPS.
     */
    private const PROFILE_PATTERNS = [
        ['/\b(?:laki-laki|laki\s+laki|lelaki|pria)\b/u', 'gender', 'Pria'],
        ['/\b(?:wanita|perempuan)\b/u', 'gender', 'Wanita'],
        ['/\b(?:belum\s+menikah|lajang|single)\b/u', 'marital', 'Single'],
        ['/\b(?:duda(?:\s*(?:\/|atau|dan)\s*janda)?|janda)\b/u', 'marital', 'Duda/Janda'],
        ['/\b(?:sudah\s+)?menikah\b/u', 'marital', 'Menikah'],
        ['/(?:\b(?:usia|umur|berusia|berumur)\s+)?(?:\bdi\s+bawah|\bkurang\s+dari|<)\s*18(?:\s+tahun)?/u', 'age', '<18 tahun'],
        ['/(?:\b(?:usia|umur|berusia|berumur)\s+)?\b18\s*(?:-|–|sampai|hingga|s\.?d\.?)\s*30(?:\s+tahun)?/u', 'age', '18-30 tahun'],
        ['/(?:\b(?:usia|umur|berusia|berumur)\s+)?\b31\s*(?:-|–|sampai|hingga|s\.?d\.?)\s*45(?:\s+tahun)?/u', 'age', '31-45 tahun'],
        ['/(?:\b(?:usia|umur|berusia|berumur)\s+)?\b46\s*(?:-|–|sampai|hingga|s\.?d\.?)\s*60(?:\s+tahun)?/u', 'age', '46-60 tahun'],
        ['/(?:\b(?:usia|umur|berusia|berumur)\s+)?(?:\bdi\s+atas|\blebih\s+dari|>)\s*60(?:\s+tahun)?|\blansia\b|\blanjut\s+usia\b/u', 'age', '>60 tahun'],
        ['/\b(?:pascasarjana|s-?2|s-?3|magister|doktor)\b/u', 'education', 'Pascasarjana'],
        ['/\b(?:s-?1|sarjana)\b/u', 'education', 'S-1'],
        ['/\b(?:diploma|d-?[1-4])\b/u', 'education', 'Diploma'],
        ['/\b(?:sma\/smk|sma|smk)\b/u', 'education', 'SMA/SMK'],
        ['/\bsmp\b/u', 'education', 'SMP'],
        ['/\bsd\b/u', 'education', 'SD'],
        ['/\b(?:belum\s+sekolah|tidak\s+bersekolah|belum\s+bersekolah|tk)\b/u', 'education', 'Belum sekolah/TK'],
    ];

    /**
     * @param  array<string, mixed>  $context  konteks yang sudah difilter izin
     * @return array{answer: string, operation: string, operands: list<array{label: string, value: int}>, result: float|int|null, numbers: list<string>}|null
     */
    public function calculate(string $question, array $context): ?array
    {
        $q = mb_strtolower(trim($question));
        $operation = $this->operation($q);

        if ($operation === null || ! $this->onlyKnownWords($q, $context)) {
            return null;
        }

        $operands = $this->operands($q, $context);
        if ($operands === null || $operands === []) {
            return null;
        }

        return match ($operation) {
            'percent' => $this->percent($operands, $context),
            'difference' => $this->difference($operands, $context),
            'ratio' => $this->ratio($operands, $context),
            'sum' => $this->sum($operands, $context),
        };
    }

    private function operation(string $q): ?string
    {
        $found = array_keys(array_filter([
            'percent' => preg_match('/\b(?:persen|persentase|prosentase)\b|%/u', $q) === 1,
            'ratio' => preg_match('/\bberapa\s+kali\b|\bkali\s+lipat\b|\brasio\b/u', $q) === 1,
            'difference' => preg_match('/\bselisih\b|\bperbedaan\b/u', $q) === 1,
        ]));

        if (count($found) > 1) {
            return null; // lebih dari satu operasi: ambigu
        }
        if (count($found) === 1) {
            return $found[0];
        }

        $asksSum = preg_match('/\b(?:total|totalnya|jumlah|jumlahnya|gabungan|digabung|ditambah|dijumlahkan)\b/u', $q) === 1;
        $compares = preg_match('/\b(?:apakah|lebih|dibanding|dibandingkan|daripada|mana|terbanyak|tersedikit|paling)\b/u', $q) === 1;

        return $asksSum && ! $compares ? 'sum' : null;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function onlyKnownWords(string $q, array $context): bool
    {
        $allowed = array_flip(self::ALLOWED_WORDS);
        foreach ($context['classes'] ?? [] as $class) {
            foreach (preg_split('/[^\p{L}]+/u', mb_strtolower((string) $class['name']), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
                $allowed[$word] = true;
            }
        }

        foreach (preg_split('/[^\p{L}]+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            if (! isset($allowed[$word])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Mengenali operand berurutan sesuai posisinya di pertanyaan.
     *
     * @param  array<string, mixed>  $context
     * @return list<array{type: string, key: string, label: string, value: int, metric?: string, status?: string, pos: int}>|null
     *                                                                                                                          null = ada entitas yang dikenali tetapi datanya tidak tersedia/ambigu
     */
    private function operands(string $q, array $context): ?array
    {
        $s = $this->expandClassShorthand($q, $context);
        $found = [];
        $unavailable = false;

        $take = function (string $pattern, callable $resolve) use (&$s, &$found, &$unavailable): void {
            if (preg_match_all($pattern, $s, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE) === 0) {
                return;
            }
            foreach ($matches as $match) {
                [$text, $offset] = $match[0];
                $operand = $resolve($match);
                if ($operand === null) {
                    $unavailable = true;
                } else {
                    $found[] = $operand + ['pos' => $offset];
                }
                // Tutup teks yang sudah dikenali agar tidak dikenali dua kali (panjang byte tetap).
                $s = substr_replace($s, str_repeat(' ', strlen($text)), $offset, strlen($text));
            }
        };

        $members = $context['members'] ?? null;
        $newcomers = $context['newcomers'] ?? null;
        $growth = $context['growth_by_month'] ?? null;

        // Pendatang baru (data terpisah dari anggota).
        $take('/pendatang\s+baru\s+(?:yang\s+)?(?:sudah\s+|telah\s+)?(?:naik\s+)?(?:menjadi|jadi|ke)\s+simpatisan/u',
            fn () => $newcomers === null ? null : ['type' => 'nc_converted', 'key' => 'nc_converted', 'label' => 'pendatang baru yang sudah menjadi Simpatisan', 'value' => (int) $newcomers['converted_to_simpatisan']]);
        $take('/pendatang\s+baru\s+bulan\s+(ini|lalu)/u',
            fn (array $m) => $newcomers === null ? null : [
                'type' => 'nc_month', 'key' => 'nc_'.$m[1][0], 'label' => 'pendatang baru bulan '.$m[1][0],
                'value' => (int) $newcomers[$m[1][0] === 'ini' ? 'this_month' : 'last_month'],
            ]);
        $take('/(?:(?:total|seluruh|semua)\s+)?pendatang\s+baru(?:\s+(?:yang\s+)?(?:pernah\s+)?(?:terdata|tercatat))?/u',
            fn () => $newcomers === null ? null : ['type' => 'nc_total', 'key' => 'nc_total', 'label' => 'pendatang baru terdata', 'value' => (int) $newcomers['total']]);

        // Atribut profil (satu atribut per operand). Nilai "<5" (disamarkan) dikenali sebagai operand bertanda
        // masked, supaya hasilnya "tidak dapat dihitung" alih-alih ditebak.
        foreach (self::PROFILE_PATTERNS as [$pattern, $dimension, $group]) {
            $take($pattern, function () use ($members, $dimension, $group) {
                if (! isset($members['profile'][$dimension]) || ! array_key_exists($group, $members['profile'][$dimension])) {
                    return null; // tidak berhak atau ringkasan profil tidak tersedia
                }
                $value = $members['profile'][$dimension][$group];

                return ['type' => 'profile', 'key' => 'profile:'.$dimension.':'.$group, 'dimension' => $dimension, 'metric' => 'profile:'.$dimension,
                    'label' => 'anggota '.self::profileLabel($dimension, $group), 'value' => is_int($value) ? $value : 0, 'masked' => ! is_int($value)];
            });
        }

        // Status + aktif (mis. "Jemaat Tetap yang aktif").
        $take('/(jemaat\s+tetap|simpatisan)\s+(?:yang\s+)?(?:ber)?(?:status\s+)?aktif\b/u', function (array $m) use ($members) {
            $status = $this->statusName($m[1][0]);
            if ($members === null || ! isset($members['active_by_status'])) {
                return null; // tidak berhak atau rincian aktif per status tidak tersedia
            }

            return ['type' => 'status_active', 'key' => 'active:'.$status, 'status' => $status, 'label' => $status.' yang aktif', 'value' => (int) ($members['active_by_status'][$status] ?? 0)];
        });

        // Kelas (nama diambil dari konteks; nama terpanjang dicocokkan lebih dulu).
        $classes = $context['classes'] ?? null;
        if ($classes !== null) {
            $names = collect($classes)->sortByDesc(fn (array $c): int => mb_strlen($c['name']))->values();
            foreach ($names as $class) {
                $name = mb_strtolower($class['name']);
                $take('/(?<![\p{L}])'.preg_quote($name, '/').'(?![\p{L}])/u',
                    fn () => ['type' => 'class', 'key' => 'class:'.$class['name'], 'label' => 'anggota kelas '.$class['name'], 'value' => (int) $class['members']]);
            }
        } elseif (preg_match('/\bkelas\b/u', $s) === 1) {
            $unavailable = true;
        }

        // Metrik per bulan (pertumbuhan 6 bulan): anggota baru ATAU orang berbeda yang hadir.
        $monthPattern = '/\b('.implode('|', array_keys(self::MONTHS)).')\b(?:\s+(\d{4}))?/u';
        $mentionsMonth = preg_match($monthPattern, $s) === 1 || preg_match('/\b(?:enam|6)\s+bulan\s+terakhir\b/u', $s) === 1;
        if ($mentionsMonth) {
            $metric = $this->monthMetric($s);
            if ($metric === null || $growth === null) {
                return null; // metrik bulan ambigu atau tidak berhak
            }
            $take('/\b(?:enam|6)\s+bulan\s+terakhir\b/u', fn () => [
                'type' => 'month_total', 'key' => 'month_total:'.$metric, 'metric' => $metric,
                'label' => $this->metricLabel($metric).' enam bulan terakhir ('.$growth[0]['month'].' s.d. '.$growth[count($growth) - 1]['month'].')',
                'value' => (int) array_sum(array_column($growth, $metric)),
            ]);
            $take($monthPattern, function (array $m) use ($growth, $metric) {
                $row = $this->growthRow($growth, self::MONTHS[$m[1][0]], isset($m[2]) ? (int) $m[2][0] : null);

                return $row === null ? null : [
                    'type' => 'month', 'key' => 'month:'.$metric.':'.$row['month'], 'metric' => $metric,
                    'label' => $this->metricLabel($metric).($metric === 'unique_attendees' ? ' pada ' : ' ').$this->longMonth($row['month']), 'value' => (int) $row[$metric],
                ];
            });
            // Tutup frasa metrik dengan spasi sepanjang aslinya (posisi operand lain tidak bergeser).
            $s = preg_replace_callback('/\banggota\s+baru\b|\bkehadiran\s+unik\b|\borang\s+berbeda(?:\s+yang\s+hadir)?\b/u',
                fn (array $m): string => str_repeat(' ', strlen($m[0])), $s) ?? $s;
        }

        // Anggota aktif (semua status).
        $take('/(?:(?:anggota|jemaat)\s+(?:yang\s+)?(?:ber(?:status)?\s+)?)?aktif\b/u',
            fn () => $members === null || ! isset($members['active']) ? null : ['type' => 'active', 'key' => 'active', 'label' => 'anggota aktif (semua status)', 'value' => (int) $members['active']]);

        // Status keanggotaan.
        $take('/jemaat\s+tetap|simpatisan/u', function (array $m) use ($members) {
            $status = $this->statusName($m[0][0]);
            if ($members === null) {
                return null;
            }

            return ['type' => 'status', 'key' => 'status:'.$status, 'status' => $status, 'label' => 'anggota berstatus '.$status, 'value' => (int) ($members['by_status'][$status] ?? 0)];
        });

        // Total anggota (bukan "total anggota kelas/baru/aktif", yang merupakan kata operasi + entitas lain).
        // Bila kelas disebut ("total anggota Time Leaders I+II+III"), "total anggota" adalah kata operasi.
        if (in_array('class', array_column($found, 'type'), true)) {
            $s = preg_replace_callback('/(?:total|seluruh|semua|keseluruhan)\s+(?:anggota|jemaat)/u',
                fn (array $m): string => str_repeat(' ', strlen($m[0])), $s) ?? $s;
        }
        $take('/(?:total|seluruh|semua|keseluruhan)\s+(?:anggota|jemaat)(?!\s+(?:kelas|baru|aktif))(?:\s+terdata)?|(?:anggota|jemaat)\s+terdata/u',
            fn () => $members === null ? null : ['type' => 'total', 'key' => 'total', 'label' => 'anggota terdata', 'value' => (int) $members['total']]);

        if ($unavailable) {
            return null;
        }
        if (count(array_unique(array_column($found, 'key'))) !== count($found)) {
            return null; // entitas yang sama disebut dua kali: ambigu
        }

        usort($found, fn (array $a, array $b): int => $a['pos'] <=> $b['pos']);

        return $found;
    }

    // ------------------------------------------------------------------ operasi

    /**
     * @param  list<array<string, mixed>>  $ops
     * @param  array<string, mixed>  $context
     */
    private function percent(array $ops, array $context): ?array
    {
        if (count($ops) === 1) {
            $part = $ops[0];
            $whole = $this->implicitWhole($part, $context);
        } elseif (count($ops) === 2) {
            [$part, $whole] = $ops;
        } else {
            return null;
        }

        if ($whole === null || ! $this->validWhole($part, $whole)) {
            return null;
        }
        if (($masked = $this->maskedOperand([$part, $whole])) !== null) {
            return $this->masked('percent', 'Persentase', [$part, $whole], $masked, $context);
        }
        if ($whole['value'] === 0) {
            return $this->zero('percent', 'Persentase', $part, $whole, $context);
        }

        $result = round($part['value'] / $whole['value'] * 100, 1);
        if ($result > 100) {
            return null;
        }
        $shown = self::decimal($result).'%';

        return $this->result('percent', [$part, $whole], $result, $shown,
            'Persentase '.$part['label'].' dari '.$whole['label'].': '.$shown.'.'
            ."\nPerhitungan: ".self::n($part['value']).' dari '.self::n($whole['value']).' '.$this->unit($whole).' = '.$shown.' (dibulatkan ke satu angka desimal).',
            $context);
    }

    /**
     * @param  list<array<string, mixed>>  $ops
     * @param  array<string, mixed>  $context
     */
    private function difference(array $ops, array $context): ?array
    {
        if (count($ops) !== 2 || ! $this->comparable($ops[0], $ops[1])) {
            return null;
        }
        [$a, $b] = $ops;
        if (($masked = $this->maskedOperand($ops)) !== null) {
            return $this->masked('difference', 'Selisih', $ops, $masked, $context);
        }
        $diff = abs($a['value'] - $b['value']);

        $who = match (true) {
            $a['value'] > $b['value'] => ucfirst($a['label']).' lebih banyak.',
            $a['value'] < $b['value'] => ucfirst($b['label']).' lebih banyak.',
            default => 'Keduanya sama banyak.',
        };
        $big = max($a['value'], $b['value']);
        $small = min($a['value'], $b['value']);

        return $this->result('difference', $ops, $diff, self::n($diff),
            'Selisih '.$a['label'].' ('.self::n($a['value']).') dan '.$b['label'].' ('.self::n($b['value']).'): '.self::n($diff).' '.$this->unit($a).'. '.$who
            ."\nPerhitungan: ".self::n($big).' − '.self::n($small).' = '.self::n($diff).'.',
            $context);
    }

    /**
     * @param  list<array<string, mixed>>  $ops
     * @param  array<string, mixed>  $context
     */
    private function ratio(array $ops, array $context): ?array
    {
        if (count($ops) !== 2 || ! $this->comparable($ops[0], $ops[1])) {
            return null;
        }
        [$a, $b] = $ops;
        if (($masked = $this->maskedOperand($ops)) !== null) {
            return $this->masked('ratio', 'Rasio', $ops, $masked, $context);
        }
        if ($b['value'] === 0) {
            return $this->zero('ratio', 'Rasio', $a, $b, $context);
        }

        $result = round($a['value'] / $b['value'], 1);
        $shown = self::decimal($result);

        return $this->result('ratio', $ops, $result, $shown,
            ucfirst($a['label']).' ('.self::n($a['value']).') adalah '.$shown.' kali '.$b['label'].' ('.self::n($b['value']).').'
            ."\nPerhitungan: ".self::n($a['value']).' ÷ '.self::n($b['value']).' = '.$shown.' (dibulatkan ke satu angka desimal).',
            $context);
    }

    /**
     * @param  list<array<string, mixed>>  $ops
     * @param  array<string, mixed>  $context
     */
    private function sum(array $ops, array $context): ?array
    {
        if (count($ops) < 2) {
            return null;
        }
        $type = $ops[0]['type'];
        foreach ($ops as $op) {
            if ($op['type'] !== $type || ! in_array($type, self::SUMMABLE, true) || ($op['metric'] ?? null) !== ($ops[0]['metric'] ?? null)) {
                return null;
            }
        }

        if (($masked = $this->maskedOperand($ops)) !== null) {
            return $this->masked('sum', 'Jumlah', $ops, $masked, $context);
        }
        $total = array_sum(array_column($ops, 'value'));
        $note = match (true) {
            $type === 'class' => "\nCatatan: anggota yang terdaftar di lebih dari satu kelas terhitung lebih dari sekali.",
            ($ops[0]['metric'] ?? null) === 'unique_attendees' => "\nCatatan: orang yang hadir di lebih dari satu bulan terhitung lebih dari sekali.",
            default => '',
        };

        return $this->result('sum', $ops, $total, self::n($total),
            'Jumlah '.collect($ops)->map(fn (array $o): string => $o['label'].' ('.self::n($o['value']).')')->implode(' + ').': '.self::n($total).' '.$this->unit($ops[0]).'.'
            ."\nPerhitungan: ".collect($ops)->map(fn (array $o): string => self::n($o['value']))->implode(' + ').' = '.self::n($total).'.'
            .$note,
            $context);
    }

    // ------------------------------------------------------------------ bantu

    /**
     * @param  array<string, mixed>  $part
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>|null
     */
    private function implicitWhole(array $part, array $context): ?array
    {
        $members = $context['members'] ?? null;
        $newcomers = $context['newcomers'] ?? null;

        return match ($part['type']) {
            'status', 'active', 'class', 'profile' => $members === null ? null : ['type' => 'total', 'key' => 'total', 'label' => 'anggota terdata', 'value' => (int) $members['total']],
            'status_active' => $members === null ? null : [
                'type' => 'status', 'key' => 'status:'.$part['status'], 'status' => $part['status'],
                'label' => 'anggota berstatus '.$part['status'], 'value' => (int) ($members['by_status'][$part['status']] ?? 0),
            ],
            'nc_converted', 'nc_month' => $newcomers === null ? null : ['type' => 'nc_total', 'key' => 'nc_total', 'label' => 'pendatang baru terdata', 'value' => (int) $newcomers['total']],
            default => null, // mis. anggota baru Juli tanpa penyebut yang jelas: ambigu
        };
    }

    /**
     * @param  array<string, mixed>  $part
     * @param  array<string, mixed>  $whole
     */
    private function validWhole(array $part, array $whole): bool
    {
        if (! in_array($whole['type'], self::PERCENT_WHOLES[$part['type']] ?? [], true)) {
            return false;
        }
        if ($part['type'] === 'status_active' && $whole['type'] === 'status' && $whole['status'] !== $part['status']) {
            return false;
        }

        // Metrik bulanan harus sama (anggota baru Juli dari anggota baru 6 bulan, bukan dari kehadiran).
        return $part['type'] !== 'month' || ($part['metric'] ?? null) === ($whole['metric'] ?? null);
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    private function comparable(array $a, array $b): bool
    {
        $group = fn (array $o): string => match ($o['type']) {
            'total', 'status', 'active', 'status_active', 'class' => 'member',
            'month' => 'month:'.$o['metric'],
            'nc_total', 'nc_converted', 'nc_month' => 'newcomer',
            'profile' => 'profile:'.$o['dimension'],
            default => 'other:'.$o['type'],
        };

        return $group($a) === $group($b);
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     * @param  array<string, mixed>  $context
     */
    private function zero(string $operation, string $name, array $a, array $b, array $context): array
    {
        return $this->result($operation, [$a, $b], null, '',
            $name.' '.$a['label'].' terhadap '.$b['label'].' tidak dapat dihitung karena pembagi ('.$b['label'].') bernilai 0.'
            ."\nData yang tercatat: ".$a['label'].' '.self::n($a['value']).', '.$b['label'].' '.self::n($b['value']).'.',
            $context);
    }

    /**
     * @param  list<array<string, mixed>>  $ops
     * @param  array<string, mixed>  $context
     */
    private function result(string $operation, array $ops, float|int|null $result, string $shown, string $answer, array $context): array
    {
        if (($context['scope'] ?? 'seluruh data') !== 'seluruh data') {
            $answer .= "\nCakupan data: ".$context['scope'].'.';
        }

        return [
            'answer' => $answer,
            'operation' => $operation,
            'operands' => array_map(fn (array $o): array => ['label' => $o['label'], 'value' => $o['value']], $ops),
            'result' => $result,
            // Angka yang sah untuk jawaban ini: hasil dan operandnya, persis seperti ditampilkan.
            'numbers' => array_values(array_filter([$shown, ...array_map(fn (array $o): string => self::n($o['value']), $ops)])),
        ];
    }

    private function monthMetric(string $s): ?string
    {
        $new = preg_match('/\banggota\s+baru\b/u', $s) === 1;
        $unique = preg_match('/\bkehadiran\s+unik\b|\borang\s+berbeda\b|\bhadir\s+unik\b/u', $s) === 1;

        // "kehadiran" tanpa "unik"/"orang berbeda" bisa berarti catatan hadir: ambigu, tidak dihitung.
        return match (true) {
            $new && ! $unique => 'new_members',
            $unique && ! $new => 'unique_attendees',
            default => null,
        };
    }

    /**
     * @param  list<array{month: string, new_members: int, unique_attendees: int}>  $growth
     * @return array{month: string, new_members: int, unique_attendees: int}|null
     */
    private function growthRow(array $growth, int $month, ?int $year): ?array
    {
        $matches = array_values(array_filter($growth, function (array $row) use ($month, $year): bool {
            if (preg_match('/^(\p{L}+)\s+(\d{4})$/u', $row['month'], $m) !== 1) {
                return false;
            }

            return (self::MONTHS[mb_strtolower($m[1])] ?? null) === $month && ($year === null || (int) $m[2] === $year);
        }));

        return count($matches) === 1 ? $matches[0] : null;
    }

    private function longMonth(string $label): string
    {
        preg_match('/^(\p{L}+)\s+(\d{4})$/u', $label, $m);

        return self::MONTH_NAMES[self::MONTHS[mb_strtolower($m[1])]].' '.$m[2];
    }

    private function metricLabel(string $metric): string
    {
        return $metric === 'new_members' ? 'anggota baru' : 'orang berbeda yang hadir';
    }

    /**
     * @param  array<string, mixed>  $operand
     */
    /**
     * @param  list<array<string, mixed>>  $ops
     * @return array<string, mixed>|null operand pertama yang nilainya disamarkan ("<5")
     */
    private function maskedOperand(array $ops): ?array
    {
        foreach ($ops as $op) {
            if ($op['masked'] ?? false) {
                return $op;
            }
        }

        return null;
    }

    /**
     * @param  list<array<string, mixed>>  $ops
     * @param  array<string, mixed>  $maskedOp
     * @param  array<string, mixed>  $context
     */
    private function masked(string $operation, string $name, array $ops, array $maskedOp, array $context): array
    {
        $result = $this->result($operation, [], null, '',
            $name.' tidak dapat dihitung karena jumlah '.$maskedOp['label'].' disamarkan (kurang dari 5 orang) untuk melindungi privasi jemaat.',
            $context);
        // Nilai operand yang disamarkan tidak dicatat.
        $result['operands'] = array_map(fn (array $o): array => ['label' => $o['label'], 'value' => ($o['masked'] ?? false) ? ProfileAggregates::MASKED : $o['value']], $ops);

        return $result;
    }

    private static function profileLabel(string $dimension, string $group): string
    {
        return match ($dimension) {
            'gender' => $group === 'Pria' ? 'pria' : 'wanita',
            'marital' => match ($group) {
                'Single' => 'berstatus Single (belum menikah)',
                'Menikah' => 'berstatus Menikah',
                default => 'berstatus Duda/Janda',
            },
            'age' => 'berusia '.$group,
            'education' => 'berpendidikan terakhir '.$group,
            default => $group,
        };
    }

    private function unit(array $operand): string
    {
        return match (true) {
            in_array($operand['type'], ['nc_total', 'nc_converted', 'nc_month'], true) => 'orang',
            ($operand['metric'] ?? null) === 'unique_attendees' => 'orang',
            default => 'anggota',
        };
    }

    private function statusName(string $text): string
    {
        return str_contains($text, 'simpatisan') ? 'Simpatisan' : 'Jemaat Tetap';
    }

    /**
     * "Time Leaders I, II, dan III" / "Time Leaders I+II+III" -> nama kelas lengkap satu per satu.
     *
     * @param  array<string, mixed>  $context
     */
    private function expandClassShorthand(string $q, array $context): string
    {
        $prefixes = [];
        foreach ($context['classes'] ?? [] as $class) {
            if (preg_match('/^(.*\S)\s+(i{1,3}|iv|v|vi)$/u', mb_strtolower($class['name']), $m) === 1) {
                $prefixes[$m[1]] = true;
            }
        }
        foreach (array_keys($prefixes) as $prefix) {
            $roman = '(?:iii|ii|iv|vi|i|v)';
            $q = preg_replace_callback(
                '/(?<![\p{L}])'.preg_quote($prefix, '/').'\s+('.$roman.'(?:\s*(?:,|\+|&|\bdan\b|\bserta\b)\s*(?:,\s*)?(?:dan\s+)?'.$roman.')+)(?![\p{L}])/u',
                function (array $m) use ($prefix): string {
                    preg_match_all('/(?<![\p{L}])(iii|ii|iv|vi|i|v)(?![\p{L}])/u', $m[1], $numerals);

                    return implode(' + ', array_map(fn (string $n): string => $prefix.' '.$n, $numerals[1]));
                },
                $q,
            ) ?? $q;
        }

        return $q;
    }

    public static function n(int|float $value): string
    {
        return number_format((float) $value, 0, ',', '.');
    }

    public static function decimal(float $value): string
    {
        return number_format($value, 1, ',', '.');
    }
}
