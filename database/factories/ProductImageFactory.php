<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Factories\Factory;
use LogicException;

class ProductImageFactory extends Factory
{
    protected $model = ProductImage::class;

    public function definition(): array
    {
        $paths = array_map(
            fn (string $path) => 'images/devices/' . basename($path),
            glob(public_path('images/devices/*.jpg')) ?: []
        );
        $used = ProductImage::query()->pluck('path')->all();
        $available = array_values(array_diff($paths, $used));

        if ($available === []) {
            throw new LogicException('No distinct local demo device photos remain for this factory.');
        }

        return [
            'product_id' => Product::factory(),
            'path' => fake()->randomElement($available),
            'is_primary' => true,
            'sort_order' => 0,
        ];
    }
}
