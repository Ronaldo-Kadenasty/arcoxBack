<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Role::create([
            'name' => 'Administrator',
        ]);

        Role::create([
            'name' => 'Fake Admin',
        ]);
        
        Role::create([
            'name' => 'General Manager',
        ]);

        Role::create([
            'name' => 'Seller',
        ]);

        Role::create([
            'name' => 'Client',
        ]);

       
    }
}
