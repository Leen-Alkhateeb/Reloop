<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collection_points', function (Blueprint $table) {
            $table->boolean('is_demo')->default(false);
            $table->boolean('is_verified')->default(false);
        });

        DB::table('collection_points')
            ->whereIn('name', [
                'Central ReLoop Hub',
                'North Loop Center',
                'Jordan Valley Exchange',
                'Eastside Tech Desk',
            ])
            ->update(['is_demo' => true]);
    }

    public function down(): void
    {
        Schema::table('collection_points', function (Blueprint $table) {
            $table->dropColumn(['is_demo', 'is_verified']);
        });
    }
};
