<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_financial_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_financial_record_id')
                ->constrained('sale_financial_records')
                ->restrictOnDelete();
            $table->foreignId('admin_id')->constrained('users')->restrictOnDelete();
            $table->decimal('sale_delta', 10, 2)->default(0);
            $table->decimal('commission_delta', 10, 2)->default(0);
            $table->decimal('seller_net_delta', 10, 2)->default(0);
            $table->string('reason', 500);
            $table->timestamps();

            $table->index(['sale_financial_record_id', 'created_at'], 'sale_adj_record_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_financial_adjustments');
    }
};
