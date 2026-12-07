<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table): void {
            $table->string('membership_tier', 16)->nullable()->after('level');
        });

        $now = now();
        foreach ([
            [
                'name' => 'Bronze Membership',
                'name_ar' => 'العضوية البرونزية',
                'description' => 'Redeem 100 points to unlock Bronze membership.',
                'description_ar' => 'استبدل 100 نقطة للحصول على العضوية البرونزية.',
                'points_cost' => 100,
                'benefit_type' => 'membership_bronze',
            ],
            [
                'name' => 'Silver Membership',
                'name_ar' => 'العضوية الفضية',
                'description' => 'Redeem 200 points to upgrade to Silver membership.',
                'description_ar' => 'استبدل 200 نقطة للترقية إلى العضوية الفضية.',
                'points_cost' => 200,
                'benefit_type' => 'membership_silver',
            ],
            [
                'name' => 'Gold Membership',
                'name_ar' => 'العضوية الذهبية',
                'description' => 'Redeem 300 points to upgrade to Gold membership.',
                'description_ar' => 'استبدل 300 نقطة للترقية إلى العضوية الذهبية.',
                'points_cost' => 300,
                'benefit_type' => 'membership_gold',
            ],
        ] as $reward) {
            DB::table('rewards')->updateOrInsert(
                ['name' => $reward['name']],
                [...$reward, 'discount_percent' => null, 'stock' => null, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            );
        }
    }

    public function down(): void
    {
        DB::table('rewards')->whereIn('name', [
            'Bronze Membership',
            'Silver Membership',
            'Gold Membership',
        ])->update(['is_active' => false]);

        Schema::table('profiles', function (Blueprint $table): void {
            $table->dropColumn('membership_tier');
        });
    }
};
