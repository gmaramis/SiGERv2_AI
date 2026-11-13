<?php

namespace App\Livewire;

use App\Models\User;
use App\Models\Time;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class UserForm extends Component
{
    public ?int $userId = null;
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $new_password = '';
    public string $new_password_confirmation = '';
    public array $roles = [];
    public array $times = [];
    public ?string $formError = null;

    public function mount(?User $user = null): void
    {
        if (! $user?->exists) {
            $this->authorize('create', User::class);
            return;
        }

        $this->authorize('update', $user);
        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->roles = $user->roles()->pluck('id')->all();
        $this->times = $user->times()->pluck('id')->all();
    }
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->userId),
            ],
            'password' => [
                $this->userId ? 'nullable' : 'required',
                'string',
                Password::default(),
            ],
            'new_password' => ['nullable', 'string', 'confirmed', Password::default()],
            'roles' => ['array'],
            'roles.*' => [
                'integer',
                Rule::exists('roles', 'id')->where(
                    'guard_name',
                    config('auth.defaults.guard')
                ),
            ],
            'times' => ['array'],
            'times.*' => ['integer', 'exists:time,id'],
        ];
    }
    public function save(): void
    {
        $this->formError = null;

        try {
            $data = $this->validate($this->rules(), [
                'name.required' => 'Nama wajib diisi.',
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'email.unique' => 'Email ini sudah digunakan.',
                'password.required' => 'Password wajib diisi.',
                'password.min' => 'Password minimal :min karakter.',
                'new_password.min' => 'Password baru minimal :min karakter.',
                'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            ]);
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->validator->errors());
            $this->formError = $exception->validator->errors()->first();

            return;
        }

        $roles = array_map('intval', $data['roles'] ?? []);
        $times = $data['times'] ?? [];
        unset($data['roles'], $data['times'], $data['new_password']);

        $record = DB::transaction(function () use ($data, $roles, $times): User {
            if ($this->userId) {
                $record = User::findOrFail($this->userId);
                $this->authorize('update', $record);

                if ($this->new_password !== '') {
                    $data['password'] = Hash::make($this->new_password);
                } else {
                    unset($data['password']);
                }

                $record->update($data);
            } else {
                $this->authorize('create', User::class);
                $data['password'] = Hash::make($data['password']);
                $record = User::create($data);
            }

            $roleRecords = Role::query()
                ->whereKey($roles)
                ->where('guard_name', config('auth.defaults.guard'))
                ->get();

            $record->syncRoles($roleRecords);
            $record->times()->sync($times);

            return $record;
        });

        session()->flash('success', 'Data berhasil disimpan.');
        $redirectTo = auth()->user()?->can('view_any_user') ? '/admin/users' : '/admin';
        $this->redirect($redirectTo, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.user-form', [
            'roleOptions' => Role::query()
                ->where('guard_name', config('auth.defaults.guard'))
                ->orderBy('name')
                ->get(),
            'timeOptions' => Time::query()->orderBy('nama_time')->get(),
        ])->layout('components.admin-layout', [
            'title' => $this->userId ? 'Edit User' : 'User Baru',
        ]);
    }
}
