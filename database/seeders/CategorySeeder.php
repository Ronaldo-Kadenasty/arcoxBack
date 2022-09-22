<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {

        Category::create([
            'name' => 'Papelería',
            'slug' => 'papeleria',
            'description' => 'Papelería',
        ]);
        Category::create([
            'name' => 'Medicamento',
            'slug' => 'medicamento',
            'description' => 'Medicamento',
        ]);
        Category::create([
            'name' => 'Material de curación',
            'slug' => 'material-de-curacion',
            'description' => 'Material de curación',
        ]);
        Category::create([
            'name' => 'Higiene personal (o perfumería)',
            'slug' => 'higiene-personal',
            'description' => 'Higiene personal (o perfumería)',
        ]);
        Category::create([
            'name' => 'Abarrotes',
            'slug' => 'abarrotes',
            'description' => 'Abarrotes',
        ]);
        Category::create([
            'name' => 'Periféricos',
            'slug' => 'perifericos',
            'description' => 'Canales de celular, cargadores, fundas',
        ]);

    }
}
