<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $name = 'Coca Cola piece';
        Product::create([
            'slug' => Str::slug($name),
            'name' => $name,
            'description' => 'Coca cola pieza',
            'stock' => 40,
            'udv_max_stock' => 50,
            'barcode' => 1001,
            'net_cost' => 20,
            'price' => 23,
            'last_price' => 300,
            'total_package' => 0,
            'pieces_per_package' => NULL,
            'profit_percentage' => 15,
            'image' => 'images_products/20221126-034806pm.jpg',
            'type' => 'piece',
            'piece_id' => NULL,
            'category_id' => 5,
            'provider_id' => 2,
        ]);

        $name = 'Coca Cola paquete';
        Product::create([
            'slug' => Str::slug($name),
            'name' => $name,
            'description' => 'Coca cola paquete',
            'stock' => 40,
            'udv_max_stock' => 50,
            'barcode' => 1002,
            'net_cost' => 400,
            'price' => 460,
            'last_price' => 300,
            'total_package' => 2,
            'pieces_per_package' => 20,
            'profit_percentage' => 15,
            'image' => 'images_products/20221126-034806pm.jpg',
            'type' => 'package',
            'piece_id' => 1,
            'category_id' => 5,
            'provider_id' => 2,
        ]);


        $name = 'Gel antibacterial';
        Product::create([
            'slug' => Str::slug($name),
            'name' => $name,
            'description' => 'Gel antibacterial',
            'stock' => 40,
            'udv_max_stock' => 50,
            'barcode' => 1003,
            'net_cost' => 20,
            'price' => 23,
            'last_price' => 300,
            'total_package' => 0,
            'pieces_per_package' => NULL,
            'profit_percentage' => 15,
            'image' => 'images_products/20221126-034806pm.jpg',
            'type' => 'piece',
            'piece_id' => NULL,
            'category_id' => 5,
            'provider_id' => 2,
        ]);
    }
}
