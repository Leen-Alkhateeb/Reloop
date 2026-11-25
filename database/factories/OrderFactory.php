<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'order_number' => 'RL-' . fake()->unique()->bothify('##########'),
            'user_id' => User::factory(),
            'product_id' => Product::factory(),
            'seller_id' => null,
            'quantity' => 1,
            'unit_price' => 80,
            'discount_percent' => 0,
            'points_used' => 0,
            'total' => 80,
            'status' => 'pending',
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Order $order): void {
            if ($order->seller_id === null && $order->product_id !== null) {
                $order->seller_id = Product::findOrFail($order->product_id)->seller_id;
            }
        });
    }
}
