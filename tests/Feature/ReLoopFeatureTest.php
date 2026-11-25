<?php
namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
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
        $product=Product::factory()->for($seller,'seller')->create(['name_en'=>'Phone','name_ar'=>'هاتف','price'=>100]);
        $order=Order::factory()->for($buyer,'user')->for($product)->create(['unit_price'=>100,'total'=>100,'status'=>'pending']);
        $this->actingAs($seller)->patch('/user/orders/'.$order->id.'/status',['status'=>'paid'])->assertSessionHas('status');
        $this->actingAs($seller)->patch('/user/orders/'.$order->id.'/status',['status'=>'completed'])->assertSessionHas('status');
        $record=SaleFinancialRecord::firstOrFail();
        $this->assertEquals(100,$record->sale_amount);
        $this->assertEquals(20,$record->commission_amount);
        $this->assertEquals(80,$record->seller_net_amount);
        $this->assertDatabaseCount('sale_financial_records',1);
    }
}
