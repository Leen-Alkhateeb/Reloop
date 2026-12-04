<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('community_posts', function (Blueprint $table): void {
            $table->string('service', 32)->nullable()->after('body');
            $table->unsignedTinyInteger('rating')->nullable()->after('service');
            $table->index(['service', 'created_at'], 'community_posts_service_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('community_posts', function (Blueprint $table): void {
            $table->dropIndex('community_posts_service_created_idx');
            $table->dropColumn(['service', 'rating']);
        });
    }
};
