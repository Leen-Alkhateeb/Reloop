<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('locale', 5)->default('en')->change();
            if (! Schema::hasColumn('profiles', 'share_purchase_activity')) {
                $table->boolean('share_purchase_activity')->default(false);
            }
            if (! Schema::hasColumn('profiles', 'theme')) {
                $table->string('theme', 10)->default('light');
            }
        });

        if (! Schema::hasColumn('community_comments', 'parent_comment_id')) {
            Schema::table('community_comments', function (Blueprint $table) {
                $table->foreignId('parent_comment_id')->nullable()->after('user_id')
                    ->constrained('community_comments')->cascadeOnDelete();
            });
        }

        if (! Schema::hasColumn('submissions', 'ai_error')) {
            Schema::table('submissions', function (Blueprint $table) {
                $table->text('ai_error')->nullable();
            });
        }

        if (! Schema::hasColumn('ai_analyses', 'provider')) {
            Schema::table('ai_analyses', function (Blueprint $table) {
                $table->string('provider')->nullable()->after('model');
            });
        }

        if (! Schema::hasTable('community_post_likes')) {
            Schema::create('community_post_likes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('community_post_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['community_post_id', 'user_id'], 'post_likes_unique');
            });
        }

        if (! Schema::hasTable('product_comments')) {
            Schema::create('product_comments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('parent_comment_id')->nullable()->constrained('product_comments')->cascadeOnDelete();
                $table->text('body');
                $table->timestamps();
                $table->index(['product_id', 'created_at'], 'product_comments_product_created_index');
            });
        }

        if (! Schema::hasTable('community_reports')) {
            Schema::create('community_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
                $table->morphs('reportable');
                $table->string('reason', 500);
                $table->string('status')->default('open');
                $table->timestamps();
            });
        }
        if (! Schema::hasIndex('community_reports', 'community_reports_target_unique')) {
            Schema::table('community_reports', function (Blueprint $table) {
                $table->unique(['reporter_id', 'reportable_type', 'reportable_id'], 'community_reports_target_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('community_reports');
        Schema::dropIfExists('product_comments');
        Schema::dropIfExists('community_post_likes');
        Schema::table('ai_analyses', function (Blueprint $table) {
            $table->dropColumn('provider');
        });
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropColumn('ai_error');
        });
        Schema::table('community_comments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_comment_id');
        });
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn(['share_purchase_activity', 'theme']);
            $table->string('locale', 5)->default('ar')->change();
        });
    }
};
