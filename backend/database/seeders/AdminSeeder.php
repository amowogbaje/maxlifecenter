<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /**
     * Creates the first Super Admin (safe to run more than once).
     * Credentials come from ADMIN_EMAIL / ADMIN_PASSWORD; without ADMIN_PASSWORD
     * a random password is generated and printed once.
     */
    public function run(): void
    {
        $email = config('app.seed_admin_email');

        if (Admin::where('email', $email)->exists()) {
            $this->command?->info("Admin {$email} already exists - skipping.");

            return;
        }

        $password = config('app.seed_admin_password') ?: Str::password(16, symbols: false);
        $role = Role::find(1) ?? Role::forceCreate(['id' => 1, 'name' => 'super admin']);

        Admin::create([
            'first_name' => 'Super',
            'last_name'  => 'Admin',
            'email'      => $email,
            'password'   => Hash::make($password),
            'role_id'    => $role->id,
        ]);

        $this->command?->warn("Created admin {$email}" . (config('app.seed_admin_password') ? '' : " with password: {$password}  (change it after logging in)"));
    }
}
