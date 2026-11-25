<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'is_demo')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_demo')->default(false)->after('is_active');
            });
        }

        DB::table('users')
            ->whereIn('email', ['admin@example.com', 'buyer@example.com', 'seller@example.com', 'member@example.com'])
            ->update(['is_demo' => true]);

        $memberId = DB::table('users')->where('email', 'member@example.com')->value('id');
        $post = DB::table('community_posts')->where('user_id', $memberId)
            ->where('body', 'Just gave an old laptop a second life through RELOOP. The inspection and community process felt clear from start to finish.');
        $post->update(['body' => 'Development sample: this fictional account shares a reusable laptop example.']);
        $postId = DB::table('community_posts')->where('user_id', $memberId)
            ->where('body', 'Development sample: this fictional account shares a reusable laptop example.')
            ->value('id');
        $sellerId = DB::table('users')->where('email', 'seller@example.com')->value('id');
        DB::table('community_comments')->where('community_post_id', $postId)
            ->where('user_id', $sellerId)->where('body', 'Great to see it stay in circulation!')
            ->update(['body' => 'Fictional development comment.']);

        DB::table('submissions')
            ->whereIn('user_id', DB::table('users')->select('id')->where('email', 'buyer@example.com'))
            ->where('title', 'Demo Smartphone Inspection')
            ->update(['title' => 'Fictional demo smartphone inspection']);

        $buyerId = DB::table('users')->where('email', 'buyer@example.com')->value('id');
        foreach ([
            'Approved demo inspection points' => 'Development sample: approved inspection points',
            'Community contribution bonus' => 'Development sample: community contribution points',
            'Redeemed Eco Starter reward' => 'Development sample: redeemed Eco Starter reward',
        ] as $oldDescription => $newDescription) {
            DB::table('point_transactions')
                ->where('user_id', $buyerId)
                ->where('description', $oldDescription)
                ->update(['description' => $newDescription]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'is_demo')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_demo');
            });
        }
    }
};
