<?php

namespace App\Policies;

use App\Models\User;
use App\Models\DailyPlanning;
use Illuminate\Auth\Access\HandlesAuthorization;

class DailyPlanningPolicy
{
    use HandlesAuthorization;
    

    public function before(User $user, string $ability)
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return true;
        //return (
        //    $user->can('view_any_daily::planning') ||
        //    $user->can('view_daily::planning')
        //);
    }

    public function view(User $user, DailyPlanning $dailyPlanning): bool
    {
        if ($user->can('view_any_daily::planning')) {
            return true;
        }

        return (
            $user->can('view_daily::planning') &&
            $dailyPlanning->id_user === $user->id
        );
    }

    public function create(User $user): bool
    {
        return $user->can('create_daily::planning');
    }

   public function update(User $user, DailyPlanning $dailyPlanning): bool
    {
        return (int) $user->id === (int) $dailyPlanning->id_user;
    }

    public function delete(User $user, DailyPlanning $dailyPlanning): bool
    {
        return (int) $user->id === (int) $dailyPlanning->id_user;
    }


    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_daily::planning');
    }

    public function forceDelete(User $user, DailyPlanning $dailyPlanning): bool
    {
        return $user->can('force_delete_daily::planning');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_daily::planning');
    }

    public function restore(User $user, DailyPlanning $dailyPlanning): bool
    {
        return $user->can('restore_daily::planning');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_daily::planning');
    }

    public function replicate(User $user, DailyPlanning $dailyPlanning): bool
    {
        return $user->can('replicate_daily::planning');
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_daily::planning');
    }
}
