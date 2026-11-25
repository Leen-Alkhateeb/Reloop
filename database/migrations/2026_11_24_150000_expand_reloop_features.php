<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('user')->after('password');
            $table->boolean('is_active')->default(true)->after('role');
            $table->string('google_id')->nullable()->unique()->after('email');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE submission_images ADD data LONGBLOB NULL AFTER path');
        } else {
            Schema::table('submission_images', function (Blueprint $table) {
                $table->binary('data')->nullable()->after('path');
            });
        }

        Schema::table('submission_images', function (Blueprint $table) {
            $table->string('mime_type', 100)->nullable()->after('data');
            $table->unsignedBigInteger('file_size')->nullable()->after('mime_type');
            $table->string('file_hash', 64)->nullable()->after('file_size');
            $table->index('file_hash');
        });

        Schema::table('submissions', function (Blueprint $table) {
            $table->string('device_type')->nullable()->after('title');
            $table->string('brand')->nullable()->after('device_type');
            $table->string('model')->nullable()->after('brand');
            $table->text('specifications')->nullable()->after('model');
            $table->decimal('estimated_value', 10, 2)->nullable()->after('specifications');
            $table->timestamp('inspection_time')->nullable()->after('estimated_value');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('seller_id')->nullable()->after('category_id')->constrained('users')->nullOnDelete();
            $table->enum('condition', ['new', 'excellent', 'good', 'fair', 'poor'])->default('good')->after('grade');
        });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        } else {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('status_new')->default('pending')->after('total');
            });
            DB::table('orders')->update(['status_new' => DB::raw('status')]);
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('status');
                $table->renameColumn('status_new', 'status');
            });
        }
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('orders', function (Blueprint $table) {
                $table->enum('status', ['pending', 'paid', 'completed', 'cancelled'])->default('pending')->after('total');
                $table->string('payment_provider')->nullable()->after('status');
                $table->string('payment_reference')->nullable()->after('payment_provider');
                $table->foreignId('seller_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            });
        } else {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('payment_provider')->nullable();
                $table->string('payment_reference')->nullable();
                $table->foreignId('seller_id')->nullable()->constrained('users')->nullOnDelete();
            });
        }

        Schema::create('sale_financial_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('sale_amount', 10, 2);
            $table->decimal('commission_amount', 10, 2);
            $table->decimal('seller_net_amount', 10, 2);
            $table->decimal('commission_rate', 5, 2)->default(20);
            $table->timestamp('completed_at');
            $table->timestamps();
        });

        Schema::create('friendships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['pending', 'accepted', 'rejected', 'cancelled'])->default('pending');
            $table->timestamps();
            $table->unique(['requester_id', 'recipient_id']);
            $table->index(['recipient_id', 'status']);
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_one_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_two_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_one_id', 'user_two_id']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['conversation_id', 'created_at']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('rewards', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('points_cost');
            $table->unsignedInteger('stock')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->nullableMorphs('subject');
            $table->json('changes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('rewards');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('friendships');
        Schema::dropIfExists('sale_financial_records');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('seller_id');
            $table->dropColumn(['payment_provider', 'payment_reference']);
            $table->dropColumn('status');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('status', ['pending', 'confirmed', 'delivered', 'cancelled'])->default('pending');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('seller_id');
            $table->dropColumn('condition');
        });
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropColumn(['device_type', 'brand', 'model', 'specifications', 'estimated_value', 'inspection_time']);
        });
        Schema::table('submission_images', function (Blueprint $table) {
            $table->dropIndex(['file_hash']);
            $table->dropColumn(['data', 'mime_type', 'file_size', 'file_hash']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn(['role', 'is_active', 'google_id']);
        });
    }
};
