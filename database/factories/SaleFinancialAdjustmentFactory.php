<?php

namespace Database\Factories;

use App\Models\SaleFinancialAdjustment;
use App\Models\SaleFinancialRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SaleFinancialAdjustmentFactory extends Factory
{
    protected $model = SaleFinancialAdjustment::class;

    public function definition(): array
    {
        return [
            'sale_financial_record_id' => SaleFinancialRecord::factory(),
            'admin_id' => User::factory()->state(['role' => 'admin']),
            'sale_delta' => 0,
            'commission_delta' => 0,
            'seller_net_delta' => 0,
            'reason' => $this->faker->sentence(),
        ];
    }
}
