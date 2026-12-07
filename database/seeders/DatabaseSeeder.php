<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\CollectionPoint;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Reward;
use App\Models\PointTransaction;
use App\Models\Friendship;
use App\Models\Submission;
use App\Models\SubmissionImage;
use App\Models\Order;
use App\Models\CommunityPost;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin=User::updateOrCreate(['email'=>'admin@example.com'],['name'=>'RELOOP Administrator','password'=>bcrypt('AdminReLoop2026!'),'role'=>'admin','is_active'=>true,'is_demo'=>true,'email_verified_at'=>now()]);
        $admin->profile()->update(['points_balance'=>1000,'lifetime_points'=>1000,'level'=>'silver']);
        $categoryData=[
            ['phone','Phones',50],['laptop','Laptops',100],['tablet','Tablets',75],['router','Routers',40],
            ['tv','Televisions',120],['monitor','Monitors',80],['camera','Cameras',70],['gaming','Gaming Gear',90],
            ['console','Consoles',90],['headphones','Headphones',30],['cables','Cables',15],['accessories','Accessories',20],['battery','Batteries',25],
        ];
        $arabicCategories=[
            'phone'=>'الهواتف','laptop'=>'الحواسيب المحمولة','tablet'=>'الأجهزة اللوحية','router'=>'أجهزة التوجيه',
            'tv'=>'أجهزة التلفاز','monitor'=>'الشاشات','camera'=>'الكاميرات','gaming'=>'أجهزة الألعاب',
            'console'=>'منصات الألعاب','headphones'=>'سماعات الرأس','cables'=>'الكابلات','accessories'=>'الملحقات','battery'=>'البطاريات',
        ];
        foreach($categoryData as [$slug,$name,$points]) {
            Category::updateOrCreate(['slug'=>$slug],['name_ar'=>$arabicCategories[$slug],'name_en'=>$name,'base_points'=>$points,'is_active'=>true]);
        }
        $hubs=[
            ['Central ReLoop Hub','Amman','1 Circular Avenue','Mon-Sat 09:00-18:00','+962 6 000 0001'],
            ['North Loop Center','Irbid','24 Green Street','Sun-Thurs 10:00-17:00','+962 2 000 0002'],
            ['Jordan Valley Exchange','Zarqa','8 Reuse Road','Mon-Fri 09:30-16:30','+962 5 000 0003'],
            ['Eastside Tech Desk','Salt','15 Station Square','Tue-Sat 10:00-19:00','+962 5 000 0004'],
        ];
        foreach($hubs as [$name,$city,$address,$hours,$phone]){
            CollectionPoint::updateOrCreate(['name'=>$name],['city'=>$city,'address'=>$address,'working_hours'=>$hours,'phone'=>$phone,'is_active'=>true,'is_demo'=>true,'is_verified'=>false]);
        }
        $users=[['Maya Darwish','مايا درويش','buyer@example.com','BuyerReLoop2026!'],['Taylor Haddad','تايلور حداد','seller@example.com','SellerReLoop2026!'],['Riley Nasser','رايلي الناصر','member@example.com','MemberReLoop2026!']];
        foreach($users as [$name,$nameAr,$email,$password]){
            $user=User::updateOrCreate(['email'=>$email],['name'=>$name,'password'=>bcrypt($password),'role'=>'user','is_active'=>true,'is_demo'=>true,'email_verified_at'=>now()]);
            $user->profile()->update(['display_name_en'=>$name,'display_name_ar'=>$nameAr,'bio'=>'A member of the RELOOP community.','city'=>'Amman','points_balance'=>700,'lifetime_points'=>700,'level'=>'silver']);
        }
        Reward::whereIn('name',[
            'Eco Gift Card',
            'Refurbished Accessory Kit',
            'Repair Starter Pack',
            'Community Contribution Badge',
        ])->update(['is_active'=>false]);
        foreach([
            ['name'=>'5% Device Purchase Discount','name_ar'=>'خصم 5٪ على شراء جهاز','description'=>'Redeem 1,200 points for 5% off one device purchase in the marketplace.','description_ar'=>'استبدل 1,200 نقطة للحصول على خصم 5٪ على شراء جهاز واحد من السوق.','points_cost'=>1200,'benefit_type'=>'device_discount','discount_percent'=>5,'stock'=>null],
            ['name'=>'5% Phone Repair Discount','name_ar'=>'خصم 5٪ على صيانة الهاتف','description'=>'Redeem 900 points for 5% off a phone repair. Share the voucher code with RELOOP when requesting service.','description_ar'=>'استبدل 900 نقطة للحصول على خصم 5٪ على صيانة الهاتف. أرسل رمز القسيمة لفريق RELOOP عند طلب الخدمة.','points_cost'=>900,'benefit_type'=>'repair_discount','discount_percent'=>5,'stock'=>null],
            ['name'=>'10% Device Purchase Discount','name_ar'=>'خصم 10٪ على شراء جهاز','description'=>'Redeem 3,000 points for 10% off one device purchase in the marketplace.','description_ar'=>'استبدل 3,000 نقطة للحصول على خصم 10٪ على شراء جهاز واحد من السوق.','points_cost'=>3000,'benefit_type'=>'device_discount','discount_percent'=>10,'stock'=>null],
            ['name'=>'Bronze Membership','name_ar'=>'العضوية البرونزية','description'=>'Redeem 100 points to unlock Bronze membership.','description_ar'=>'استبدل 100 نقطة للحصول على العضوية البرونزية.','points_cost'=>100,'benefit_type'=>'membership_bronze','discount_percent'=>null,'stock'=>null],
            ['name'=>'Silver Membership','name_ar'=>'العضوية الفضية','description'=>'Redeem 200 points to upgrade to Silver membership.','description_ar'=>'استبدل 200 نقطة للترقية إلى العضوية الفضية.','points_cost'=>200,'benefit_type'=>'membership_silver','discount_percent'=>null,'stock'=>null],
            ['name'=>'Gold Membership','name_ar'=>'العضوية الذهبية','description'=>'Redeem 300 points to upgrade to Gold membership.','description_ar'=>'استبدل 300 نقطة للترقية إلى العضوية الذهبية.','points_cost'=>300,'benefit_type'=>'membership_gold','discount_percent'=>null,'stock'=>null],
        ] as $reward) Reward::updateOrCreate(['name'=>$reward['name']],[
            'name_ar'=>$reward['name_ar'],
            'description'=>$reward['description'],
            'description_ar'=>$reward['description_ar'],
            'points_cost'=>$reward['points_cost'],
            'benefit_type'=>$reward['benefit_type'],
            'discount_percent'=>$reward['discount_percent'],
            'stock'=>$reward['stock'],
            'is_active'=>true,
        ]);

        $seller=User::where('email','seller@example.com')->first();
        $items=[
            ['phone','Renewed Smartphone','A carefully tested smartphone with excellent battery health.','excellent',289],
            ['laptop','Refurbished Laptop','Compact laptop for study and work.','good',520],
            ['tablet','Second-Life Tablet','Light tablet in a protective case.','excellent',210],
            ['router','Managed Wi-Fi Router','Tested router with clean configuration.','good',65],
            ['tv','Small Smart TV','Full HD smart television with remote.','good',340],
            ['monitor','Office Monitor','24-inch refurbished monitor.','excellent',145],
            ['camera','Mirrorless Camera','Camera body cleaned and function-tested.','good',480],
            ['gaming','Gaming Controller','Responsive controller with original cable.','fair',55],
            ['console','Compact Game Console','Console tested with one wireless controller.','good',310],
            ['headphones','Wireless Headphones','Noise-isolating wireless headphones.','excellent',95],
            ['cables','USB-C Cable Set','Two tested and reusable charging cables.','new',18],
            ['accessories','Tech Accessory Kit','Charger, stand and travel pouch bundle.','good',42],
            ['battery','Portable Power Bank','Portable battery tested at full capacity.','excellent',38],
        ];
        $arabicDeviceNames=[
            'Renewed Smartphone'=>'هاتف ذكي مُجدّد','Refurbished Laptop'=>'حاسوب محمول مُجدّد','Second-Life Tablet'=>'جهاز لوحي مُعاد الاستخدام',
            'Managed Wi-Fi Router'=>'جهاز توجيه واي فاي','Small Smart TV'=>'تلفاز ذكي صغير','Office Monitor'=>'شاشة مكتبية',
            'Mirrorless Camera'=>'كاميرا بلا مرآة','Gaming Controller'=>'وحدة تحكم للألعاب','Compact Game Console'=>'منصة ألعاب صغيرة',
            'Wireless Headphones'=>'سماعات لاسلكية','USB-C Cable Set'=>'مجموعة كابلات USB-C','Tech Accessory Kit'=>'مجموعة ملحقات تقنية',
            'Portable Power Bank'=>'بطارية متنقلة',            'Phone 12 Mini'=>'هاتف آيفون 12 ميني','iPhone 12 Mini'=>'آيفون 12 ميني','Unlocked Daily Phone'=>'هاتف يومي مفتوح الشبكة',
            'Slim Travel Laptop'=>'حاسوب محمول خفيف للسفر','Performance Work Laptop'=>'حاسوب محمول عالي الأداء للعمل',
            'Portable Creative Tablet'=>'جهاز لوحي للإبداع','Home Mesh Router'=>'جهاز شبكة منزلي','Living Room Smart TV'=>'تلفاز ذكي لغرفة المعيشة',
            'Gaming Monitor'=>'شاشة ألعاب','Digital Travel Camera'=>'كاميرا رقمية للسفر','Family Game Console'=>'منصة ألعاب عائلية',
            'Studio Headphones'=>'سماعات استوديو','Compact Travel Battery'=>'بطارية متنقلة صغيرة','Minimal Tech Desk Kit'=>'مجموعة مكتب تقنية',
            'Pro Gaming Controller'=>'وحدة تحكم احترافية للألعاب','iPhone 15 Pro'=>'آيفون 15 برو','iPhone 14 Pro'=>'آيفون 14 برو',
            'iPhone 13'=>'آيفون 13','iPhone Pro Max'=>'آيفون برو ماكس','MacBook Pro 14'=>'ماك بوك برو 14',
            'MacBook Air'=>'ماك بوك إير','Dell XPS 13'=>'ديل إكس بي إس 13','HP Pavilion 15'=>'إتش بي بافيليون 15',
            'ASUS ROG Gaming Laptop'=>'حاسوب ألعاب أسوس روج','Lenovo ThinkPad X1'=>'لينوفو ثينك باد إكس 1',
            'Microsoft Surface Laptop'=>'حاسوب مايكروسوفت سيرفس',
        ];
        foreach($items as [$slug,$name,$description,$condition,$price]){
            $category=Category::where('slug',$slug)->firstOrFail();
            $baseSlug=$slug;
            $product=Product::updateOrCreate(['slug'=>$baseSlug],[
                'category_id'=>$category->id,'seller_id'=>$seller->id,'name_ar'=>$arabicDeviceNames[$name] ?? $name,'name_en'=>$name,
                'description'=>$description,'description_ar'=>'إعلان تجريبي لجهاز '.($arabicDeviceNames[$name] ?? $name).' بحالة '.__('ui.condition_'.$condition, [], 'ar').'.','price'=>$price,'grade'=>'B','condition'=>$condition,'stock'=>1,'status'=>'available',
            ]);
            ProductImage::updateOrCreate(['product_id'=>$product->id,'sort_order'=>0],[
                'path'=>'images/devices/'.$slug.'.jpg','is_primary'=>true,
            ]);
        }

        $extraItems=[
            ['phone','Phone 12 Mini','Compact renewed phone with a tested display.','excellent',220,'phone2'],
            ['phone','Unlocked Daily Phone','Reliable daily-use smartphone in clean condition.','good',175,'phone3'],
            ['laptop','Slim Travel Laptop','Lightweight renewed laptop for travel and remote work.','excellent',680,'laptop2'],
            ['laptop','Performance Work Laptop','Refurbished business laptop with SSD storage.','good',590,'laptop3'],
            ['tablet','Portable Creative Tablet','Tablet suitable for notes and design apps.','excellent',260,'tablet2'],
            ['router','Home Mesh Router','Tested router for stable home coverage.','good',110,'router2'],
            ['tv','Living Room Smart TV','Large-format TV cleaned and tested.','good',460,'tv2'],
            ['monitor','Gaming Monitor','Fast response monitor with adjustable stand.','excellent',195,'monitor2'],
            ['camera','Digital Travel Camera','Camera kit tested for everyday photography.','good',390,'camera2'],
            ['console','Family Game Console','Console bundle with tested controller.','excellent',355,'console2'],
            ['headphones','Studio Headphones','Over-ear headphones for music and calls.','good',125,'headphones2'],
            ['battery','Compact Travel Battery','USB-C power bank for phones and tablets.','excellent',48,'battery2'],
            ['accessories','Minimal Tech Desk Kit','Stand, hub and cable accessories in one kit.','good',72,'accessories2'],
            ['gaming','Pro Gaming Controller','Low-latency controller in good working condition.','excellent',78,'gaming2'],
        ];
        foreach($extraItems as $index=>[$slug,$name,$description,$condition,$price,$photo]){
            $category=Category::where('slug',$slug)->firstOrFail();
            $listingSlug='extra-'.$index.'-'.$slug;
            $product=Product::updateOrCreate(['slug'=>$listingSlug],[
                'category_id'=>$category->id,'seller_id'=>$seller->id,'name_ar'=>$arabicDeviceNames[$name] ?? $name,'name_en'=>$name,
                'description'=>$description,'description_ar'=>'إعلان تجريبي لجهاز '.($arabicDeviceNames[$name] ?? $name).' بحالة '.__('ui.condition_'.$condition, [], 'ar').'.','price'=>$price,'grade'=>'B','condition'=>$condition,'stock'=>1,'status'=>'available',
            ]);
            $photoName='images/devices/'.$photo.'.jpg';
            if(!file_exists(public_path($photoName))) $photoName='images/devices/'.$slug.'.jpg';
            ProductImage::updateOrCreate(['product_id'=>$product->id,'sort_order'=>0],[
                'path'=>$photoName,'is_primary'=>true,
            ]);
        }

        $proItems=[
            ['phone','iPhone 15 Pro','128 GB · Titanium · Excellent battery and display','excellent',920,'iphone15'],
            ['phone','iPhone 14 Pro','256 GB · Deep Purple · Professionally tested','excellent',760,'iphone14'],
            ['phone','iPhone 13','128 GB · Midnight · Clean and unlocked','good',520,'iphone13'],
            ['phone','iPhone 12 Mini','64 GB · Compact renewed device','good',390,'iphone12'],
            ['phone','iPhone Pro Max','512 GB · Premium renewed flagship','excellent',980,'iphonepro'],
            ['laptop','MacBook Pro 14','M2 Pro · 16 GB · 512 GB SSD','excellent',1450,'macbookpro'],
            ['laptop','MacBook Air','M1 · 8 GB · 256 GB SSD','excellent',690,'macbookair'],
            ['laptop','Dell XPS 13','Core i7 · 16 GB · 512 GB SSD','excellent',850,'dell'],
            ['laptop','HP Pavilion 15','Core i5 · 16 GB · 512 GB SSD','good',540,'hp'],
            ['laptop','ASUS ROG Gaming Laptop','Ryzen 7 · RTX graphics · 1 TB SSD','excellent',1180,'gaminglaptop'],
            ['laptop','Lenovo ThinkPad X1','Core i7 · 16 GB · 1 TB SSD','excellent',980,'thinkpad'],
            ['laptop','Microsoft Surface Laptop','Touchscreen · 16 GB · 512 GB SSD','good',760,'surface'],
        ];
        foreach($proItems as $index=>[$slug,$name,$description,$condition,$price,$photo]){
            $category=Category::where('slug',$slug)->firstOrFail();
            $listingSlug='premium-'.$index.'-'.$slug;
            $product=Product::updateOrCreate(['slug'=>$listingSlug],[
                'category_id'=>$category->id,'seller_id'=>$seller->id,'name_ar'=>$arabicDeviceNames[$name] ?? $name,'name_en'=>$name,
                'description'=>$description,'description_ar'=>'إعلان تجريبي لجهاز '.($arabicDeviceNames[$name] ?? $name).' بحالة '.__('ui.condition_'.$condition, [], 'ar').'.','price'=>$price,'grade'=>'A','condition'=>$condition,'stock'=>1,'status'=>'available',
            ]);
            $photoName='images/devices/'.$photo.'.jpg';
            if(!file_exists(public_path($photoName))) $photoName='images/devices/'.$slug.'.jpg';
            ProductImage::updateOrCreate(['product_id'=>$product->id,'sort_order'=>0],[
                'path'=>$photoName,'is_primary'=>true,
            ]);
        }

        $buyer=User::where('email','buyer@example.com')->first();
        $member=User::where('email','member@example.com')->first();
        if ($buyer && $seller && $member) {
            Friendship::updateOrCreate(
                ['requester_id'=>$member->id,'recipient_id'=>$seller->id],
                ['status'=>'accepted']
            );
            Friendship::updateOrCreate(
                ['requester_id'=>$buyer->id,'recipient_id'=>$member->id],
                ['status'=>'pending']
            );

            $phoneCategory=Category::where('slug','phone')->first();
            $submission=Submission::updateOrCreate([
                'user_id'=>$buyer->id,'title'=>'Smartphone condition inspection',
            ],[
                'category_id'=>$phoneCategory->id,'collection_point_id'=>CollectionPoint::first()->id,
                'device_type'=>'Smartphone','brand'=>'RELOOP','model'=>'Phone S2',
                'description'=>'Device condition and repair notes.',
                'condition'=>'working','status'=>'pending_admin','specifications'=>'8 GB RAM; 128 GB storage',
                'estimated_value'=>220,'inspection_time'=>now(),
            ]);
            SubmissionImage::updateOrCreate(['submission_id'=>$submission->id,'sort_order'=>0],[
                'path'=>'images/devices/phone.jpg','mime_type'=>'image/jpeg','file_size'=>filesize(public_path('images/devices/phone.jpg')),'file_hash'=>hash_file('sha256',public_path('images/devices/phone.jpg')),'is_primary'=>true,
            ]);

            $sampleProduct=Product::where('slug','phone')->first();
            if($sampleProduct){
                $order=Order::updateOrCreate(['order_number'=>'RLP-2026-0001'],[
                    'user_id'=>$buyer->id,'seller_id'=>$seller->id,'product_id'=>$sampleProduct->id,
                    'quantity'=>1,'unit_price'=>$sampleProduct->price,'discount_percent'=>0,'points_used'=>0,
                    'total'=>$sampleProduct->price,'status'=>'completed','shipping_address'=>'Amman',
                ]);
                \App\Models\SaleFinancialRecord::firstOrCreate(['order_id'=>$order->id],[
                    'seller_id'=>$seller->id,'sale_amount'=>$sampleProduct->price,
                    'commission_amount'=>round($sampleProduct->price*0.20,2),
                    'seller_net_amount'=>round($sampleProduct->price*0.80,2),
                    'commission_rate'=>20,'completed_at'=>now(),
                ]);
            }

            foreach([
                ['earned',150,150,'Approved inspection points'],
                ['bonus',100,250,'Community contribution points'],
                ['redeemed',-50,200,'Eco Starter reward redemption'],
            ] as [$type,$points,$balance,$description]){
                $exists=PointTransaction::where('user_id',$buyer->id)->where('description',$description)->exists();
                if(!$exists){
                    PointTransaction::create(['user_id'=>$buyer->id,'type'=>$type,'points'=>$points,'balance_after'=>$balance,'description'=>$description]);
                }
            }
            $buyerProfile=$buyer->profile()->first();
            $buyerProfile->update(['points_balance'=>200,'lifetime_points'=>250,'level'=>'silver']);

            if (app()->environment(['local', 'testing'])) {
                CommunityPost::updateOrCreate(
                    ['user_id'=>$member->id,'body'=>'I shared my experience with this reusable laptop.'],
                    ['product_id'=>Product::where('slug','laptop')->first()?->id]
                );
                $this->call(DevelopmentCommunityCommentSeeder::class);
            }
        }

        $this->call(CommunityShowcaseSeeder::class);
    }
}
