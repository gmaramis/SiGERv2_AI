<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\ChurchInsightsService;
use Mockery;
use Tests\TestCase;

class ChurchInsightsServiceTest extends TestCase
{
    public function test_super_admin_is_granted_visit_attendance_and_member_access_without_individual_permissions(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('hasRole')->with('super_admin')->andReturn(true);
        $user->shouldReceive('can')->andReturn(false);

        $access = app(ChurchInsightsService::class)->accessFor($user);

        $this->assertTrue($access['is_super_admin']);
        $this->assertTrue($access['member_data']);
        $this->assertTrue($access['attendance_data']);
        $this->assertTrue($access['class_data']);
        $this->assertTrue($access['visit_recommendations']);
        $this->assertTrue($access['user_data']);
        $this->assertContains(
            ['name' => 'Kunjungan jemaat', 'path' => '/admin/kunjungan-aj'],
            $access['accessible_pages'],
        );
        $this->assertContains(
            ['name' => 'Pengguna', 'path' => '/admin/users'],
            $access['accessible_pages'],
        );
    }

    public function test_user_without_data_permissions_gets_no_member_or_attendance_context(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('hasRole')->with('super_admin')->andReturn(false);
        $user->shouldReceive('can')->andReturn(false);

        $access = app(ChurchInsightsService::class)->accessFor($user);

        $this->assertFalse($access['member_data']);
        $this->assertFalse($access['attendance_data']);
        $this->assertFalse($access['visit_recommendations']);
        $this->assertFalse($access['user_data']);
        $this->assertSame([], $access['accessible_pages']);
    }

    public function test_user_page_permission_grants_only_user_account_access(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('hasRole')->with('super_admin')->andReturn(false);
        $user->shouldReceive('can')
            ->andReturnUsing(fn (string $permission): bool => $permission === 'view_any_user');

        $access = app(ChurchInsightsService::class)->accessFor($user);

        $this->assertTrue($access['user_data']);
        $this->assertFalse($access['member_data']);
        $this->assertSame(
            [['name' => 'Pengguna', 'path' => '/admin/users']],
            $access['accessible_pages'],
        );
    }

    public function test_general_related_data_search_extracts_the_person_name_without_the_word_name(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('hasRole')->with('super_admin')->andReturn(false);
        $user->shouldReceive('can')->andReturn(false);

        $context = app(ChurchInsightsService::class)->forUser(
            $user,
            'Coba carikan data yang berhubungan dengan zonatan sihombing',
        );

        $this->assertSame('zonatan sihombing', $context['person_lookup']['search']);
        $this->assertFalse($context['person_lookup']['member_data_available']);
        $this->assertFalse($context['person_lookup']['user_data_available']);
        $this->assertSame([], $context['person_lookup']['members']);
        $this->assertSame([], $context['person_lookup']['users']);
    }
}
