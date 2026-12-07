<?php

namespace Tests\Feature;

use App\Models\AiAnalysis;
use App\Models\Category;
use App\Models\CollectionPoint;
use App\Models\Order;
use App\Models\Product;
use App\Models\Reward;
use App\Models\SaleFinancialRecord;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_api_requires_an_active_verified_admin(): void
    {
        $this->getJson('/api/admin/dashboard')->assertUnauthorized();

        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user)->getJson('/api/admin/dashboard')->assertForbidden();

        $unverifiedAdmin = User::factory()->unverified()->create(['role' => 'admin']);
        $this->actingAs($unverifiedAdmin)->getJson('/api/admin/dashboard')->assertForbidden();

        $inactiveAdmin = User::factory()->create(['role' => 'admin', 'is_active' => false]);
        $this->actingAs($inactiveAdmin)->getJson('/api/admin/dashboard')->assertUnauthorized();
        $this->assertGuest();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->getJson('/api/admin/dashboard')->assertOk();
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-dashboard-governorates', false)
            ->assertSee(__('admin.orders_by_governorate'));
    }

    public function test_dashboard_counts_orders_by_governorate_and_recognizes_legacy_addresses(): void
    {
        Cache::forget('admin-dashboard-v3-en');
        $admin = User::factory()->create(['role' => 'admin']);
        foreach ([
            ['governorate' => 'amman', 'shipping_address' => 'Street 1'],
            ['governorate' => 'zarqa', 'shipping_address' => 'Street 2'],
            ['governorate' => 'irbid', 'shipping_address' => 'Street 3'],
            ['governorate' => 'balqa', 'shipping_address' => 'Street 4'],
            ['governorate' => null, 'shipping_address' => 'Amman, Jordan'],
            ['governorate' => null, 'shipping_address' => 'وسط البلد - إربد'],
            ['governorate' => null, 'shipping_address' => null],
        ] as $orderData) {
            Order::factory()->create($orderData);
        }

        $this->actingAs($admin)->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.orders_by_governorate.0.label', __('ui.governorate_amman'))
            ->assertJsonPath('data.orders_by_governorate.0.count', 2)
            ->assertJsonPath('data.orders_by_governorate.1.label', __('ui.governorate_zarqa'))
            ->assertJsonPath('data.orders_by_governorate.1.count', 1)
            ->assertJsonPath('data.orders_by_governorate.2.label', __('ui.governorate_irbid'))
            ->assertJsonPath('data.orders_by_governorate.2.count', 2)
            ->assertJsonPath('data.orders_by_governorate.3.label', __('ui.governorate_balqa'))
            ->assertJsonPath('data.orders_by_governorate.3.count', 1)
            ->assertJsonPath('data.orders_by_governorate.4.label', __('ui.governorate_unknown'))
            ->assertJsonPath('data.orders_by_governorate.4.count', 1);
    }

    public function test_admin_orders_page_exposes_review_controls_for_the_existing_asset_bundle(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.orders'))
            ->assertOk()
            ->assertSee('addReviewAction', false)
            ->assertSee("results.querySelectorAll('article')", false)
            ->assertSee('data-order-reviewed', false)
            ->assertSee('admin-order-reviewed', false);
    }

    public function test_admin_uses_the_existing_login_and_logout_flow(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($admin);
        $this->post('/logout')->assertRedirect();
        $this->assertGuest();
    }

    public function test_admin_can_search_create_update_and_delete_categories_through_the_api(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->postJson('/api/admin/categories', [
            'name_en' => 'Mobile devices',
            'name_ar' => 'أجهزة محمولة',
            'slug' => 'mobile-devices',
            'base_points' => 25,
        ])->assertCreated()
            ->assertJsonPath('data.slug', 'mobile-devices');

        $category = Category::where('slug', 'mobile-devices')->firstOrFail();

        $this->getJson('/api/admin/categories?q=mobile&per_page=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $category->id);

        $this->patchJson("/api/admin/categories/{$category->id}", [
            'name_en' => 'Mobile and tablet devices',
        ])->assertOk()
            ->assertJsonPath('data.name_en', 'Mobile and tablet devices');

        $this->deleteJson("/api/admin/categories/{$category->id}")
            ->assertOk();

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'category.created']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'category.updated']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'category.deleted']);

        $this->postJson('/api/admin/categories', ['slug' => 'invalid'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name_en', 'name_ar', 'base_points']);
    }

    public function test_admin_can_manage_listings_hubs_and_rewards_through_the_api(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $category = Category::factory()->create();
        $seller = User::factory()->create(['role' => 'user']);
        $this->postJson('/api/admin/listings', [
            'category_id' => $category->id,
            'seller_id' => $seller->id,
            'name_en' => 'Test listing',
            'name_ar' => 'إعلان تجريبي',
            'slug' => 'test-listing',
            'price' => 80,
            'grade' => 'B',
            'condition' => 'good',
            'stock' => 1,
            'status' => 'available',
        ])->assertCreated();

        $listing = Product::where('slug', 'test-listing')->firstOrFail();
        $this->patchJson("/api/admin/listings/{$listing->id}", ['price' => 75])
            ->assertOk()
            ->assertJsonPath('data.price', '75.00');
        $this->deleteJson("/api/admin/listings/{$listing->id}")->assertOk();

        $this->postJson('/api/admin/hubs', [
            'name' => 'Verified collection center',
            'city' => 'Amman',
            'address' => '10 Reuse Road',
            'latitude' => 31.95,
            'longitude' => 35.91,
            'is_verified' => true,
        ])->assertCreated();

        $hub = CollectionPoint::where('name', 'Verified collection center')->firstOrFail();
        $this->patchJson("/api/admin/hubs/{$hub->id}", ['city' => 'Irbid'])
            ->assertOk()
            ->assertJsonPath('data.city', 'Irbid');
        $this->deleteJson("/api/admin/hubs/{$hub->id}")->assertOk();

        $this->postJson('/api/admin/hubs', [
            'name' => 'Unverified location',
            'city' => 'Amman',
            'address' => 'Unconfirmed address',
            'latitude' => 31.95,
            'is_verified' => true,
        ])->assertUnprocessable();

        $this->postJson('/api/admin/rewards', [
            'name' => 'Repair kit',
            'points_cost' => 120,
            'stock' => 10,
        ])->assertCreated();

        $reward = Reward::where('name', 'Repair kit')->firstOrFail();
        $this->patchJson("/api/admin/rewards/{$reward->id}", ['points_cost' => 150])
            ->assertOk()
            ->assertJsonPath('data.points_cost', 150);
        $this->deleteJson("/api/admin/rewards/{$reward->id}")->assertOk();
    }

    public function test_inspection_api_returns_the_real_ai_analysis_without_loading_raw_payloads(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $category = Category::factory()->create();
        $submission = Submission::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Device inspection',
            'condition' => 'working',
            'status' => 'pending_admin',
        ]);
        AiAnalysis::create([
            'submission_id' => $submission->id,
            'detected_item' => 'Phone',
            'detected_condition' => 'working',
            'confidence' => 96.5,
            'recommendation' => 'review',
            'model' => 'huggingface-test-model',
            'raw_response' => ['private_provider_payload' => 'not required in the admin list'],
        ]);

        $this->actingAs($admin)
            ->getJson('/api/admin/inspections')
            ->assertOk()
            ->assertJsonPath('data.0.ai_analysis.detected_item', 'Phone')
            ->assertJsonPath('data.0.ai_analysis.model', 'huggingface-test-model');

        $this->getJson("/api/admin/inspections/{$submission->id}")
            ->assertOk()
            ->assertJsonPath('data.ai_analysis.detected_item', 'Phone');
    }

    public function test_wallet_corrections_create_audited_ledger_entries_without_edit_endpoints(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $user->profile()->update(['points_balance' => 50]);

        $this->actingAs($admin)
            ->postJson('/api/admin/wallet-adjustments', [
                'user_id' => $user->id,
                'points' => 15,
                'reason' => 'Verified manual correction',
            ])
            ->assertCreated()
            ->assertJsonPath('data.balance_before', 50)
            ->assertJsonPath('data.balance_after', 65);

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $user->id,
            'type' => 'adjustment',
            'points' => 15,
            'balance_after' => 65,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'wallet.adjustment.created']);

        $this->patchJson("/api/admin/users/{$user->id}", ['name' => 'Changed profile'])
            ->assertNotFound();
        $this->getJson('/api/admin/wallet-transactions/1')->assertNotFound();
        $this->assertSame($user->name, $user->fresh()->name);
    }

    public function test_sale_corrections_are_separate_and_dashboard_totals_include_them(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create(['role' => 'user']);
        $buyer = User::factory()->create(['role' => 'user']);
        $product = Product::factory()->for($seller, 'seller')->create();
        $order = Order::factory()
            ->for($buyer, 'user')
            ->for($product)
            ->create(['seller_id' => $seller->id]);
        $sale = SaleFinancialRecord::factory()->for($order)->create([
            'sale_amount' => 100,
            'commission_amount' => 20,
            'seller_net_amount' => 80,
        ]);

        $this->actingAs($admin)
            ->postJson("/api/admin/sales/{$sale->id}/adjustments", [
                'sale_delta' => -10,
                'commission_delta' => -2,
                'seller_net_delta' => -8,
                'reason' => 'Corrected settlement',
            ])
            ->assertCreated();

        $this->assertSame('100.00', $sale->fresh()->sale_amount);
        $this->assertSame('20.00', $sale->fresh()->commission_amount);
        $this->assertDatabaseHas('sale_financial_adjustments', [
            'sale_financial_record_id' => $sale->id,
            'sale_delta' => '-10.00',
            'commission_delta' => '-2.00',
            'seller_net_delta' => '-8.00',
        ]);

        $dashboard = $this->getJson('/api/admin/dashboard')->assertOk();
        $this->assertEquals(90, (float) $dashboard->json('data.financial.sales'));
        $this->assertEquals(18, (float) $dashboard->json('data.financial.commission'));
        $this->assertEquals(72, (float) $dashboard->json('data.financial.seller_net'));

        $this->postJson("/api/admin/sales/{$sale->id}/adjustments", [
            'sale_delta' => 5,
            'commission_delta' => 3,
            'seller_net_delta' => 1,
            'reason' => 'Unbalanced correction',
        ])->assertUnprocessable();
    }
}
