<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PermissionSeeder::class);

        // The Super Admin role (ID 1) owns every permission.
        $role = Role::find(1) ?? Role::forceCreate(['id' => 1, 'name' => 'super admin']);
        $role->permissions()->syncWithoutDetaching(Permission::pluck('id'));

        $this->call(AdminSeeder::class);
    }
}
