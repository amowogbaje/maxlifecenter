<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\PermissionSeeder;
use Illuminate\Console\Command;

class SyncPermissions extends Command
{
    protected $signature = 'permissions:sync';
    protected $description = 'Create any new permissions and attach them to the Super Admin role (ID 1)';

    public function handle(): int
    {
        $this->info('Syncing permissions...');

        // $this->call() runs an artisan command, so seed through db:seed.
        $this->call('db:seed', ['--class' => PermissionSeeder::class, '--force' => true]);

        $role = Role::find(1) ?? Role::forceCreate(['id' => 1, 'name' => 'super admin']);

        $admin = Admin::orderBy('id')->first();
        if ($admin && $admin->role_id !== $role->id) {
            $admin->update(['role_id' => $role->id]);
        }

        $newPermissions = Permission::whereDoesntHave('roles', fn ($q) => $q->where('roles.id', $role->id))->pluck('id');

        if ($newPermissions->isEmpty()) {
            $this->info('No new permissions to attach.');

            return self::SUCCESS;
        }

        $role->permissions()->attach($newPermissions);

        $this->info("Attached {$newPermissions->count()} permission(s) to role #{$role->id}.");

        return self::SUCCESS;
    }
}
