<?php

namespace Database\Seeders;

use App\Models\Providers;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProviderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Providers::create([
            'name' => 'Distribuidora JMP',
            'category_id' => null,
        ]);
        Providers::create([
            'name' => 'Distribuidora MOSCOSO',
            'category_id' => null,
        ]);
        Providers::create([
            'name' => 'Distribuidora MEDIMEX',
            'category_id' => null,
        ]);
        Providers::create([
            'name' => 'Distribuidora DE CASA',
            'category_id' => null,
        ]);
        Providers::create([
            'name' => 'Distribuidora REIDI',
            'category_id' => null,
        ]);
    }
}
