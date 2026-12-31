<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        $abilities = [
            'view-costs' => [UserRole::Owner],
            'manage-catalog' => [UserRole::Owner],
            'receive-stock' => [UserRole::Owner],
            'adjust-stock' => [UserRole::Owner, UserRole::StockManager],
            'issue-stock' => [UserRole::Owner],
            'sell' => [UserRole::Owner, UserRole::Seller],
            'cancel-operations' => [UserRole::Owner],
        ];

        foreach ($abilities as $ability => $roles) {
            Gate::define($ability, fn (User $user): bool => in_array($user->role, $roles, true));
        }
    }
}
