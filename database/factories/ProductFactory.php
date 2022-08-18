<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        $name = $this->faker->unique()->word(20);

        return [
            'slug' => Str::slug($name),
            'name' => $name,
            'description' => $this->faker->text(250),
            'stock' => $this->faker->unique(true)->numberBetween($min = 1, $max =  50),
            'barcode' => $this->faker->unique(true)->numberBetween($min = 1, $max = 10000),
            'net_cost' => $this->faker->unique(true)->numberBetween($min = 50, $max = 100),
            'price' => $this->faker->unique(true)->numberBetween($min = 50, $max = 100),
            'alerts' => 1,
            'category_id' => Category::all()->random()->id,
        ];
    }
}
