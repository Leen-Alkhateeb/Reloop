<?php
namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Reward;
use App\Models\PointTransaction;
use App\Models\SaleFinancialRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReLoopFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render(): void
    {
        foreach (['/', '/inspect', '/marketplace', '/rewards', '/locations', '/about', '/login', '/register'] as $url) {
            $this->get($url)->assertStatus(200);
        }
    }

    public function test_admin_route_is_protected(): void
    {
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_technician_dashboard_uses_the_shared_responsive_hero(): void
    {
        $technician=User::factory()->create(['role'=>'technician','is_active'=>true]);
        $this->actingAs($technician)->get(route('technician.dashboard'))
            ->assertOk()
            ->assertSee('technician-page-hero', false)
            ->assertSee(__('ui.technician_dashboard_intro'))
            ->assertSee(route('instant-repair'), false);
    }

    public function test_friend_request_accept_creates_conversation_and_notification(): void
    {
        $a=User::factory()->create(['role'=>'user','is_active'=>true]);
        $b=User::factory()->create(['role'=>'user','is_active'=>true]);
        $b->profile()->update(['locale'=>'ar']);
        $this->actingAs($a)->post('/user/friends',['recipient_id'=>$b->id])->assertSessionHas('status');
        $friendship=\App\Models\Friendship::first();
        $this->assertStringContainsString('أرسل إليك',$b->notifications()->first()->data['body']);
        $this->actingAs($b)->patch('/user/friends/'.$friendship->id,['action'=>'accept'])->assertSessionHas('status');
        $this->assertDatabaseHas('conversations',['user_one_id'=>min($a->id,$b->id),'user_two_id'=>max($a->id,$b->id)]);
        $conversation=\App\Models\Conversation::firstOrFail();
        $this->actingAs($a)->post(route('user.messages.store',$conversation),['body'=>'Hello friend'])->assertRedirect();
        $this->assertDatabaseHas('messages',['conversation_id'=>$conversation->id,'sender_id'=>$a->id,'body'=>'Hello friend']);
    }

    public function test_completion_records_20_percent_commission_once(): void
    {
        $buyer=User::factory()->create(['role'=>'user','is_active'=>true]);
        $seller=User::factory()->create(['role'=>'user','is_active'=>true]);
        $admin=User::factory()->create(['role'=>'admin','is_active'=>true]);
        $product=Product::factory()->for($seller,'seller')->create(['name_en'=>'Phone','name_ar'=>'هاتف','price'=>100]);
        $order=Order::factory()->for($buyer,'user')->for($product)->create(['unit_price'=>100,'total'=>100,'status'=>'pending']);
        $this->actingAs($admin)->patchJson(route('api.admin.orders.approve',$order))->assertOk();
        $this->actingAs($seller)->patch('/user/orders/'.$order->id.'/status',['status'=>'paid'])->assertSessionHas('status');
        $this->actingAs($seller)->patch('/user/orders/'.$order->id.'/status',['status'=>'completed'])->assertSessionHas('status');
        $record=SaleFinancialRecord::firstOrFail();
        $this->assertEquals(100,$record->sale_amount);
        $this->assertEquals(20,$record->commission_amount);
        $this->assertEquals(80,$record->seller_net_amount);
        $this->assertDatabaseCount('sale_financial_records',1);
    }

    public function test_reward_redemption_deducts_points_once_for_repeated_request(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $user->profile()->update(['points_balance' => 500]);
        $reward = Reward::factory()->create(['points_cost' => 200, 'stock' => 1, 'is_active' => true]);
        $requestKey = (string) \Illuminate\Support\Str::uuid();

        $this->actingAs($user)->post(route('user.rewards.redeem', $reward), ['request_key' => $requestKey])
            ->assertRedirect()->assertSessionHas('status');
        $this->post(route('user.rewards.redeem', $reward), ['request_key' => $requestKey])
            ->assertRedirect()->assertSessionHas('status');

        $this->assertSame(300, (int) $user->profile()->firstOrFail()->points_balance);
        $this->assertSame(0, (int) $reward->fresh()->stock);
        $this->assertSame(1, PointTransaction::where('user_id', $user->id)->where('type', 'redeemed')->count());
    }

    public function test_reward_redemption_rejects_insufficient_balance_and_invalid_request_key(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $user->profile()->update(['points_balance' => 10]);
        $reward = Reward::factory()->create(['points_cost' => 20, 'stock' => 3, 'is_active' => true]);

        $this->actingAs($user)->from(route('user.wallet'))
            ->post(route('user.rewards.redeem', $reward), ['request_key' => (string) \Illuminate\Support\Str::uuid()])
            ->assertRedirect(route('user.wallet'))->assertSessionHasErrors('redeem');
        $this->from(route('user.wallet'))->post(route('user.rewards.redeem', $reward), [])
            ->assertRedirect(route('user.wallet'))->assertSessionHasErrors('request_key');

        $this->assertSame(10, (int) $user->profile()->firstOrFail()->points_balance);
        $this->assertSame(3, (int) $reward->fresh()->stock);
        $this->assertSame(0, PointTransaction::where('user_id', $user->id)->where('type', 'redeemed')->count());
    }
}
