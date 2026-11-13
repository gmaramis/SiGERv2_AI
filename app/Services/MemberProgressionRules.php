<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class MemberProgressionRules
{
    public const NEWCOMER_PRESENT_SESSIONS = 8;

    public const NEWCOMER_WINDOW_DAYS = 84;

    public const SIMPATISAN_PRESENT_SESSIONS = 12;

    public const SIMPATISAN_WINDOW_DAYS = 180;

    public const SIMPATISAN_MINIMUM_AGE_DAYS = 90;

    public const INACTIVE_ABSENCE_SESSIONS = 3;

    public const INACTIVE_WINDOW_DAYS = 28;

    /**
     * @param  array<string, mixed>  $profile
     * @return list<string>
     */
    public function missingNewcomerProfileFields(array $profile): array
    {
        $required = [
            'jk' => 'jenis kelamin',
            'tempat_lahir' => 'tempat lahir',
            'email' => 'email',
            'status_nikah' => 'status pernikahan',
            'pend_akhir' => 'pendidikan terakhir',
        ];

        return collect($required)
            ->filter(fn (string $label, string $field): bool => blank($profile[$field] ?? null))
            ->values()
            ->all();
    }

    public function qualifiesAsSimpatisan(int $presentSessions): bool
    {
        return $presentSessions >= self::NEWCOMER_PRESENT_SESSIONS;
    }

    public function qualifiesAsJemaatTetap(
        int $presentSessions,
        ?Carbon $memberSince,
        bool $active,
        ?Carbon $asOf = null,
    ): bool {
        $asOf ??= now();

        return $active
            && $presentSessions >= self::SIMPATISAN_PRESENT_SESSIONS
            && $memberSince !== null
            && $memberSince->lte($asOf->copy()->subDays(self::SIMPATISAN_MINIMUM_AGE_DAYS));
    }
}
