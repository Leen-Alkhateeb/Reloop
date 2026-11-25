<?php

namespace Tests\Feature;

use App\Models\AiAnalysis;
use App\Models\Category;
use App\Models\CommunityComment;
use App\Models\CommunityPost;
use App\Models\CommunityReport;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\PointTransaction;
use App\Models\Product;
use App\Models\ProductComment;
use App\Models\Reward;
use App\Models\SaleFinancialRecord;
use App\Models\Submission;
use App\Models\SubmissionImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class SocialPreferencesAiOAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_social_comments_replies_likes_and_reports_are_persisted(): void
    {
        $author=User::factory()->create(['role'=>'user','is_active'=>true]);
        $member=User::factory()->create(['role'=>'user','is_active'=>true]);
        $category=$this->category();
        $product=$this->product($author,$category);
        $post=CommunityPost::factory()->for($author)->create(['body'=>'A reusable phone']);

        $this->actingAs($member)->post(route('user.community.comments.store',$post),['body'=>'Great idea'])->assertSessionHas('status');
        $comment=CommunityComment::firstOrFail();
        $this->actingAs($author)->post(route('user.community.comments.store',$post),['body'=>'Thanks','parent_comment_id'=>$comment->id])->assertSessionHas('status');
        $this->actingAs($member)->post(route('user.community.posts.likes',$post))->assertSessionHas('status');
        $this->assertDatabaseHas('community_post_likes',['community_post_id'=>$post->id,'user_id'=>$member->id]);
        $this->post(route('user.community.posts.likes',$post))->assertSessionHas('status');
        $this->assertDatabaseMissing('community_post_likes',['community_post_id'=>$post->id,'user_id'=>$member->id]);
        $this->post(route('user.community.posts.likes',$post))->assertSessionHas('status');
        $this->actingAs($member)->post(route('user.community.posts.reports',$post),['reason'=>'Needs review'])->assertSessionHas('status');
        $this->actingAs($member)->post(route('user.products.comments.store',$product),['body'=>'Does it include the charger?'])->assertSessionHas('status');

        $this->assertDatabaseCount('community_comments',2);
        $this->assertDatabaseHas('community_post_likes',['community_post_id'=>$post->id,'user_id'=>$member->id]);
        $this->assertDatabaseHas('community_reports',['reporter_id'=>$member->id,'reportable_id'=>$post->id]);
        $this->assertDatabaseHas('product_comments',['product_id'=>$product->id,'user_id'=>$member->id]);
        $this->get(route('community.member',$author))->assertSuccessful()->assertDontSee($author->email);
    }

    public function test_messages_require_a_current_accepted_friendship(): void
    {
        $one=User::factory()->create(['role'=>'user','is_active'=>true]);
        $two=User::factory()->create(['role'=>'user','is_active'=>true]);
        $friendship=\App\Models\Friendship::factory()->for($one,'requester')->for($two,'recipient')->accepted()->create();
        $conversation=Conversation::factory()->for($one,'userOne')->for($two,'userTwo')->create();

        $this->actingAs($one)->post(route('user.messages.store',$conversation),['body'=>'Hello'])->assertRedirect();
        $friendship->update(['status'=>'rejected']);
        $this->post(route('user.messages.store',$conversation),['body'=>'Not allowed'])->assertForbidden();
        $this->get(route('user.conversations.show',$conversation))->assertForbidden();
        $this->assertDatabaseCount('messages',1);
    }

    public function test_guest_preferences_persist_and_switch_direction_theme_and_navigation(): void
    {
        $this->from('/')->post(route('preferences.update'),['locale'=>'ar','theme'=>'dark'])->assertRedirect('/');
        $this->get(route('community'))
            ->assertSee('<html lang="ar" dir="rtl" data-theme="dark">',false)
            ->assertSee('السوق');
    }

    public function test_signed_in_preferences_are_saved_to_the_profile_and_comment_counts_link_to_discussion(): void
    {
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $user->profile()->update(['locale'=>'en','theme'=>'light']);
        $this->actingAs($user)->post(route('preferences.update'),['locale'=>'ar','theme'=>'dark'])->assertRedirect();
        $this->assertSame('ar',$user->profile()->first()->locale);
        $this->assertSame('dark',$user->profile()->first()->theme);

        $post=CommunityPost::factory()->for($user)->create(['body'=>'A home discussion']);
        CommunityComment::factory()->for($post,'post')->for($user)->create(['body'=>'A public comment']);
        $this->get(route('home'))->assertSee('comments-'.$post->id)->assertSee('1 تعليق');
        $this->get(route('community',['post'=>$post->id]).'#comments-'.$post->id)->assertSuccessful();
    }

    public function test_arabic_validation_messages_follow_the_saved_locale(): void
    {
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $user->profile()->update(['locale'=>'ar']);
        $this->actingAs($user)->from(route('community'))
            ->post(route('user.community.posts.store'),['body'=>''])
            ->assertSessionHasErrors(['body']);
        $this->get(route('community'))->assertSee('حقل النص مطلوب');
    }

    public function test_admin_cannot_edit_user_profile_or_wallet_and_financial_records_are_immutable(): void
    {
        $admin=User::factory()->create(['role'=>'admin','is_active'=>true]);
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $this->actingAs($admin)->put(route('user.profile.update'),['name'=>'Changed'])->assertForbidden();
        $post=CommunityPost::factory()->for($user)->create(['body'=>'Private ownership test']);
        $this->post(route('user.community.comments.store',$post),['body'=>'Admin cannot add user comments'])->assertForbidden();
        $this->get(route('user.wallet'))->assertForbidden();
        $this->get(route('user.notifications'))->assertForbidden();

        $transaction=PointTransaction::factory()->for($user)->create(['type'=>'earned','points'=>10,'balance_after'=>10,'description'=>'Approved activity']);
        try {
            $transaction->update(['points'=>99]);
            $this->fail('Wallet transaction update should be rejected.');
        } catch (\LogicException $exception) {
            $this->assertSame('Wallet transactions are immutable.',$exception->getMessage());
        }

        $product=$this->product($user,$this->category());
        $order=Order::factory()->for($user,'user')->for($product)->create(['seller_id'=>$user->id,'unit_price'=>80,'total'=>80,'status'=>'completed']);
        $record=SaleFinancialRecord::factory()->for($order)->create(['sale_amount'=>80,'commission_amount'=>16,'seller_net_amount'=>64,'commission_rate'=>20,'completed_at'=>now()]);
        $this->expectException(\LogicException::class);
        $record->delete();
    }

    public function test_admin_user_interface_is_read_only_for_normal_user_actions(): void
    {
        $admin=User::factory()->create(['role'=>'admin','is_active'=>true]);
        $seller=User::factory()->create(['role'=>'user','is_active'=>true]);
        $product=$this->product($seller,$this->category());
        $reward=Reward::factory()->create(['name'=>'Test reward','points_cost'=>100]);
        $this->actingAs($admin)->get(route('community'))->assertSuccessful()->assertDontSee('/user/community/posts');
        $this->get(route('marketplace'))->assertSuccessful()->assertDontSee('/user/products/create');
        $this->get(route('marketplace.product',$product))->assertSuccessful()
            ->assertDontSee(route('user.orders.store',$product))
            ->assertDontSee(route('user.products.comments.store',$product));
        $this->get(route('inspect'))->assertSuccessful()->assertDontSee(route('user.inspections.store'))
            ->assertDontSee(__('ui.sample_estimate'));
        $this->get(route('rewards'))->assertSuccessful()->assertDontSee('Available points')
            ->assertDontSee(route('user.rewards.redeem',$reward));
    }

    public function test_approved_inspection_points_are_awarded_once_and_cannot_be_rejected_after_completion(): void
    {
        $admin=User::factory()->create(['role'=>'admin','is_active'=>true]);
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $category=$this->category();
        $submission=Submission::create([
            'user_id'=>$user->id,
            'category_id'=>$category->id,
            'title'=>'Pending inspection review',
            'condition'=>'working',
            'status'=>'pending_admin',
            'points_awarded'=>0,
        ]);
        $review=[
            'status'=>'approved',
            'condition'=>'working',
            'estimated_value'=>75,
        ];

        $this->actingAs($admin)->patch(route('admin.inspections.review',$submission),$review)->assertSessionHas('status');
        $this->patch(route('admin.inspections.review',$submission),$review)->assertSessionHas('status');
        $this->assertSame($category->base_points,$user->profile->fresh()->points_balance);
        $this->assertDatabaseCount('point_transactions',1);
        $this->assertSame('completed',$submission->fresh()->status);
        $this->patch(route('admin.inspections.review',$submission),[
            ...$review,
            'status'=>'rejected',
        ])->assertStatus(422);
        $this->assertDatabaseCount('point_transactions',1);
    }

    public function test_ollama_vision_scan_stores_exact_provider_and_model_used(): void
    {
        Mail::fake();
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $category=$this->category();
        config()->set('services.ai.provider','ollama');
        config()->set('services.ai.model','qwen3-vl:2b');
        config()->set('services.ai.endpoint','http://127.0.0.1:11434');
        Http::fake([
            '127.0.0.1:11434/api/show'=>Http::response(['capabilities'=>['completion','vision']],200),
            '127.0.0.1:11434/api/chat'=>Http::response([
                'message'=>['content'=>json_encode([
                    'device_type'=>'smartphone',
                    'brand'=>'Example',
                    'model'=>'Example One',
                    'visible_condition'=>'good',
                    'specifications'=>['screen'=>'visible'],
                    'estimate'=>75,
                    'confidence'=>0.82,
                    'summary'=>'A phone is visible; model details are uncertain.',
                ])],
            ],200),
        ]);
        $image=new UploadedFile(public_path('images/devices/phone.jpg'),'phone.jpg','image/jpeg',null,true);

        $this->actingAs($user)->post(route('user.inspections.store'),[
            'category_id'=>$category->id,
            'title'=>'Phone visual inspection',
            'photos'=>[$image],
        ])->assertRedirect();

        $submission=Submission::firstOrFail();
        $analysis=AiAnalysis::firstOrFail();
        $this->assertSame('Ollama',$analysis->provider);
        $this->assertSame('qwen3-vl:2b',$analysis->model);
        $this->assertSame('pending_admin',$submission->status);
        $this->assertSame('82.00',$analysis->confidence);
        Http::assertSent(fn(ClientRequest $request)=>$request->url()==='http://127.0.0.1:11434/api/chat'&&$request['model']==='qwen3-vl:2b');
        $expectedImage=base64_encode(file_get_contents(public_path('images/devices/phone.jpg')));
        Http::assertSent(fn(ClientRequest $request)=>$request->url()==='http://127.0.0.1:11434/api/chat'
            &&($request['messages'][0]['images'][0]??null)===$expectedImage);
        $this->actingAs($user)->get(route('user.inspections.show',$submission))
            ->assertSuccessful()
            ->assertSeeText('smartphone')
            ->assertSeeText(__('ui.inspection_condition_working'))
            ->assertSeeText('82%')
            ->assertSeeText(__('ui.ai_result_model'))
            ->assertSeeText('Ollama')
            ->assertSeeText('qwen3-vl:2b');
    }

    public function test_ollama_model_without_vision_capability_does_not_create_an_ai_result(): void
    {
        Mail::fake();
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $category=$this->category();
        config()->set('services.ai.provider','ollama');
        config()->set('services.ai.model','text-only-model');
        config()->set('services.ai.endpoint','http://127.0.0.1:11434');
        Http::fake([
            '127.0.0.1:11434/api/show'=>Http::response(['capabilities'=>['completion']],200),
        ]);
        $image=new UploadedFile(public_path('images/devices/phone.jpg'),'phone.jpg','image/jpeg',null,true);

        $this->actingAs($user)->post(route('user.inspections.store'),[
            'category_id'=>$category->id,
            'title'=>'Vision capability check',
            'photos'=>[$image],
        ])->assertRedirect()->assertSessionHas('warning');

        $submission=Submission::firstOrFail();
        $this->assertSame('vision_model_unavailable',$submission->ai_error);
        $this->assertCount(1,$submission->images);
        $this->assertDatabaseCount('ai_analyses',0);
        Http::assertNotSent(fn(ClientRequest $request)=>str_ends_with($request->url(),'/api/chat'));
    }

    public function test_ollama_timeout_keeps_the_photos_and_displays_a_retryable_error(): void
    {
        Mail::fake();
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $category=$this->category();
        config()->set('services.ai.provider','ollama');
        config()->set('services.ai.model','qwen3-vl:2b');
        config()->set('services.ai.endpoint','http://127.0.0.1:11434');
        Http::fake(function () {
            throw new \Illuminate\Http\Client\ConnectionException('cURL error 28: Operation timed out');
        });
        $image=new UploadedFile(public_path('images/devices/phone.jpg'),'phone.jpg','image/jpeg',null,true);

        $this->actingAs($user)->post(route('user.inspections.store'),[
            'category_id'=>$category->id,
            'title'=>'Timeout recovery check',
            'photos'=>[$image],
        ])->assertRedirect()->assertSessionHas('warning');

        $submission=Submission::firstOrFail();
        $this->assertSame('ai_timeout',$submission->ai_error);
        $this->assertCount(1,$submission->images);
        $this->assertDatabaseCount('ai_analyses',0);
        $this->actingAs($user)->get(route('user.inspections.show',$submission))
            ->assertSee(__('ui.ai_scan_error_ai_timeout'));
    }

    public function test_failed_ai_provider_keeps_uploaded_inspection_for_admin_review(): void
    {
        Mail::fake();
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $category=$this->category();
        config()->set('services.ai.provider','ollama');
        config()->set('services.ai.model','qwen3-vl:2b');
        config()->set('services.ai.endpoint','http://127.0.0.1:11434');
        Http::fake([
            '127.0.0.1:11434/api/show'=>Http::response(['capabilities'=>['completion','vision']],200),
            '127.0.0.1:11434/api/chat'=>Http::response(['error'=>'model unavailable'],503),
        ]);
        $image=new UploadedFile(public_path('images/devices/phone.jpg'),'phone.jpg','image/jpeg',null,true);

        $this->actingAs($user)->post(route('user.inspections.store'),[
            'category_id'=>$category->id,'title'=>'Retryable inspection','photos'=>[$image],
        ])->assertRedirect()->assertSessionHas('warning');

        $submission=Submission::firstOrFail();
        $this->assertSame('pending_admin',$submission->status);
        $this->assertNotEmpty($submission->ai_error);
        $this->assertCount(1,$submission->images);
        $this->assertDatabaseCount('ai_analyses',0);
    }

    public function test_inspection_image_over_64_kilobytes_is_stored_without_truncation(): void
    {
        Mail::fake();
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $category=$this->category();
        config()->set('services.ai.provider','ollama');
        config()->set('services.ai.model','qwen3-vl:2b');
        config()->set('services.ai.endpoint','http://127.0.0.1:11434');
        Http::fake([
            '127.0.0.1:11434/api/show'=>Http::response(['capabilities'=>['completion','vision']],200),
            '127.0.0.1:11434/api/chat'=>Http::response([
                'message'=>['content'=>json_encode([
                    'device_type'=>'smartphone',
                    'visible_condition'=>'good',
                    'specifications'=>[],
                    'estimate'=>75,
                    'summary'=>'Visual estimate; details need review.',
                ])],
            ],200),
        ]);
        $photoPath=public_path('images/devices/phone.jpg');
        $expectedBytes=file_get_contents($photoPath);
        $this->assertGreaterThan(65535,strlen($expectedBytes));
        $photo=new UploadedFile($photoPath,'phone.jpg','image/jpeg',null,true);

        $this->actingAs($user)->post(route('user.inspections.store'),[
            'category_id'=>$category->id,
            'title'=>'Large image inspection',
            'photos'=>[$photo],
        ])->assertRedirect();

        $stored=SubmissionImage::firstOrFail();
        $this->assertSame(strlen($expectedBytes),strlen($stored->data));
        $this->assertSame(hash('sha256',$expectedBytes),$stored->file_hash);
    }

    public function test_public_purchase_activity_is_hidden_until_the_buyer_opts_in(): void
    {
        $seller=User::factory()->create(['role'=>'user','is_active'=>true]);
        $buyer=User::factory()->create(['role'=>'user','is_active'=>true]);
        $product=$this->product($seller,$this->category());
        Order::factory()->for($buyer,'user')->for($product)->create(['status'=>'completed','unit_price'=>80,'total'=>80]);

        $this->get(route('community'))->assertDontSee('purchased');
        $buyer->profile()->update(['share_purchase_activity'=>true]);
        $this->get(route('community'))->assertSee('purchased');
    }

    public function test_google_oauth_without_credentials_shows_configuration_error(): void
    {
        config()->set('services.google.client_id',null);
        config()->set('services.google.client_secret',null);
        $this->get(route('google.redirect'))->assertRedirect(route('login'))->assertSessionHasErrors('google');
    }

    public function test_google_callback_creates_account_only_from_verified_email_and_links_existing_accounts_safely(): void
    {
        $googleUser=GoogleUser::fake([
            'id'=>'google-account-verified',
            'name'=>'Google Member',
            'email'=>'Google.Member@example.com',
            'verified_email'=>true,
        ]);
        $provider=\Mockery::mock();
        $provider->shouldReceive('user')->twice()->andReturn($googleUser,GoogleUser::fake([
            'id'=>'google-unverified','name'=>'Member','email'=>'existing@example.com','verified_email'=>false,
        ]));
        Socialite::shouldReceive('driver')->with('google')->twice()->andReturn($provider);

        $response=$this->get(route('google.callback'));
        $this->assertDatabaseHas('users',['email'=>'google.member@example.com','is_active'=>true]);
        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users',['email'=>'google.member@example.com','google_id'=>'google-account-verified','role'=>'user']);

        auth()->logout();
        $existing=User::factory()->create(['email'=>'existing@example.com','google_id'=>null]);
        $this->get(route('google.callback'))->assertRedirect(route('login'))->assertSessionHasErrors('google');
        $this->assertNull($existing->fresh()->google_id);
    }

    private function category(): Category
    {
        return Category::factory()->create(['name_en'=>'Phones','name_ar'=>'الهواتف','slug'=>'phones-'.Str::lower(Str::random(10)),'base_points'=>30]);
    }

    private function product(User $seller,Category $category): Product
    {
        return Product::factory()->for($seller,'seller')->for($category)->create([
            'name_en'=>'Used phone','name_ar'=>'هاتف مستعمل',
            'slug'=>'used-phone-'.Str::lower(Str::random(10)),'price'=>80,'grade'=>'B','condition'=>'good','stock'=>1,'status'=>'available',
        ]);
    }
}
