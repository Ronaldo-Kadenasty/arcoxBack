<?php

namespace Database\Seeders;

use App\Models\Udv;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UdvSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Udv::create([
            'name' => 'Coatepec',
            'travel_route' => 'Coatepec',
            'car_registration_number' => 12345,
            'seller_id' => 3,
        ]);
    }
}
