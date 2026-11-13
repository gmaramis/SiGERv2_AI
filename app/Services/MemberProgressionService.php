<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\Attendance;
use App\Models\AttendancePb;
use App\Models\MemberProgression;
use App\Models\NewCommers;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MemberProgressionService
{
    public const LAST_RUN_CACHE_KEY = 'member_progression.last_run';

    private const PROFILE_FIELDS = ['jk', 'tempat_lahir', 'email', 'status_nikah', 'pend_akhir'];

    public function __construct(private readonly MemberProgressionRules $rules) {}

    /**
     * @return array{newcomers_promoted: int, sympathizers_promoted: int, profiles_incomplete: int}
     */
    public function apply(): array
    {
        $result = [
            'newcomers_promoted' => $this->promoteQualifiedNewcomers(),
            'sympathizers_promoted' => $this->promoteQualifiedSympathizers(),
            'profiles_incomplete' => $this->pendingIncompleteNewcomers()->count(),
        ];

        Cache::forever(self::LAST_RUN_CACHE_KEY, [
            'at' => now()->toIso8601String(),
            'result' => $result,
        ]);

        return $result;
    }

    /**
     * @return array{at: string, result: array<string, int>}|null
     */
    public function lastRun(): ?array
    {
        return Cache::get(self::LAST_RUN_CACHE_KEY);
    }

    /**
     * Pendatang baru yang kehadirannya sudah memenuhi syarat, tetapi belum bisa
     * dinaikkan karena profilnya belum lengkap.
     *
     * @return Collection<int, array{newcomer: NewCommers, present_sessions: int, missing: list<string>}>
     */
    public function pendingIncompleteNewcomers(): Collection
    {
        $sessions = $this->qualifiedNewcomerSessions();

        return NewCommers::query()
            ->whereNull('converted_anggota_id')
            ->whereIn('id', array_keys($sessions))
            ->orderBy('nama_lengkap')
            ->get()
            ->map(fn (NewCommers $newcomer): array => [
                'newcomer' => $newcomer,
                'present_sessions' => $sessions[$newcomer->id],
                'missing' => $this->rules->missingNewcomerProfileFields($newcomer->only(self::PROFILE_FIELDS)),
            ])
            ->filter(fn (array $row): bool => $row['missing'] !== [])
            ->values();
    }

    /**
     * Data jemaat yang sebaiknya terisi setelah naik status. Kosong tidak
     * menghalangi kenaikan, tetapi perlu dilengkapi pengurus.
     */
    public const MEMBER_FIELDS = [
        'no_ktp' => 'No. KTP',
        'tempat_lahir' => 'tempat lahir',
        'tgl_lahir' => 'tanggal lahir',
        'alamat' => 'alamat',
        'no_telp' => 'no. telepon',
        'email' => 'email',
        'pekerjaan' => 'pekerjaan',
        'status_nikah' => 'status pernikahan',
        'pend_akhir' => 'pendidikan terakhir',
    ];

    /**
     * Jemaat yang sudah dinaikkan otomatis, tetapi datanya masih ada yang kosong.
     *
     * @return Collection<int, array{progression: MemberProgression, anggota: Anggota, missing: list<string>}>
     */
    public function promotedWithIncompleteData(): Collection
    {
        return MemberProgression::query()
            ->with('anggota')
            ->whereNotNull('anggota_id')
            ->latest('promoted_at')
            ->latest('id')
            ->get()
            ->unique('anggota_id')
            ->filter(fn (MemberProgression $progression): bool => $progression->anggota !== null)
            ->map(fn (MemberProgression $progression): array => [
                'progression' => $progression,
                'anggota' => $progression->anggota,
                'missing' => collect(self::MEMBER_FIELDS)
                    ->filter(fn (string $label, string $field): bool => blank($progression->anggota->{$field}))
                    ->values()
                    ->all(),
            ])
            ->filter(fn (array $row): bool => $row['missing'] !== [])
            ->values();
    }

    private function promoteQualifiedNewcomers(): int
    {
        $sessions = $this->qualifiedNewcomerSessions();
        $promoted = 0;

        NewCommers::query()
            ->whereNull('converted_anggota_id')
            ->whereIn('id', array_keys($sessions))
            ->orderBy('id')
            ->chunkById(100, function ($newcomers) use ($sessions, &$promoted): void {
                foreach ($newcomers as $newcomer) {
                    if ($this->rules->missingNewcomerProfileFields($newcomer->only(self::PROFILE_FIELDS)) !== []) {
                        continue;
                    }

                    DB::transaction(function () use ($newcomer, $sessions, &$promoted): void {
                        $lockedNewcomer = NewCommers::query()
                            ->lockForUpdate()
                            ->find($newcomer->id);

                        if (! $lockedNewcomer || $lockedNewcomer->converted_anggota_id !== null) {
                            return;
                        }

                        if ($this->rules->missingNewcomerProfileFields($lockedNewcomer->only(self::PROFILE_FIELDS)) !== []) {
                            return;
                        }

                        $anggota = Anggota::create([
                            'nama' => $lockedNewcomer->nama_lengkap,
                            'jk' => $lockedNewcomer->jk,
                            'tempat_lahir' => $lockedNewcomer->tempat_lahir,
                            'tgl_lahir' => $lockedNewcomer->tgl_lahir,
                            'alamat' => $lockedNewcomer->alamat,
                            'no_telp' => $lockedNewcomer->no_telp,
                            'email' => $lockedNewcomer->email,
                            'pekerjaan' => $lockedNewcomer->pekerjaan,
                            'status_nikah' => $lockedNewcomer->status_nikah,
                            'pend_akhir' => $lockedNewcomer->pend_akhir,
                            'is_time' => $lockedNewcomer->is_time ?: 'Belum',
                            'id_time' => $lockedNewcomer->is_time === 'Ya' ? $lockedNewcomer->id_time : null,
                            'stat_anggota' => 'Simpatisan',
                            'st_aktif' => true,
                        ]);

                        $lockedNewcomer->update(['converted_anggota_id' => $anggota->id]);

                        $present = $sessions[$lockedNewcomer->id];
                        MemberProgression::create([
                            'anggota_id' => $anggota->id,
                            'newcomer_id' => $lockedNewcomer->id,
                            'nama' => $lockedNewcomer->nama_lengkap,
                            'from_status' => 'Pendatang Baru',
                            'to_status' => 'Simpatisan',
                            'present_sessions' => $present,
                            'window_days' => MemberProgressionRules::NEWCOMER_WINDOW_DAYS,
                            'reason' => "Hadir {$present} tanggal berbeda dalam ".MemberProgressionRules::NEWCOMER_WINDOW_DAYS.' hari terakhir (minimal '.MemberProgressionRules::NEWCOMER_PRESENT_SESSIONS.') dan profil lengkap.',
                            'promoted_at' => now(),
                        ]);

                        $promoted++;
                    });
                }
            });

        return $promoted;
    }

    private function promoteQualifiedSympathizers(): int
    {
        $cutoff = today()->subDays(MemberProgressionRules::SIMPATISAN_WINDOW_DAYS);
        $memberCutoff = today()->subDays(MemberProgressionRules::SIMPATISAN_MINIMUM_AGE_DAYS);
        $promoted = 0;

        Anggota::query()
            ->where('stat_anggota', 'Simpatisan')
            ->where('st_aktif', true)
            ->whereNotNull('created_at')
            ->whereDate('created_at', '<=', $memberCutoff)
            ->orderBy('id')
            ->chunkById(100, function ($members) use ($cutoff, &$promoted): void {
                foreach ($members as $member) {
                    $presentSessions = Attendance::query()
                        ->where('id_anggota', $member->id)
                        ->where('status', 'Present')
                        ->whereBetween('attendance_date', [$cutoff->toDateString(), today()->toDateString()])
                        ->distinct()
                        ->count('attendance_date');

                    if (! $this->rules->qualifiesAsJemaatTetap(
                        $presentSessions,
                        $member->created_at,
                        (bool) $member->st_aktif,
                    )) {
                        continue;
                    }

                    DB::transaction(function () use ($member, $presentSessions, &$promoted): void {
                        $updated = Anggota::query()
                            ->whereKey($member->id)
                            ->where('stat_anggota', 'Simpatisan')
                            ->where('st_aktif', true)
                            ->update(['stat_anggota' => 'Jemaat Tetap']);

                        if ($updated === 0) {
                            return;
                        }

                        $days = (int) $member->created_at->copy()->startOfDay()->diffInDays(today());
                        MemberProgression::create([
                            'anggota_id' => $member->id,
                            'nama' => $member->nama,
                            'from_status' => 'Simpatisan',
                            'to_status' => 'Jemaat Tetap',
                            'present_sessions' => $presentSessions,
                            'window_days' => MemberProgressionRules::SIMPATISAN_WINDOW_DAYS,
                            'reason' => "Aktif, sudah {$days} hari sebagai simpatisan (minimal ".MemberProgressionRules::SIMPATISAN_MINIMUM_AGE_DAYS."), hadir {$presentSessions} tanggal berbeda dalam ".MemberProgressionRules::SIMPATISAN_WINDOW_DAYS.' hari terakhir (minimal '.MemberProgressionRules::SIMPATISAN_PRESENT_SESSIONS.').',
                            'promoted_at' => now(),
                        ]);

                        $promoted++;
                    });
                }
            });

        return $promoted;
    }

    /**
     * Pendatang baru yang memenuhi syarat kehadiran, beserta jumlah tanggal hadirnya.
     *
     * @return array<int, int> [newcomer_id => jumlah tanggal hadir berbeda]
     */
    private function qualifiedNewcomerSessions(): array
    {
        $cutoff = today()->subDays(MemberProgressionRules::NEWCOMER_WINDOW_DAYS);

        return AttendancePb::query()
            ->selectRaw('id_anggota, COUNT(DISTINCT attendance_date) AS sessions')
            ->where('status', 'Present')
            ->whereBetween('attendance_date', [$cutoff->toDateString(), today()->toDateString()])
            ->groupBy('id_anggota')
            ->havingRaw('COUNT(DISTINCT attendance_date) >= ?', [MemberProgressionRules::NEWCOMER_PRESENT_SESSIONS])
            ->pluck('sessions', 'id_anggota')
            ->mapWithKeys(static fn ($sessions, $id): array => [(int) $id => (int) $sessions])
            ->all();
    }
}
