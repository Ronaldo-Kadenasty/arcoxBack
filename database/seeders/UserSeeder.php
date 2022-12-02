<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        User::create([
            'name' => 'Marco Hernández',
            'slug' => 'marco-hernandez',
            'address' => 'Xalapa, Veracruz, México.',
            'phone' => '2283456789',
            'business' => 'arcox',
            'email' => 'administrador@arcox.com',
            'password' => bcrypt('M@rco1996'),
        ]);
        User::create([
            'name' => 'Antonio Salas',
            'slug' => 'antonio-salas',
            'address' => 'Xalapa, Veracruz, México.',
            'phone' => '2283456790',
            'email' => 'gerente@arcox.com',
            'password' => bcrypt('M@rco1996'),
        ]);
        User::create([
            'name' => 'Marco Salas',
            'slug' => 'marco-salas',
            'address' => 'Xalapa, Veracruz, México.',
            'phone' => '2283456791',
            'email' => 'vendedor@arcox.com',
            'password' => bcrypt('M@rco1996'),
        ]);
        User::create([
            'name' => 'Fake Administrator',
            'slug' => 'fake-administrator',
            'address' => 'Xalapa, Veracruz, México.',
            'phone' => '2283456792',
            'email' => 'fakeadmin@arcox.com',
            'password' => bcrypt('M@rco1996'),
        ]);
    }
}
