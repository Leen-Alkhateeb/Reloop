<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('point_transactions', function (Blueprint $table): void {
            $table->uuid('request_key')->nullable()->after('reference_id');
            $table->unique(['user_id', 'request_key'], 'point_transactions_user_request_unique');
        });
    }

    public function down(): void
    {
        Schema::table('point_transactions', function (Blueprint $table): void {
            $table->dropUnique('point_transactions_user_request_unique');
            $table->dropColumn('request_key');
        });
    }
};
