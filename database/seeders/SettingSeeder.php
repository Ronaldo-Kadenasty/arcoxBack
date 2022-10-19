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
            'column_name' => 'Descuento',
            'value' => 20,
        ]);
        Setting::create([
            'column_name' => 'Ganancia',
            'value' => 10,
        ]);
    }
}
