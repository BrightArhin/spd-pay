<?php

namespace Database\Seeders;

use App\Models\Admin\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $roles = [
            ['id' => 1, 'name' => 'User'],
            ['id' => 2, 'name' => 'Admin'],
            ['id' => 3, 'name' => 'Chief Cashier'],
            ['id' => 4, 'name' => 'Deputy Director Finance'],
            ['id' => 5, 'name' => 'Front Desk Cashier'],
        ];

        foreach ($roles as $role){
            Role::create($role);
        }
    }
}
