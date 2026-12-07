<?php
namespace Tests\Feature;

use App\Models\Category;
use App\Models\CommunityComment;
use App\Models\CommunityPost;
use App\Models\CollectionPoint;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Reward;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeedAndGuestAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_are_browsable_by_guests(): void
    {
        foreach(['/','/inspect','/marketplace','/community','/rewards','/locations','/about'] as $url){
            $this->get($url)->assertSuccessful();
        }
    }

    public function test_home_impact_copy_is_localized(): void
    {
        $this->withSession(['locale'=>'ar'])->get('/')
            ->assertSuccessful()
            ->assertSee('خطوات بسيطة، وأثر أخف.')
            ->assertDontSee('Small handoffs');

        $this->withSession(['locale'=>'en'])->get('/')
            ->assertSuccessful()
            ->assertSee('Small handoffs. A lighter footprint.');
    }

    public function test_marketplace_contact_button_opens_a_gmail_composer(): void
    {
        $this->get(route('marketplace'))
            ->assertSuccessful()
            ->assertSee('marketplace-sell-email inline-flex', false)
            ->assertSee(
                'https://mail.google.com/mail/?view=cm&amp;fs=1&amp;to=support%40reloop.jo&amp;su=Device%20sale%20inquiry',
                false
            );
    }

    public function test_account_actions_redirect_guests_to_login(): void
    {
        $this->post('/user/inspections')->assertRedirect('/login');
        $this->get('/user/products/create')->assertNotFound();
        $this->post('/user/products')->assertNotFound();
        $this->post('/user/friends',['recipient_id'=>999])->assertRedirect('/login');
    }

    public function test_seeder_creates_connected_realistic_data_and_is_repeatable(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertGreaterThanOrEqual(13,Category::count());
        $this->assertGreaterThanOrEqual(4,CollectionPoint::count());
        $this->assertGreaterThanOrEqual(6,Reward::active()->count());
        $this->assertGreaterThanOrEqual(13,Product::count());

        $this->assertDatabaseHas('users',['email'=>'admin@example.com','role'=>'admin']);
        $this->assertDatabaseHas('users',['email'=>'buyer@example.com','role'=>'user']);
        $this->assertDatabaseHas('users',['email'=>'seller@example.com','role'=>'user']);
        $this->assertDatabaseHas('users',['email'=>'member@example.com','name'=>'Riley Example','is_demo'=>true]);
        $this->assertDatabaseMissing('community_posts',['body'=>'Just gave an old laptop a second life through RELOOP. The inspection and community process felt clear from start to finish.']);
        $this->assertDatabaseHas('community_posts',['body'=>'Development sample: this fictional account shares a reusable laptop example.']);
        $this->assertSame(3, CommunityComment::whereHas('user', fn ($query) => $query->where('is_demo', true))->count());
        $this->get(route('home'))->assertSee(__('ui.development_demo'))->assertDontSee('Demo Member');

        $this->assertTrue(Product::whereNotNull('seller_id')->whereNotNull('category_id')->count()>0);

        $paths=ProductImage::where('path','like','images/devices/%.jpg')->pluck('path');
        $this->assertGreaterThanOrEqual(27,$paths->count());
        $this->assertCount($paths->count(),$paths->unique());
        foreach($paths as $path){
            $this->assertFileExists(public_path($path));
        }

        $before=[
            Category::count(),CollectionPoint::count(),Reward::count(),Product::count(),ProductImage::count(),\App\Models\User::count(),
        ];
        $this->seed(DatabaseSeeder::class);
        $after=[
            Category::count(),CollectionPoint::count(),Reward::count(),Product::count(),ProductImage::count(),\App\Models\User::count(),
        ];
        $this->assertSame($before,$after);
    }

    public function test_product_factory_assigns_distinct_existing_local_device_photos(): void
    {
        Product::factory()->count(3)->create();

        $paths=\App\Models\ProductImage::pluck('path');
        $this->assertCount(3,$paths->unique());
        foreach($paths as $path){
            $this->assertFileExists(public_path($path));
        }
    }

    public function test_seeded_catalog_has_arabic_names_and_descriptions(): void
    {
        $this->seed(DatabaseSeeder::class);
        app()->setLocale('ar');

        $product = Product::where('slug', 'phone')->firstOrFail();
        $reward = Reward::where('name', '5% Device Purchase Discount')->firstOrFail();
        $repairReward = Reward::where('name', '5% Phone Repair Discount')->firstOrFail();
        $highValueReward = Reward::where('name', '10% Device Purchase Discount')->firstOrFail();
        $bronzeReward = Reward::where('name', 'Bronze Membership')->firstOrFail();
        $silverReward = Reward::where('name', 'Silver Membership')->firstOrFail();
        $goldReward = Reward::where('name', 'Gold Membership')->firstOrFail();

        $this->assertSame('هاتف ذكي مُجدّد', $product->localized_name);
        $this->assertStringContainsString('إعلان تجريبي', $product->localized_description);
        $this->assertSame('خصم 5٪ على شراء جهاز', $reward->localized_name);
        $this->assertSame(1200, $reward->points_cost);
        $this->assertSame('خصم 5٪ على صيانة الهاتف', $repairReward->localized_name);
        $this->assertSame(900, $repairReward->points_cost);
        $this->assertSame('خصم 10٪ على شراء جهاز', $highValueReward->localized_name);
        $this->assertSame(3000, $highValueReward->points_cost);
        $this->assertSame('العضوية البرونزية', $bronzeReward->localized_name);
        $this->assertSame(100, $bronzeReward->points_cost);
        $this->assertSame('العضوية الفضية', $silverReward->localized_name);
        $this->assertSame(200, $silverReward->points_cost);
        $this->assertSame('العضوية الذهبية', $goldReward->localized_name);
        $this->assertSame(300, $goldReward->points_cost);
    }

    public function test_home_discussion_link_opens_the_post_and_comment_authors(): void
    {
        $author=\App\Models\User::factory()->create(['name'=>'Fictional Author']);
        $commenters = collect([
            \App\Models\User::factory()->create(['name'=>'Fictional Commenter One']),
            \App\Models\User::factory()->create(['name'=>'Fictional Commenter Two']),
            \App\Models\User::factory()->create(['name'=>'Fictional Commenter Three']),
        ]);
        $posts = collect();

        foreach ($commenters as $index => $commenter) {
            $post = CommunityPost::factory()->for($author)->create(['body'=>'Public reuse discussion '.$index]);
            $posts->push($post);
            CommunityComment::factory()->for($post, 'post')->for($commenter)->create([
                'body'=>'Public discussion comment '.$index,
            ]);
        }

        $home = $this->get(route('home'))->assertOk();
        $this->assertSame(3, substr_count($home->getContent(), 'data-comment-card'));

        foreach ($posts as $post) {
            $home->assertSee(route('community', ['post' => $post->id]).'#comments-'.$post->id, false);
        }

        $selectedPost = $posts[1];
        $this->get(route('community', ['post' => $selectedPost->id]))
            ->assertSee('Public discussion comment 1')
            ->assertSee('Fictional Commenter Two')
            ->assertSee(route('community.member', $commenters[1]), false);
    }

    public function test_locations_only_map_verified_saved_coordinates(): void
    {
        CollectionPoint::factory()->create([
            'name' => 'Verified test hub',
            'city' => 'Amman',
            'address' => 'Verified test address',
            'latitude' => '31.9552345',
            'longitude' => '35.9456789',
            'is_verified' => true,
        ]);
        CollectionPoint::factory()->create(['name' => 'Unverified test hub']);
        CollectionPoint::factory()->create([
            'name' => 'Development coordinate sample',
            'address' => 'Sample address',
            'city' => 'Amman',
            'latitude' => '33.3333',
            'longitude' => '35.5555',
            'is_verified' => true,
            'is_demo' => true,
        ]);

        $this->get(route('locations'))
            ->assertOk()
            ->assertSee('Verified test hub')
            ->assertDontSee('Unverified test hub')
            ->assertSee('Development coordinate sample')
            ->assertSee('data-hub-map', false)
            ->assertSee('31.9552345, 35.9456789')
            ->assertSee('destination=31.9552345%2C35.9456789', false);
        $this->get(route('locations'))
            ->assertDontSee('33.3333, 35.5555')
            ->assertDontSee('destination=33.3333%2C35.5555', false)
            ->assertSee('query=Sample%20address%2C%20Amman%2C%20Jordan', false);
    }

    public function test_location_button_and_address_search_are_available_without_verified_coordinates(): void
    {
        CollectionPoint::factory()->create([
            'name' => 'Address fallback sample',
            'address' => 'Fallback Street',
            'city' => 'Amman',
            'is_demo' => true,
        ]);

        $this->get(route('locations'))
            ->assertOk()
            ->assertSee('data-hub-map', false)
            ->assertSee('data-use-my-location', false)
            ->assertDontSee('data-use-my-location disabled', false)
            ->assertSee(__('ui.no_verified_hub_coordinates'))
            ->assertSee('data-hub-search', false)
            ->assertSee('Fallback Street');
    }

    public function test_marketplace_uses_lazy_images_and_server_pagination(): void
    {
        \App\Models\Product::factory()->count(13)->create();

        $this->get(route('marketplace'))
            ->assertOk()
            ->assertSee('loading="lazy"', false)
            ->assertSee('marketplace-image-skeleton', false)
            ->assertSee('page=2', false);
    }

    public function test_production_hides_demo_home_activity_and_unverified_hubs(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->app->detectEnvironment(fn () => 'production');

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Fictional development comment.')
            ->assertDontSee('Development sample: this fictional account shares a reusable laptop example.');
        $this->get(route('locations'))
            ->assertOk()
            ->assertDontSee('Central ReLoop Hub');
    }
}
