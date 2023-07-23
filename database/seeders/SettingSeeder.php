<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Setting::create([
            'column_name' => 'Descuento general SAT (%)',
            'value' => 20,
            'slug' => 'descuento-sat'
        ]);

        Setting::create([
            'column_name' => 'Descuento por producto UDV ($)',
            'value' => 100,
            'slug' => 'descuento-udv'
        ]);
    }
}
