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
            'email' => 'marco@axincapital.com',
            'password' => bcrypt('M@rco1996'),
        ]);
        User::create([
            'name' => 'Antonio Salas',
            'slug' => 'antonio-salas',
            'address' => 'Xalapa, Veracruz, México.',
            'phone' => '2283456789',
            'business' => 'Tiendita',
            'email' => 'marc0.4ntonio.1996@gmail.com',
            'password' => bcrypt('M@rco1996'),
        ]);
    }
}
