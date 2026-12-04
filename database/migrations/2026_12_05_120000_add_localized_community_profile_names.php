<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('profiles', function (Blueprint $table): void {
            $table->string('display_name_ar')->nullable();
            $table->string('display_name_en')->nullable();
        });
        Schema::table('community_posts', function (Blueprint $table): void {
            $table->text('body_ar')->nullable();
            $table->text('body_en')->nullable();
        });
    }
    public function down(): void {
        Schema::table('community_posts', function (Blueprint $table): void { $table->dropColumn(['body_ar','body_en']); });
        Schema::table('profiles', function (Blueprint $table): void { $table->dropColumn(['display_name_ar','display_name_en']); });
    }
};
