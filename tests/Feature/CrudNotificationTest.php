<?php

namespace Tests\Feature;

use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class CrudNotificationTest extends TestCase
{
    public function test_successful_crud_action_message_is_visible_in_the_toast(): void
    {
        $this->withSession(['success' => 'Data berhasil disimpan.'])
            ->view('components.toast')
            ->assertSee('Data berhasil disimpan.')
            ->assertSee('data-toast')
            ->assertSee("window.addEventListener('notify', show)", false);
    }

    public function test_successful_delete_message_is_visible_in_the_toast(): void
    {
        $this->withSession(['success' => 'Data berhasil dihapus.'])
            ->view('components.toast')
            ->assertSee('Data berhasil dihapus.');
    }

    public function test_validation_errors_are_shown_in_the_toast(): void
    {
        $errors = new ViewErrorBag;
        $errors->put('default', new MessageBag([
            'password' => ['The password field must be at least 8 characters.'],
            'email' => ['The email has already been taken.'],
        ]));

        $this->view('components.toast', ['errors' => $errors])
            ->assertSee('Data belum berhasil disimpan.')
            ->assertSee('The password field must be at least 8 characters.')
            ->assertSee('The email has already been taken.')
            ->assertSee('role="alert"', false)
            ->assertSee('data-toast-icon="error"', false);
    }

    public function test_toast_is_hidden_until_a_message_is_available(): void
    {
        $this->view('components.toast')
            ->assertSee('data-toast', false)
            ->assertSee('hidden', false)
            ->assertSee('data-toast-icon="success"', false)
            ->assertSee('data-toast-icon="error"', false);
    }

    public function test_login_validation_message_is_rendered_in_the_toast(): void
    {
        $errors = new ViewErrorBag;
        $errors->put('default', new MessageBag([
            'email' => ['Email atau password tidak sesuai.'],
        ]));

        $this->withSession(['errors' => $errors])
            ->get('/login')
            ->assertOk()
            ->assertSee('Email atau password tidak sesuai.')
            ->assertSee('role="alert"', false)
            ->assertSee('data-toast-icon="success"', false)
            ->assertSee('data-toast-icon="error"', false);
    }

    public function test_user_form_shows_a_validation_error_summary(): void
    {
        $this->view('livewire.user-form', [
            'userId' => null,
            'formError' => 'Password minimal 8 karakter.',
            'roleOptions' => collect(),
            'timeOptions' => collect(),
            'errors' => new ViewErrorBag,
        ])
            ->assertSee('Data belum berhasil disimpan.')
            ->assertSee('Password minimal 8 karakter.')
            ->assertSee('role="alert"', false);
    }
}
