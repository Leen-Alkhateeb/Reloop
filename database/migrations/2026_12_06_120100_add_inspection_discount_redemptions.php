<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('discount_submission_id')
                ->nullable()
                ->unique()
                ->after('discount_percent')
                ->constrained('submissions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropForeign(['discount_submission_id']);
            $table->dropUnique(['discount_submission_id']);
            $table->dropColumn('discount_submission_id');
        });
    }
};
