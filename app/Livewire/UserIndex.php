<?php

namespace App\Livewire;

use App\Models\AttendanceUser;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class UserIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $record = User::findOrFail($id);
        $this->authorize('delete', $record);
        $this->resetErrorBag('delete');

        if ($record->id === Auth::id()) {
            $this->addError('delete', 'Akun yang sedang digunakan tidak dapat dihapus.');

            return;
        }

        if ($record->times()->exists()) {
            $this->addError('delete', 'User masih digunakan oleh TIME.');

            return;
        }

        if (AttendanceUser::query()->where('id_user', $record->id)->exists()) {
            $this->addError('delete', 'User masih memiliki data absensi staff.');

            return;
        }

        $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success');
    }

    public function render(): View
    {
        return view('livewire.user-index', [
            'users' => User::query()
                ->with(['times', 'roles'])
                ->when($this->search !== '', function ($query): void {
                    $query->where(function ($query): void {
                        $query->where('name', 'like', '%'.$this->search.'%')
                            ->orWhere('email', 'like', '%'.$this->search.'%');
                    });
                })
                ->latest('id')
                ->paginate(15),
        ])->layout('components.admin-layout', ['title' => 'Users']);
    }
}
