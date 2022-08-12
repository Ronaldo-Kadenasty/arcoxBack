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
            'email' => 'marco@axincapital.com',
            'password' => bcrypt('M@rco1996'),
        ]);
        User::create([
            'name' => 'Antonio Salas',
            'slug' => 'antonio-salas',
            'email' => 'marc0.4ntonio.1996@gmail.com',
            'password' => bcrypt('M@rco1996'),
        ]);
    }
}
