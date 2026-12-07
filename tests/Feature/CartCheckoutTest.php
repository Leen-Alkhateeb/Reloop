<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PointTransaction;
use App\Models\Product;
use App\Models\Reward;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CartCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_wallet_progress_tracks_the_next_available_reward_cost(): void
    {
        $buyer=User::factory()->create(['role'=>'user','is_active'=>true]);
        $buyer->profile()->update(['points_balance'=>200]);

        $this->actingAs($buyer)->get(route('user.wallet'))
            ->assertSuccessful()
            ->assertSee('/ 300 pts')
            ->assertSee('200')
            ->assertSee('100 points until the next reward milestone.');
    }

    public function test_membership_rewards_spend_points_and_only_allow_upgrades(): void
    {
        $buyer=User::factory()->create(['role'=>'user','is_active'=>true]);
        $buyer->profile()->update(['points_balance'=>400]);
        $bronze=Reward::where('benefit_type','membership_bronze')->firstOrFail();
        $silver=Reward::where('benefit_type','membership_silver')->firstOrFail();

        $this->actingAs($buyer)->post(route('user.rewards.redeem',$bronze),[
            'request_key'=>(string) \Illuminate\Support\Str::uuid(),
        ])->assertRedirect()->assertSessionHas('status');
        $this->assertSame(300,(int)$buyer->profile()->firstOrFail()->points_balance);
        $this->assertSame('bronze',$buyer->profile()->firstOrFail()->membership_tier);

        $this->post(route('user.rewards.redeem',$silver),[
            'request_key'=>(string) \Illuminate\Support\Str::uuid(),
        ])->assertRedirect()->assertSessionHas('status');
        $this->assertSame(100,(int)$buyer->profile()->firstOrFail()->points_balance);
        $this->assertSame('silver',$buyer->profile()->firstOrFail()->membership_tier);

        $this->from(route('user.wallet'))->post(route('user.rewards.redeem',$bronze),[
            'request_key'=>(string) \Illuminate\Support\Str::uuid(),
        ])->assertRedirect(route('user.wallet'))->assertSessionHasErrors('redeem');
        $this->assertSame(100,(int)$buyer->profile()->firstOrFail()->points_balance);
        $this->assertSame('silver',$buyer->profile()->firstOrFail()->membership_tier);
        $this->get(route('user.wallet'))->assertSee(__('ui.membership_member', ['tier'=>__('ui.membership_silver')]));
    }

    public function test_redeemed_device_discounts_apply_to_orders_once_and_by_highest_percent(): void
    {
        $buyer=User::factory()->create(['role'=>'user','is_active'=>true]);
        $seller=User::factory()->create(['role'=>'user','is_active'=>true]);
        $buyer->profile()->update(['points_balance'=>4200]);
        $fivePercentReward=Reward::factory()->create([
            'points_cost'=>1200,
            'benefit_type'=>'device_discount',
            'discount_percent'=>5,
            'stock'=>null,
        ]);
        $tenPercentReward=Reward::factory()->create([
            'points_cost'=>3000,
            'benefit_type'=>'device_discount',
            'discount_percent'=>10,
            'stock'=>null,
        ]);

        foreach ([$fivePercentReward,$tenPercentReward] as $reward) {
            $this->actingAs($buyer)->post(route('user.rewards.redeem',$reward),[
                'request_key'=>(string) \Illuminate\Support\Str::uuid(),
            ])->assertRedirect()->assertSessionHas('status');
        }

        $tenPercentTransaction=PointTransaction::where('user_id',$buyer->id)
            ->where('reference_id',$tenPercentReward->id)
            ->firstOrFail();
        $fivePercentTransaction=PointTransaction::where('user_id',$buyer->id)
            ->where('reference_id',$fivePercentReward->id)
            ->firstOrFail();

        $firstProduct=Product::factory()->for($seller,'seller')->create(['price'=>520]);
        $this->post(route('user.cart.store',$firstProduct));
        $this->get(route('user.cart'))->assertSee('10% device discount');
        $this->post(route('user.checkout'),['shipping_address'=>'Amman','governorate'=>'amman','phone'=>'+962790000000']);
        $tenPercentOrder=Order::query()->latest('id')->firstOrFail();
        $this->assertSame(10,$tenPercentOrder->discount_percent);
        $this->assertSame(468.0,(float)$tenPercentOrder->total);
        $this->assertSame($tenPercentTransaction->id,$tenPercentOrder->reward_discount_transaction_id);

        $secondProduct=Product::factory()->for($seller,'seller')->create(['price'=>520]);
        $this->post(route('user.cart.store',$secondProduct));
        $this->post(route('user.checkout'),['shipping_address'=>'Amman','governorate'=>'amman','phone'=>'+962790000000']);
        $fivePercentOrder=Order::query()->latest('id')->firstOrFail();
        $this->assertSame(5,$fivePercentOrder->discount_percent);
        $this->assertSame(494.0,(float)$fivePercentOrder->total);
        $this->assertSame($fivePercentTransaction->id,$fivePercentOrder->reward_discount_transaction_id);
    }

    public function test_redeeming_phone_repair_discount_creates_a_voucher_code_in_wallet_history(): void
    {
        $buyer=User::factory()->create(['role'=>'user','is_active'=>true]);
        $buyer->profile()->update(['points_balance'=>1000]);
        $reward=Reward::factory()->create([
            'points_cost'=>900,
            'benefit_type'=>'repair_discount',
            'discount_percent'=>5,
            'stock'=>null,
        ]);

        $this->actingAs($buyer)->post(route('user.rewards.redeem',$reward),[
            'request_key'=>(string) \Illuminate\Support\Str::uuid(),
        ])->assertRedirect();

        $transaction=PointTransaction::where('user_id',$buyer->id)->firstOrFail();
        $this->assertSame(100,(int)$buyer->profile()->firstOrFail()->points_balance);
        $this->assertMatchesRegularExpression('/^RL-REP-[A-Z0-9]{10}$/',$transaction->reward_code);
        $this->get(route('user.wallet'))
            ->assertSuccessful()
            ->assertSee($transaction->reward_code)
            ->assertSee(__('ui.repair_reward_voucher',['code'=>$transaction->reward_code]));
    }

    public function test_buyer_can_add_device_to_cart_and_send_order_request_to_admin(): void
    {
        $buyer=User::factory()->create(['role'=>'user','is_active'=>true]);
        $seller=User::factory()->create(['role'=>'user','is_active'=>true]);
        $admin=User::factory()->create(['role'=>'admin','is_active'=>true]);
        $otherAdmin=User::factory()->create(['role'=>'admin','is_active'=>true]);
        $product=Product::factory()->for($seller,'seller')->create(['price'=>520]);

        $this->actingAs($buyer)
            ->get(route('marketplace.product',$product))
            ->assertSuccessful()
            ->assertSee(__('ui.add_to_cart'))
            ->assertSee('add_shopping_cart');
        $this->actingAs($buyer)
            ->post(route('user.cart.store',$product))
            ->assertRedirect(route('user.cart'));
        $this->get(route('user.cart'))
            ->assertSuccessful()
            ->assertSee(__('ui.cart_checkout_title'))
            ->assertSee(__('ui.listing_price'))
            ->assertSee(__('ui.governorate'))
            ->assertSee('520.00')
            ->assertDontSee('name="agreed_prices')
            ->assertSee('shopping_cart_checkout');

        $this->post(route('user.checkout'),[
            'shipping_address'=>'Amman',
            'governorate'=>'amman',
            'phone'=>'+962790000000',
        ])->assertRedirect(route('user.orders'))
            ->assertSessionHas('status',__('ui.cart_order_sent'));

        $order=Order::query()->sole();
        $this->assertSame($buyer->id,$order->user_id);
        $this->assertSame($product->id,$order->product_id);
        $this->assertSame('520.00',$order->unit_price);
        $this->assertSame('+962790000000',$order->buyer_phone);
        $this->assertSame('amman',$order->governorate);
        $this->assertSame('pending',$order->status);
        $this->actingAs($buyer)->get(route('user.orders'))
            ->assertSuccessful()
            ->assertSee($order->order_number)
            ->assertSee($product->localized_name)
            ->assertSee(__('ui.my_orders'))
            ->assertSee(route('user.orders'),false);
        $this->assertDatabaseHas('notifications',[
            'notifiable_id'=>$admin->id,
            'type'=>'marketplace_order',
        ]);
        $this->assertNull(session('shopping_cart'));

        $this->actingAs($admin)->get(route('admin.orders'))
            ->assertSuccessful()
            ->assertDontSee('data-admin-order-notifications',false)
            ->assertDontSee('data-admin-order-notification-badge',false);
        $this->assertNull(DB::table('notifications')
            ->where('notifiable_id',$admin->id)
            ->where('type','marketplace_order')
            ->value('read_at'));
        $this->actingAs($seller)->patch(route('user.orders.status',$order),['status'=>'paid'])
            ->assertStatus(422);
        $this->actingAs($admin)->getJson(route('api.admin.orders.index'))
            ->assertOk()
            ->assertJsonPath('data.0.buyer_phone','+962790000000')
            ->assertJsonPath('data.0.buyer_email',$buyer->email)
            ->assertJsonPath('data.0.shipping_address','Amman')
            ->assertJsonPath('data.0.governorate',__('ui.governorate_amman'))
            ->assertJsonPath('data.0.is_read',false);
        $this->actingAs($admin)->patchJson(route('api.admin.orders.reviewed',$order))
            ->assertOk()
            ->assertJsonPath('is_read',true)
            ->assertJsonPath('message',__('admin.order_marked_reviewed'));
        $this->assertDatabaseHas('admin_order_reads',[
            'admin_id'=>$admin->id,
            'order_id'=>$order->id,
        ]);
        $this->assertNull(DB::table('notifications')
            ->where('notifiable_id',$admin->id)
            ->where('type','marketplace_order')
            ->value('read_at'));
        $this->actingAs($otherAdmin)->getJson(route('api.admin.orders.index'))
            ->assertOk()
            ->assertJsonPath('data.0.is_read',false);
        $this->actingAs($admin)->patchJson(route('api.admin.orders.reviewed',$order),['is_read'=>false])
            ->assertOk()
            ->assertJsonPath('is_read',false)
            ->assertJsonPath('message',__('admin.order_marked_unread'));
        $this->assertDatabaseMissing('admin_order_reads',[
            'admin_id'=>$admin->id,
            'order_id'=>$order->id,
        ]);
        $this->actingAs($admin)->getJson(route('api.admin.orders.index'))
            ->assertOk()
            ->assertJsonPath('data.0.is_read',false);
        $this->actingAs($admin)->patchJson(route('api.admin.orders.reviewed',$order))
            ->assertOk()
            ->assertJsonPath('is_read',true);
        $this->actingAs($admin)->patchJson(route('api.admin.orders.approve',$order))
            ->assertOk()
            ->assertJsonPath('approved',true)
            ->assertJsonPath('message',__('admin.order_approved_message'));
        $this->assertNotNull($order->fresh()->approved_at);
        $this->assertDatabaseHas('notifications',[
            'notifiable_id'=>$buyer->id,
            'type'=>'marketplace_order_approved',
        ]);
        $buyer->profile()->update(['locale'=>'ar']);
        $this->actingAs($admin)->patchJson(route('api.admin.orders.approve',$order))
            ->assertOk()
            ->assertJsonPath('message',__('admin.order_already_approved'));
        $this->assertSame(1,DB::table('notifications')
            ->where('notifiable_id',$buyer->id)
            ->where('type','marketplace_order_approved')
            ->count());
        $note='يرجى التواصل معنا لتأكيد تفاصيل التوصيل.';
        $this->actingAs($admin)->postJson(route('api.admin.orders.note',$order),['note'=>$note])
            ->assertOk()
            ->assertJsonPath('message',__('admin.order_note_sent'));
        $this->assertSame('pending',$order->fresh()->status);
        $this->assertDatabaseHas('notifications',[
            'notifiable_id'=>$buyer->id,
            'type'=>'marketplace_order_note',
        ]);
        $this->assertSame($note,DB::table('notifications')
            ->where('notifiable_id',$buyer->id)
            ->where('type','marketplace_order_note')
            ->value('data->body'));
        $buyer->unsetRelation('profile');
        $this->actingAs($buyer)->delete(route('user.orders.destroy',$order))->assertStatus(422);
        $this->assertDatabaseHas('orders',['id'=>$order->id]);
        $this->actingAs($buyer->fresh())->withSession(['locale'=>'ar'])->get(route('user.orders.show',$order))
            ->assertSuccessful()
            ->assertSee('المشتري')
            ->assertDontSee('ui.buyer')
            ->assertSee(__('ui.order_approved_notice'));
        $this->get(route('user.notifications'))
            ->assertSuccessful()
            ->assertSee(__('ui.order_approval_notification_title', [], 'ar'))
            ->assertSee(__('ui.order_approval_notification_body', [], 'ar'))
            ->assertSee(__('ui.order_note_notification_title', ['order_number'=>$order->order_number], 'ar'))
            ->assertSee($note)
            ->assertDontSee(__('ui.order_approval_notification_title', [], 'en'));
        $this->assertNull(DB::table('notifications')
            ->where('notifiable_id',$admin->id)
            ->where('type','marketplace_order')
            ->value('read_at'));
    }

    public function test_cart_rejects_customer_changes_to_the_fixed_listing_price(): void
    {
        $buyer=User::factory()->create(['role'=>'user','is_active'=>true]);
        $seller=User::factory()->create(['role'=>'user','is_active'=>true]);
        $product=Product::factory()->for($seller,'seller')->create(['price'=>520]);

        $this->actingAs($buyer)->post(route('user.cart.store',$product));
        foreach (['500','530'] as $changedPrice) {
            $this->post(route('user.checkout'),[
                'shipping_address'=>'Amman',
                'governorate'=>'amman',
                'phone'=>'+962790000000',
                'agreed_prices'=>[$product->id=>$changedPrice],
            ])->assertSessionHasErrors('agreed_prices');
        }

        $this->assertDatabaseCount('orders',0);
        $this->assertSame(true,session('shopping_cart')[(string)$product->id]);
    }

    public function test_cart_requires_a_contact_phone_before_creating_an_order(): void
    {
        $buyer=User::factory()->create(['role'=>'user','is_active'=>true]);
        $seller=User::factory()->create(['role'=>'user','is_active'=>true]);
        $product=Product::factory()->for($seller,'seller')->create(['price'=>520]);

        $this->actingAs($buyer)->post(route('user.cart.store',$product));
        $this->post(route('user.checkout'),[
            'shipping_address'=>'Amman',
            'governorate'=>'amman',
        ])->assertSessionHasErrors('phone');

        $this->assertDatabaseCount('orders',0);
        $this->assertSame(true,session('shopping_cart')[(string)$product->id]);
    }

    public function test_buyer_can_delete_an_unapproved_order_and_remove_it_from_the_admin_dashboard(): void
    {
        $buyer=User::factory()->create(['role'=>'user','is_active'=>true]);
        $seller=User::factory()->create(['role'=>'user','is_active'=>true]);
        $admin=User::factory()->create(['role'=>'admin','is_active'=>true]);
        $product=Product::factory()->for($seller,'seller')->create(['price'=>520]);

        $this->actingAs($buyer)->post(route('user.cart.store',$product));
        $this->post(route('user.checkout'),[
            'shipping_address'=>'Amman',
            'governorate'=>'amman',
            'phone'=>'+962790000000',
        ])->assertRedirect(route('user.orders'));

        $order=Order::query()->sole();
        $this->get(route('user.orders'))
            ->assertSee(__('ui.delete_order'))
            ->assertSee('<dialog',false)
            ->assertSee('data-order-delete-form',false)
            ->assertDontSee('onclick="return confirm',false);
        $this->get(route('user.orders.show',$order))
            ->assertSee(__('ui.delete_order'))
            ->assertSee('<dialog',false)
            ->assertSee('data-order-delete-form',false)
            ->assertDontSee('onclick="return confirm',false);
        $this->assertDatabaseHas('notifications',[
            'notifiable_id'=>$admin->id,
            'type'=>'marketplace_order',
        ]);
        $this->actingAs($seller)->delete(route('user.orders.destroy',$order))->assertForbidden();
        $this->actingAs($buyer)->delete(route('user.orders.destroy',$order))
            ->assertRedirect(route('user.orders'))
            ->assertSessionHas('status',__('ui.order_deleted'));

        $this->assertDatabaseMissing('orders',['id'=>$order->id]);
        $this->assertDatabaseMissing('notifications',[
            'notifiable_id'=>$admin->id,
            'type'=>'marketplace_order',
        ]);
        $this->actingAs($admin)->getJson(route('api.admin.orders.index'))
            ->assertOk()
            ->assertJsonCount(0,'data');
    }
}
