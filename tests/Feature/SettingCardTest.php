<?php

namespace Tests\Feature;

use App\Livewire\SettingCard;
use App\Models\User;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class SettingCardTest extends TestCase
{
    public function test_it_prompts_the_user_to_select_an_event_when_none_is_selected(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('hasRole')->with('super_admin')->andReturn(true);
        $this->actingAs($user);

        Livewire::test(SettingCard::class)
            ->assertSee('Pilih kegiatan untuk mengatur kartu')
            ->assertSee('Buka daftar kegiatan')
            ->assertDontSee('var pdf_url');
    }

    public function test_it_rejects_users_without_event_permission(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('hasRole')->with('super_admin')->andReturn(false);
        $user->shouldReceive('can')->andReturn(false);
        $this->actingAs($user);

        Livewire::test(SettingCard::class)->assertForbidden();
    }
}
