<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('technician_id')->constrained('users');
            $table->enum('grade', ['A', 'B', 'C', 'D'])->nullable();
            $table->enum('outcome', ['repairable', 'parts_only', 'recycle_only'])->default('recycle_only');
            $table->decimal('repair_cost', 10, 2)->nullable();
            $table->decimal('estimated_resale_price', 10, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('inspected_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_inspections');
    }
};