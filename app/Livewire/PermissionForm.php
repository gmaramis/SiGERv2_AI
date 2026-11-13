<?php

namespace App\Livewire;

use App\Models\Permission;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class PermissionForm extends Component
{
    public ?int $permissionId = null;
    public string $name = '';
    public string $guard_name = 'web';
    public function mount(?Permission $permission = null): void { if (! $permission?->exists) { $this->authorize('create', Permission::class); return; } $this->authorize('update', $permission); $this->permissionId = $permission->id; $this->name = $permission->name; $this->guard_name = $permission->guard_name; }
    protected function rules(): array { return ['name' => ['required', 'string', 'max:255'], 'guard_name' => ['required', 'string', 'max:255']]; }
    public function save(): void { $data = $this->validate(); if ($this->permissionId) { $record = Permission::findOrFail($this->permissionId); $this->authorize('update', $record); $record->update($data); } else { Permission::create($data); } session()->flash('success', 'Data berhasil disimpan.'); $this->redirect('/admin/permissions', navigate: true); }
    public function render(): View { return view('livewire.permission-form')->layout('components.admin-layout', ['title' => $this->permissionId ? 'Edit Permission' : 'Permission Baru']); }
}
