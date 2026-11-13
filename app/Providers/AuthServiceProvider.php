<?php

namespace App\Providers;

use App\Models\DailyPlanning;
use App\Policies\DailyPlanningPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        DailyPlanning::class => DailyPlanningPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();
    }
}
