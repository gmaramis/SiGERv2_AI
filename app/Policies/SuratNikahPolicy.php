<?php

namespace App\Policies;

use App\Models\User;
use App\Models\SuratNikah;
use Illuminate\Auth\Access\HandlesAuthorization;

class SuratNikahPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_surat::nikah');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, SuratNikah $suratNikah): bool
    {
        return $user->can('view_surat::nikah');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_surat::nikah');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, SuratNikah $suratNikah): bool
    {
        return $user->can('update_surat::nikah');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, SuratNikah $suratNikah): bool
    {
        return $user->can('delete_surat::nikah');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_surat::nikah');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, SuratNikah $suratNikah): bool
    {
        return $user->can('force_delete_surat::nikah');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_surat::nikah');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, SuratNikah $suratNikah): bool
    {
        return $user->can('restore_surat::nikah');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_surat::nikah');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, SuratNikah $suratNikah): bool
    {
        return $user->can('replicate_surat::nikah');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_surat::nikah');
    }
}
