<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = (string) config('nexastock.seed_password');

        if (strlen($password) < 12) {
            throw new RuntimeException('Définissez SEED_PASSWORD (12 caractères minimum) dans .env.');
        }

        $tenant = Tenant::firstOrCreate(
            ['slug' => 'pilote-bouake'],
            ['name' => 'Boutique pilote Pagnes', 'city' => 'Bouaké', 'status' => 'trial', 'trial_ends_at' => now()->addMonths(3)],
        );

        $accounts = [
            ['owner@pilote.test', 'Propriétaire', UserRole::Owner],
            ['stock@pilote.test', 'Gestionnaire', UserRole::StockManager],
            ['vente@pilote.test', 'Vendeur', UserRole::Seller],
        ];

        foreach ($accounts as [$email, $name, $role]) {
            $user = User::firstWhere('email', $email) ?? new User;

            if (! $user->exists) {
                $user->forceFill(compact('email', 'name', 'role', 'password') + ['tenant_id' => $tenant->id])->save();
            }
        }

        // Le scope boutique exige un utilisateur courant.
        Auth::setUser(User::where('email', 'owner@pilote.test')->firstOrFail());

        foreach (['Wax', 'Uniwax', 'Woodin', 'Hitarget', 'Bazin'] as $brand) {
            Category::firstOrCreate(['name' => $brand]);
        }

        Supplier::firstOrCreate(['name' => 'Grossiste Abidjan (démo)'], ['address' => 'Abidjan']);

        Auth::forgetUser();
    }
}
