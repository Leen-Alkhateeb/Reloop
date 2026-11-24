<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {

    Schema::create('collection_points', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('city');
        $table->string('address');
        $table->decimal('latitude', 10, 7)->nullable();
        $table->decimal('longitude', 10, 7)->nullable();
        $table->string('phone', 20)->nullable();
        $table->string('working_hours')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    }

    public function down(): void
    {
        Schema::dropIfExists('collection_points');
    }
};