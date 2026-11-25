<?php

namespace Database\Factories;

use App\Models\Reward;
use Illuminate\Database\Eloquent\Factories\Factory;

class RewardFactory extends Factory
{
    protected $model = Reward::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'name_ar' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'description_ar' => fake()->sentence(),
            'points_cost' => fake()->numberBetween(100, 1500),
            'stock' => fake()->optional()->numberBetween(1, 100),
            'is_active' => true,
        ];
    }
}
