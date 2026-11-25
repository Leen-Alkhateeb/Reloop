<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Product;
use App\Models\SaleFinancialRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SaleFinancialRecordFactory extends Factory
{
    protected $model = SaleFinancialRecord::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'seller_id' => User::factory(),
            'sale_amount' => 80,
            'commission_amount' => 16,
            'seller_net_amount' => 64,
            'commission_rate' => 20,
            'completed_at' => now(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (SaleFinancialRecord $record): void {
            $record->seller_id = Order::findOrFail($record->order_id)->seller_id;
        });
    }
}
