<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rewards', function (Blueprint $table): void {
            $table->string('benefit_type', 32)->default('standard');
            $table->unsignedTinyInteger('discount_percent')->nullable();
        });

        Schema::table('point_transactions', function (Blueprint $table): void {
            $table->string('reward_code')->nullable()->unique();
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('reward_discount_transaction_id')
                ->nullable()
                ->unique()
                ->constrained('point_transactions')
                ->nullOnDelete();
        });

        DB::table('rewards')->whereIn('name', [
            'Eco Gift Card',
            'Refurbished Accessory Kit',
            'Repair Starter Pack',
            'Community Contribution Badge',
        ])->update(['is_active' => false]);

        $now = now();
        foreach ([
            [
                'name' => '5% Device Purchase Discount',
                'name_ar' => 'خصم 5٪ على شراء جهاز',
                'description' => 'Redeem 1,200 points for 5% off one device purchase in the marketplace.',
                'description_ar' => 'استبدل 1,200 نقطة للحصول على خصم 5٪ على شراء جهاز واحد من السوق.',
                'points_cost' => 1200,
                'benefit_type' => 'device_discount',
                'discount_percent' => 5,
            ],
            [
                'name' => '5% Phone Repair Discount',
                'name_ar' => 'خصم 5٪ على صيانة الهاتف',
                'description' => 'Redeem 900 points for 5% off a phone repair. Share the voucher code with RELOOP when requesting service.',
                'description_ar' => 'استبدل 900 نقطة للحصول على خصم 5٪ على صيانة الهاتف. أرسل رمز القسيمة لفريق RELOOP عند طلب الخدمة.',
                'points_cost' => 900,
                'benefit_type' => 'repair_discount',
                'discount_percent' => 5,
            ],
            [
                'name' => '10% Device Purchase Discount',
                'name_ar' => 'خصم 10٪ على شراء جهاز',
                'description' => 'Redeem 3,000 points for 10% off one device purchase in the marketplace.',
                'description_ar' => 'استبدل 3,000 نقطة للحصول على خصم 10٪ على شراء جهاز واحد من السوق.',
                'points_cost' => 3000,
                'benefit_type' => 'device_discount',
                'discount_percent' => 10,
            ],
        ] as $reward) {
            DB::table('rewards')->updateOrInsert(
                ['name' => $reward['name']],
                [...$reward, 'stock' => null, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            );
        }
    }

    public function down(): void
    {
        DB::table('rewards')->whereIn('name', [
            '5% Device Purchase Discount',
            '5% Phone Repair Discount',
            '10% Device Purchase Discount',
        ])->update(['is_active' => false]);
        DB::table('rewards')->whereIn('name', [
            'Eco Gift Card',
            'Refurbished Accessory Kit',
            'Repair Starter Pack',
            'Community Contribution Badge',
        ])->update(['is_active' => true]);

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropForeign(['reward_discount_transaction_id']);
            $table->dropUnique(['reward_discount_transaction_id']);
            $table->dropColumn('reward_discount_transaction_id');
        });

        Schema::table('point_transactions', function (Blueprint $table): void {
            $table->dropUnique(['reward_code']);
            $table->dropColumn('reward_code');
        });

        Schema::table('rewards', function (Blueprint $table): void {
            $table->dropColumn(['benefit_type', 'discount_percent']);
        });
    }
};
