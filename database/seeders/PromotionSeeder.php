<?php

namespace Database\Seeders;

use App\Models\Promotion;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PromotionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Promotion::create([
            'code' => 'DxC',
            'description' => 'Descuento por compra',
        ]);
        Promotion::create([
            'code' => 'CPxP',
            'description' => 'Cantidad de productos regala productos',
        ]);
        Promotion::create([
            'code' => 'CxP',
            'description' => 'Cantidad de compra regala producto',
        ]);
        Promotion::create([
            'code' => 'PxQR',
            'description' => 'Producto regalado por QR, en ventas de UDV',
        ]);
    }
}
