<?php

namespace Database\Seeders;

use App\Models\CommunityPost;
use App\Models\Product;
use App\Models\User;
use Faker\Factory as Faker;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CommunityShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $arabic = Faker::create('ar_JO');
        $english = Faker::create('en_US');
        $stories = [
            ['inspection', 'phone', 'كانت خدمة الذكاء الاصطناعي مفيدة؛ أعطتني تقييماً واضحاً لحالة جهازي قبل عرضه.', 'The AI service gave me a clear condition check before I listed my device.'],
            ['marketplace', 'laptop', 'بعت اللابتوب من خلال الموقع بسهولة، وكانت خطوات البيع واضحة من البداية.', 'I sold my laptop through the marketplace. The listing and sale steps were clear.'],
            ['inspection', 'tablet', 'ساعدني فحص الذكاء الاصطناعي على معرفة حالة التابلت وما يحتاجه قبل البيع.', 'The AI inspection helped me understand my tablet’s condition before selling it.'],
            ['marketplace', 'router', 'عرضت الراوتر على الموقع ووصلت لمشتري مناسب بدون تعقيد.', 'I listed my router on the site and found a buyer without any hassle.'],
            ['inspection', 'tv', 'التقييم كان سريعاً وشرح لي حالة الشاشة بطريقة مفهومة.', 'The assessment was quick and explained the screen condition in an easy way.'],
            ['marketplace', 'monitor', 'تجربة بيع الشاشة كانت مرتبة، وكل تفاصيل الجهاز ظهرت للمشتري.', 'Selling my monitor was straightforward, and buyers could see its details.'],
            ['inspection', 'camera', 'استخدمت خدمة الذكاء الاصطناعي لفحص الكاميرا قبل ما أقرر أبيعها.', 'I used the AI service to check my camera before deciding to sell it.'],
            ['marketplace', 'gaming', 'بعت جهاز الألعاب عبر الموقع وكانت متابعة الطلب سهلة.', 'I sold my gaming gear through the site and could follow the order easily.'],
            ['inspection', 'console', 'الفحص أعطاني فكرة جيدة عن حالة جهاز الألعاب قبل عرضه.', 'The inspection gave me a helpful overview before I listed my console.'],
            ['marketplace', 'headphones', 'عرضت السماعات وبعتها من خلال الموقع وكانت التجربة ممتازة.', 'I listed and sold my headphones on the site. It was a great experience.'],
        ];

        $storyPhotos = [
            'images/community/stories/ai-phone-inspection.jpg',
            'images/community/stories/laptop-sale.jpg',
            'images/community/stories/tablet-review.jpg',
            'images/community/stories/router-review.jpg',
            'images/community/stories/tv-review.jpg',
            'images/community/stories/monitor-review.jpg',
            'images/community/stories/camera-review.jpg',
            'images/community/stories/gaming-review.jpg',
            'images/community/stories/console-review.jpg',
            'images/community/stories/headphones-review.jpg',
        ];

        foreach ($stories as $index => [$service, $productSlug, $bodyAr, $bodyEn]) {
            $number = $index + 1;
            $english->seed(20261204 + $number);
            $arabic->seed(20261204 + $number);
            $portrait = sprintf('images/community/portraits/avatar-%02d.jpg', $number);
            $email = sprintf('community.member.%02d@example.test', $number);
            $user = User::updateOrCreate(['email' => $email], [
                'name' => $english->name(),
                'password' => Hash::make('CommunityDemo2026!'),
                'role' => 'user',
                'is_active' => true,
                'is_demo' => true,
                'email_verified_at' => now(),
            ]);

            $user->profile()->updateOrCreate([], [
                'display_name_ar' => $arabic->name(),
                'display_name_en' => $user->name,
                'profile_image' => $portrait,
                'city' => $arabic->city(),
                'bio' => $bodyEn,
            ]);

            $product = Product::where('slug', $productSlug)->first() ?? Product::where('slug', 'phone')->first();
            CommunityPost::updateOrCreate(
                ['user_id' => $user->id, 'service' => $service],
                [
                    'product_id' => $product?->id,
                    'body' => $bodyEn,
                    'body_ar' => $bodyAr,
                    'body_en' => $bodyEn,
                    'rating' => $number % 4 === 0 ? 4 : 5,
                    'image_path' => $storyPhotos[$index],
                ]
            );
        }
    }
}
