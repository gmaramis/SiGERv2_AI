<?php

namespace Tests\Unit;

use App\Services\MemberProgressionRules;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class MemberProgressionRulesTest extends TestCase
{
    public function test_newcomer_threshold_is_eight_distinct_present_sessions(): void
    {
        $rules = new MemberProgressionRules;

        $this->assertFalse($rules->qualifiesAsSimpatisan(7));
        $this->assertTrue($rules->qualifiesAsSimpatisan(8));
    }

    public function test_simpatisan_requires_attendance_age_and_active_status(): void
    {
        $rules = new MemberProgressionRules;
        $joinedAt = Carbon::parse('2026-01-01');
        $asOf = Carbon::parse('2026-04-01');

        $this->assertFalse($rules->qualifiesAsJemaatTetap(11, $joinedAt, true, $asOf));
        $this->assertFalse($rules->qualifiesAsJemaatTetap(12, $asOf->copy()->subDays(89), true, $asOf));
        $this->assertFalse($rules->qualifiesAsJemaatTetap(12, $joinedAt, false, $asOf));
        $this->assertTrue($rules->qualifiesAsJemaatTetap(12, $joinedAt, true, $asOf));
    }

    public function test_incomplete_profiles_list_only_missing_required_transition_fields(): void
    {
        $rules = new MemberProgressionRules;

        $this->assertSame(
            ['jenis kelamin', 'email'],
            $rules->missingNewcomerProfileFields([
                'jk' => null,
                'tempat_lahir' => 'Manado',
                'email' => '',
                'status_nikah' => 'Single',
                'pend_akhir' => 'SMA/SMK',
            ]),
        );
        $this->assertSame([], $rules->missingNewcomerProfileFields([
            'jk' => 'Wanita',
            'tempat_lahir' => 'Manado',
            'email' => 'jemaat@example.com',
            'status_nikah' => 'Single',
            'pend_akhir' => 'SMA/SMK',
        ]));
    }
}
