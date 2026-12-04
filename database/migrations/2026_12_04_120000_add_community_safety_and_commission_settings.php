<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        Schema::table('messages', function (Blueprint $table) {
            $table->boolean('is_violation')->default(false)->after('body');
            $table->string('violation_reason')->nullable()->after('is_violation');
            $table->index(['is_violation', 'created_at'], 'messages_violation_created_idx');
        });
        Schema::create('platform_settings', function (Blueprint $table) { $table->string('key')->primary(); $table->string('value'); $table->timestamps(); });
        DB::table('platform_settings')->insert(['key'=>'commission_rate','value'=>'20','created_at'=>now(),'updated_at'=>now()]);
    }
    public function down(): void {
        Schema::dropIfExists('platform_settings');
        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('messages_violation_created_idx');
            $table->dropColumn(['is_violation', 'violation_reason']);
        });
    }
};
