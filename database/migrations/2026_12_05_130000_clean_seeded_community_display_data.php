<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            DB::table('users')->where('email', 'admin@example.com')->update(['name' => 'RELOOP Administrator']);
            $members = [
                'buyer@example.com' => ['Maya Darwish', 'مايا درويش'],
                'seller@example.com' => ['Taylor Haddad', 'تايلور حداد'],
                'member@example.com' => ['Riley Nasser', 'رايلي الناصر'],
            ];
            foreach ($members as $email => [$english, $arabic]) {
                $userId = DB::table('users')->where('email', $email)->value('id');
                if (!$userId) continue;
                DB::table('users')->where('id', $userId)->update(['name' => $english]);
                if (Schema::hasTable('profiles')) {
                    DB::table('profiles')->where('user_id', $userId)->update([
                        'display_name_en' => $english,
                        'display_name_ar' => $arabic,
                        'bio' => 'A member of the RELOOP community.',
                    ]);
                }
            }
        }

        if (Schema::hasTable('products') && Schema::hasColumn('products', 'slug')) {
            foreach (DB::table('products')->where('slug', 'like', 'demo-%')->get(['id', 'slug']) as $product) {
                $slug = substr($product->slug, 5);
                $candidate = $slug;
                if (DB::table('products')->where('slug', $candidate)->where('id', '<>', $product->id)->exists()) {
                    $candidate .= '-reloop-' . $product->id;
                }
                DB::table('products')->where('id', $product->id)->update(['slug' => $candidate]);
            }
            foreach (DB::table('products')->get(['id', 'description', 'description_ar']) as $product) {
                $description = str_ireplace(['Development sample', 'development example'], '', (string) $product->description);
                $descriptionAr = str_replace('إعلان تجريبي', 'إعلان', (string) $product->description_ar);
                if ($description !== $product->description || $descriptionAr !== $product->description_ar) {
                    DB::table('products')->where('id', $product->id)->update(['description' => trim($description), 'description_ar' => trim($descriptionAr)]);
                }
            }
        }

        if (Schema::hasTable('community_posts')) {
            DB::table('community_posts')->where('body', 'like', 'Development sample:%')->update([
                'body' => 'I shared my experience with this reusable laptop.',
                'body_en' => 'I shared my experience with this reusable laptop.',
                'body_ar' => 'شاركت تجربتي مع هذا الحاسوب المحمول القابل لإعادة الاستخدام.',
            ]);
        }
        if (Schema::hasTable('community_comments')) {
            DB::table('community_comments')->where('body', 'like', 'Development sample:%')->update(['body' => DB::raw("substr(body, 21)")]);
            DB::table('community_comments')->where('body', 'Fictional development comment.')->update(['body' => 'The laptop has been reliable for work and study.']);
        }
        if (Schema::hasTable('submissions')) {
            DB::table('submissions')->where('title', 'Fictional demo smartphone inspection')->update(['title' => 'Smartphone condition inspection']);
            DB::table('submissions')->where('description', 'like', 'Development seed data only%')->update(['description' => 'Device condition and repair notes.']);
            DB::table('submissions')->where('brand', 'Demo Brand')->update(['brand' => 'Device']);
        }
        if (Schema::hasTable('point_transactions')) {
            DB::table('point_transactions')->where('description', 'like', 'Development sample:%')->update(['description' => DB::raw("substr(description, 21)")]);
        }
        if (Schema::hasTable('orders')) {
            DB::table('orders')->where('order_number', 'DEMO-RELOOP-001')->update(['order_number' => 'RLP-2026-0001']);
            DB::table('orders')->where('shipping_address', 'Demo address, Amman')->update(['shipping_address' => 'Amman']);
        }
    }

    public function down(): void
    {
        // Display data cleanup is intentionally irreversible.
    }
};
