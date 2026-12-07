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
use App\Mail\NewInspectionMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SocialPreferencesAiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('services.ai.enabled', true);
        config()->set('services.ai.provider', 'huggingface');
    }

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

    public function test_service_review_can_be_published_with_a_photo(): void
    {
        Storage::fake('public');
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $photo=UploadedFile::fake()->image('review.jpg');

        $this->actingAs($user)->get(route('community'))
            ->assertSuccessful()
            ->assertSee('enctype="multipart/form-data"',false)
            ->assertSee('name="image"',false);
        $this->post(route('user.community.posts.store'),[
            'body'=>'The inspection was helpful.',
            'service'=>'inspection',
            'rating'=>5,
            'image'=>$photo,
        ])->assertRedirect();

        $post=CommunityPost::query()->where('user_id',$user->id)->firstOrFail();
        $this->assertSame(5,$post->rating);
        $this->assertNotNull($post->image_path);
        Storage::disk('public')->assertExists($post->image_path);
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

    public function test_marketplace_listings_are_admin_only_and_customers_get_sell_guidance(): void
    {
        $customer=User::factory()->create(['role'=>'user','is_active'=>true]);
        $admin=User::factory()->create(['role'=>'admin','is_active'=>true]);

        $this->actingAs($customer)->get('/user/products/create')->assertNotFound();
        $this->post('/user/products',[])->assertNotFound();
        $this->postJson(route('api.admin.listings.store'),[])->assertForbidden();
        $this->get(route('marketplace'))
            ->assertSuccessful()
            ->assertSee(__('ui.marketplace_sell_title'))
            ->assertSee(__('ui.marketplace_sell_condition'))
            ->assertSee(config('app.support_email'))
            ->assertSee(route('inspect'),false)
            ->assertDontSee('/user/products/create');
        $this->actingAs($admin)->get(route('admin.products'))
            ->assertSuccessful()
            ->assertSee(__('admin.create_listing'));
    }

    public function test_approved_inspection_awards_fixed_points_only_after_dropoff_visit(): void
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
        AiAnalysis::create([
            'submission_id'=>$submission->id,
            'detected_item'=>'Test phone',
            'detected_condition'=>'working',
            'recommendation'=>'approve',
            'model'=>'test-model',
            'raw_response'=>[],
        ]);
        $review=[
            'status'=>'approved',
            'condition'=>'working',
            'estimated_value'=>75,
        ];

        $this->actingAs($admin)->patch(route('admin.inspections.review',$submission),$review)->assertSessionHas('status');
        $originalDeadline=$submission->fresh()->dropoff_deadline;
        $this->assertNotNull($originalDeadline);
        $this->assertTrue($originalDeadline->between(now()->addHours(47),now()->addHours(49)));
        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'type' => 'inspection_reviewed',
        ]);
        $this->actingAs($user)->get(route('user.inspections.show',$submission))
            ->assertSuccessful()
            ->assertSeeText(__('ui.inspection_approved_title'))
            ->assertSeeText(__('ui.inspection_dropoff_deadline'))
            ->assertSeeText(__('ui.inspection_find_hub'))
            ->assertSeeText(__('ui.inspection_request_repair'))
            ->assertSee(route('locations'), false)
            ->assertSee(route('instant-repair'), false);
        $this->actingAs($admin)->patch(route('admin.inspections.review',$submission),$review)->assertSessionHas('status');
        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame(0,$user->profile->fresh()->points_balance);
        $this->assertDatabaseCount('point_transactions',0);
        $this->assertSame('approved',$submission->fresh()->status);

        $this->travel(49)->hours();
        $this->actingAs($admin)->postJson(route('api.admin.inspections.visit',$submission))->assertStatus(422);
        $this->assertSame(0,$user->profile->fresh()->points_balance);
        $this->actingAs($admin)->patch(route('admin.inspections.review',$submission),$review)->assertSessionHas('status');
        $renewedDeadline=$submission->fresh()->dropoff_deadline;
        $this->assertTrue($renewedDeadline->between(now()->addHours(47),now()->addHours(49)));
        $this->assertDatabaseCount('notifications',2);

        $this->actingAs($admin)->postJson(route('api.admin.inspections.visit',$submission))
            ->assertOk()
            ->assertJsonPath('data.points_awarded',100)
            ->assertJsonPath('data.status','completed');
        $this->postJson(route('api.admin.inspections.visit',$submission))->assertOk();
        $this->assertSame(100,$user->profile->fresh()->points_balance);
        $this->assertSame(100,$user->profile->fresh()->lifetime_points);
        $this->assertSame(1,$user->profile->fresh()->availableDeviceDiscountCount());
        $this->assertDatabaseCount('point_transactions',1);
        $this->assertSame('completed',$submission->fresh()->status);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $user->id, 'type' => 'inspection_dropoff_completed']);
        $this->patch(route('admin.inspections.review',$submission),[
            ...$review,
            'status'=>'rejected',
        ])->assertStatus(422);
        $this->assertDatabaseCount('point_transactions',1);

        $seller=User::factory()->create(['role'=>'user','is_active'=>true]);
        $firstProduct=$this->product($seller,$category);
        $this->actingAs($user)->post(route('user.orders.store',$firstProduct),[
            'shipping_address'=>'Amman',
            'governorate'=>'amman',
            'phone'=>'+962790000000',
        ])->assertRedirect();
        $firstOrder=Order::latest('id')->firstOrFail();
        $this->assertSame(10,$firstOrder->discount_percent);
        $this->assertSame(72.0,(float)$firstOrder->total);
        $this->assertSame($submission->id,$firstOrder->discount_submission_id);
        $this->assertSame(0,$user->profile->fresh()->availableDeviceDiscountCount());

        $this->actingAs($seller)->patch(route('user.orders.status',$firstOrder),['status'=>'cancelled'])->assertRedirect();
        $this->assertNull($firstOrder->fresh()->discount_submission_id);
        $this->assertSame(1,$user->profile->fresh()->availableDeviceDiscountCount());
        $replacementProduct=$this->product($seller,$category);
        $this->actingAs($user)->post(route('user.orders.store',$replacementProduct),[
            'shipping_address'=>'Amman',
            'governorate'=>'amman',
            'phone'=>'+962790000000',
        ])->assertRedirect();
        $replacementOrder=Order::latest('id')->firstOrFail();
        $this->assertSame(10,$replacementOrder->discount_percent);
        $this->assertSame($submission->id,$replacementOrder->discount_submission_id);
        $this->assertSame(0,$user->profile->fresh()->availableDeviceDiscountCount());

        $secondDropoff=Submission::create([
            'user_id'=>$user->id,
            'category_id'=>$category->id,
            'title'=>'Another verified device',
            'condition'=>'working',
            'status'=>'completed',
            'points_awarded'=>100,
            'received_at'=>now(),
        ]);
        $thirdProduct=$this->product($seller,$category);
        $this->actingAs($user)->post(route('user.orders.store',$thirdProduct),[
            'shipping_address'=>'Amman',
            'governorate'=>'amman',
            'phone'=>'+962790000000',
        ])->assertRedirect();
        $thirdOrder=Order::latest('id')->firstOrFail();
        $this->assertSame(10,$thirdOrder->discount_percent);
        $this->assertSame(72.0,(float)$thirdOrder->total);
        $this->assertSame($secondDropoff->id,$thirdOrder->discount_submission_id);
    }

    public function test_ai_studio_keeps_its_existing_upload_form_and_offers_live_camera_capture(): void
    {
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);

        $this->actingAs($user)->get(route('inspect'))
            ->assertSuccessful()
            ->assertSee('id="inspection-form"', false)
            ->assertSee('id="photos"', false)
            ->assertSee('id="camera-open"', false)
            ->assertSee('id="camera-dialog"', false)
            ->assertSee('ai-studio-sticky', false)
            ->assertSee(__('ui.ai_camera_capture'));
    }

    public function test_huggingface_vision_scan_stores_normalized_analysis_and_model_used(): void
    {
        Mail::fake();
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $admin=User::factory()->create(['role'=>'admin','is_active'=>true]);
        $category=$this->category();
        config()->set('services.huggingface.token','test-token');
        config()->set('services.huggingface.model','Qwen/Qwen2.5-VL-7B-Instruct');
        config()->set('services.huggingface.endpoint','https://router.huggingface.co/v1/chat/completions');
        Http::fake([
            'router.huggingface.co/v1/chat/completions'=>Http::response([
                'choices'=>[['message'=>['content'=>json_encode([
                    'is_electronic_device'=>true,
                    'is_authentic_device_photo'=>true,
                    'detected_item'=>'Smartphone',
                    'detected_condition'=>'working',
                    'suggested_points'=>100,
                    'recommendation'=>'approve',
                    'confidence'=>82,
                    'summary'=>'A phone is visible; model details are uncertain.',
                    'estimated_value_jod'=>215.75,
                ])]]],
            ],200),
        ]);
        $image=$this->smallPng();
        $originalImageBytes=file_get_contents($image->getRealPath());

        $this->actingAs($user)->post(route('user.inspections.store'),[
            'category_id'=>$category->id,
            'title'=>'Phone visual inspection',
            'photos'=>[$image],
        ])->assertRedirect();

        $submission=Submission::firstOrFail();
        $analysis=AiAnalysis::firstOrFail();
        $this->assertSame('Hugging Face',$analysis->provider);
        $this->assertSame('Qwen/Qwen2.5-VL-7B-Instruct',$analysis->model);
        $this->assertSame('pending_admin',$submission->status);
        $this->assertSame('82.00',$analysis->confidence);
        $this->assertSame(100,$analysis->suggested_points);
        $this->assertSame('approve',$analysis->recommendation);
        $this->assertSame('215.75',(string)$submission->fresh()->estimated_value);
        Mail::assertSent(NewInspectionMail::class,fn(NewInspectionMail $mail)=>$mail->hasTo($admin->email));
        $this->actingAs($admin)->getJson('/api/admin/inspections')
            ->assertOk()
            ->assertJsonPath('data.0.id',$submission->id);
        Http::assertSent(fn(ClientRequest $request)=>$request->url()==='https://router.huggingface.co/v1/chat/completions'
            &&$request['model']==='Qwen/Qwen2.5-VL-7B-Instruct'
            &&str_starts_with($request['messages'][0]['content'][1]['image_url']['url'],'data:image/png;base64,'));
        $this->actingAs($user)->get(route('user.inspections.show',$submission))
            ->assertSuccessful()
            ->assertSeeText('Smartphone')
            ->assertSeeText(__('ui.inspection_condition_working'))
            ->assertSeeText('82%')
            ->assertSeeText(__('ui.ai_result_model'))
            ->assertSeeText('Hugging Face')
            ->assertSeeText('Qwen/Qwen2.5-VL-7B-Instruct')
            ->assertSeeText(__('ui.ai_suggested_points'))
            ->assertSeeText(__('ui.ai_recommendation_approve'));
        $this->assertStringContainsString('215.75', $this->get(route('user.inspections.show',$submission))->getContent());
        $this->assertStringContainsString(__('ui.ai_estimated_value_note'), $this->get(route('user.inspections.show',$submission))->getContent());
        $adminImageResponse=$this->actingAs($admin)->get(route('admin.inspection-images.show',$submission->images()->first()));
        $adminImageResponse->assertSuccessful()->assertHeader('Content-Type','image/png');
        $adminImageResponse->assertHeader('Cache-Control','max-age=86400, private');
        $adminImageResponse->assertHeader('Vary','Cookie');
        $this->assertSame($originalImageBytes,$adminImageResponse->getContent());
        $this->withHeaders(['If-None-Match'=>'"'.$submission->images()->first()->file_hash.'"'])
            ->get(route('admin.inspection-images.show',$submission->images()->first()))
            ->assertStatus(304);
    }

    public function test_non_device_image_is_not_saved_as_a_successful_ai_analysis(): void
    {
        Mail::fake();
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $admin=User::factory()->create(['role'=>'admin','is_active'=>true]);
        $category=$this->category();
        config()->set('services.huggingface.token','test-token');
        Http::fake(['router.huggingface.co/*'=>Http::response([
            'choices'=>[['message'=>['content'=>json_encode([
                'is_electronic_device'=>false,
                'detected_item'=>'Unknown',
                'confidence'=>0,
                'detected_condition'=>'unknown',
                'suggested_points'=>0,
                'recommendation'=>'review',
                'summary'=>'No electronic device is visible.',
            ])]]],
        ],200)]);

        $this->actingAs($user)->post(route('user.inspections.store'),[
            'category_id'=>$category->id,'title'=>'Unrelated image check','photos'=>[$this->smallPng()],
        ])->assertRedirect(route('inspect'))->assertSessionHas('warning', __('ui.ai_scan_error_ai_not_electronic_device'));

        $this->assertDatabaseCount('submissions',0);
        $this->assertDatabaseCount('submission_images',0);
        $this->assertDatabaseCount('ai_analyses',0);
        Mail::assertNothingSent();
        $this->actingAs($admin)->getJson('/api/admin/inspections')
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonCount(0, 'data.recent_inspections')
            ->assertJsonPath('data.stats.inspections', 0);
    }

    public function test_ai_configuration_is_checked_before_a_new_inspection_photo_is_saved(): void
    {
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $category=$this->category();
        config()->set('services.huggingface.token','');
        Http::fake();

        $this->actingAs($user)->post(route('user.inspections.store'),[
            'category_id'=>$category->id,
            'title'=>'Configuration check',
            'photos'=>[$this->smallPng()],
        ])->assertRedirect(route('inspect'))
            ->assertSessionHas('warning',__('ui.ai_scan_error_huggingface_configuration_error'));

        $this->assertDatabaseCount('submissions',0);
        $this->assertDatabaseCount('submission_images',0);
        Http::assertNothingSent();
    }

    public function test_gemini_configuration_is_checked_before_a_new_inspection_photo_is_saved(): void
    {
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $category=$this->category();
        config()->set('services.ai.provider','gemini');
        config()->set('services.gemini.key','');
        Http::fake();

        $this->actingAs($user)->post(route('user.inspections.store'),[
            'category_id'=>$category->id,
            'title'=>'Gemini configuration check',
            'photos'=>[$this->smallPng()],
        ])->assertRedirect(route('inspect'))
            ->assertSessionHas('warning',__('ui.ai_scan_error_gemini_configuration_error'));

        $this->assertDatabaseCount('submissions',0);
        $this->assertDatabaseCount('submission_images',0);
        Http::assertNothingSent();
    }

    public function test_gemini_model_error_is_shown_to_the_user_instead_of_a_generic_failure(): void
    {
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $category=$this->category();
        config()->set('services.ai.provider','gemini');
        config()->set('services.gemini.key','test-gemini-key');
        config()->set('services.gemini.model','gemini-3.5-flash-lite');
        Http::fake(['generativelanguage.googleapis.com/*'=>Http::response([
            'error'=>['message'=>'Model unavailable'],
        ],404)]);

        $this->actingAs($user)->post(route('user.inspections.store'),[
            'category_id'=>$category->id,
            'title'=>'Gemini model error check',
            'photos'=>[$this->smallPng()],
        ])->assertRedirect()
            ->assertSessionHas('warning',__('ui.ai_scan_error_gemini_model_unavailable'));

        $this->assertDatabaseHas('submissions',['title'=>'Gemini model error check','ai_error'=>'gemini_model_unavailable']);
        $this->assertDatabaseCount('ai_analyses',0);
    }

    public function test_paused_ai_scan_does_not_accept_or_send_uploaded_photos(): void
    {
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $category=$this->category();
        config()->set('services.ai.enabled', false);
        Http::fake();

        $this->actingAs($user)->post(route('user.inspections.store'),[
            'category_id'=>$category->id,'title'=>'Paused scan','photos'=>[$this->smallPng()],
        ])->assertRedirect(route('inspect'))
            ->assertSessionHas('warning',__('ui.ai_temporarily_disabled'));

        $this->assertDatabaseCount('submissions',0);
        $this->assertDatabaseCount('submission_images',0);
        Http::assertNothingSent();
    }

    public function test_paused_ai_studio_hides_photo_upload_controls(): void
    {
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        config()->set('services.ai.enabled', false);

        $response=$this->actingAs($user)->get(route('inspect'))
            ->assertSuccessful()
            ->assertSeeText(__('ui.ai_temporarily_disabled'))
            ->assertSee('id="inspection-form"', false)
            ->assertSee('id="photos"', false)
            ->assertSee('id="submit-scan"', false);
        $this->assertMatchesRegularExpression('/<input[^>]*id="photos"[^>]*disabled/', $response->getContent());
        $this->assertMatchesRegularExpression('/<button[^>]*id="submit-scan"[^>]*disabled/', $response->getContent());
    }

    public function test_non_authentic_device_image_is_discarded_without_sending_it_to_admin(): void
    {
        Mail::fake();
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        User::factory()->create(['role'=>'admin','is_active'=>true]);
        $category=$this->category();
        config()->set('services.huggingface.token','test-token');
        Http::fake(['router.huggingface.co/*'=>Http::response([
            'choices'=>[['message'=>['content'=>json_encode([
                'is_electronic_device'=>true,
                'is_authentic_device_photo'=>false,
                'detected_item'=>'Phone',
                'summary'=>'This appears to be a product listing image.',
            ])]]],
        ],200)]);

        $this->actingAs($user)->post(route('user.inspections.store'),[
            'category_id'=>$category->id,'title'=>'Fake photo check','photos'=>[$this->smallPng()],
        ])->assertRedirect(route('inspect'))
            ->assertSessionHas('warning',__('ui.ai_scan_error_ai_not_authentic_device_photo'));

        $this->assertDatabaseCount('submissions',0);
        $this->assertDatabaseCount('submission_images',0);
        $this->assertDatabaseCount('ai_analyses',0);
        Mail::assertNothingSent();
    }

    public function test_huggingface_unauthorized_response_does_not_create_an_ai_result(): void
    {
        Mail::fake();
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $category=$this->category();
        config()->set('services.huggingface.token','invalid-token');
        Http::fake([
            'router.huggingface.co/*'=>Http::response(['error'=>'Unauthorized'],401),
        ]);
        $image=$this->smallPng();

        $this->actingAs($user)->post(route('user.inspections.store'),[
            'category_id'=>$category->id,
            'title'=>'Vision capability check',
            'photos'=>[$image],
        ])->assertRedirect()->assertSessionHas('warning');

        $submission=Submission::firstOrFail();
        $this->assertSame('huggingface_unauthorized',$submission->ai_error);
        $this->assertSame('pending_ai',$submission->status);
        $this->assertCount(1,$submission->images);
        $this->assertDatabaseCount('ai_analyses',0);
        Mail::assertNothingSent();
        Http::assertSentCount(1);
    }

    public function test_huggingface_timeout_keeps_photos_and_displays_a_retryable_error(): void
    {
        Mail::fake();
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $category=$this->category();
        config()->set('services.huggingface.token','test-token');
        Http::fake(function () {
            throw new \Illuminate\Http\Client\ConnectionException('cURL error 28: Operation timed out');
        });
        $image=$this->smallPng();

        $this->actingAs($user)->post(route('user.inspections.store'),[
            'category_id'=>$category->id,
            'title'=>'Timeout recovery check',
            'photos'=>[$image],
        ])->assertRedirect()->assertSessionHas('warning');

        $submission=Submission::firstOrFail();
        $this->assertSame('ai_timeout',$submission->ai_error);
        $this->assertSame('pending_ai',$submission->status);
        $this->assertCount(1,$submission->images);
        $this->assertDatabaseCount('ai_analyses',0);
        $this->actingAs($user)->get(route('user.inspections.show',$submission))
            ->assertSee(__('ui.ai_scan_error_ai_timeout'));
    }

    public function test_failed_huggingface_scan_keeps_uploaded_inspection_private_until_device_is_verified(): void
    {
        Mail::fake();
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        User::factory()->create(['role'=>'admin','is_active'=>true]);
        $category=$this->category();
        config()->set('services.huggingface.token','test-token');
        Http::fake(['router.huggingface.co/*'=>Http::sequence()
            ->push(['error'=>'temporarily unavailable'],503)
            ->push(['error'=>'temporarily unavailable'],503)
            ->push(['error'=>'temporarily unavailable'],503)]);
        $image=$this->smallPng();

        $this->actingAs($user)->post(route('user.inspections.store'),[
            'category_id'=>$category->id,'title'=>'Retryable inspection','photos'=>[$image],
        ])->assertRedirect()->assertSessionHas('warning');

        $submission=Submission::firstOrFail();
        $this->assertSame('pending_ai',$submission->status);
        $this->assertNotEmpty($submission->ai_error);
        $this->assertCount(1,$submission->images);
        $this->assertDatabaseCount('ai_analyses',0);
        Mail::assertNothingSent();
        Http::assertSentCount(3);
    }

    public function test_successful_ai_retry_notifies_admin_and_keeps_the_image_accessible(): void
    {
        Mail::fake();
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $admin=User::factory()->create(['role'=>'admin','is_active'=>true]);
        $category=$this->category();
        $submission=Submission::create([
            'user_id'=>$user->id,
            'category_id'=>$category->id,
            'title'=>'Retry notification check',
            'status'=>'pending_admin',
            'ai_error'=>'ai_timeout',
        ]);
        $photo=$this->smallPng();
        $photoBytes=file_get_contents($photo->getRealPath());
        $submission->images()->create([
            'path'=>'blob://submission/'.$submission->id.'/0',
            'data'=>$photoBytes,
            'mime_type'=>'image/png',
            'file_size'=>strlen($photoBytes),
            'file_hash'=>hash('sha256',$photoBytes),
            'is_primary'=>true,
            'sort_order'=>0,
        ]);
        config()->set('services.huggingface.token','test-token');
        Http::fake(['router.huggingface.co/*'=>Http::response([
            'choices'=>[['message'=>['content'=>json_encode([
                'is_electronic_device'=>true,
                'is_authentic_device_photo'=>true,
                'detected_item'=>'Phone',
                'confidence'=>91,
                'detected_condition'=>'working',
                'suggested_points'=>100,
                'recommendation'=>'review',
                'summary'=>'An electronic device is visible.',
                'estimated_value_jod'=>140,
            ])]]],
        ],200)]);

        $this->actingAs($user)->post(route('user.inspections.retry',$submission))->assertRedirect();

        $this->assertDatabaseCount('ai_analyses',1);
        Mail::assertSent(NewInspectionMail::class,fn(NewInspectionMail $mail)=>$mail->hasTo($admin->email));
        $imageResponse=$this->actingAs($admin)->get(route('admin.inspection-images.show',$submission->images()->first()));
        $imageResponse->assertSuccessful()->assertHeader('Content-Type','image/png');
        $this->assertSame($photoBytes,$imageResponse->getContent());
    }

    public function test_inspection_image_over_64_kilobytes_is_stored_without_truncation(): void
    {
        Mail::fake();
        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $category=$this->category();
        config()->set('services.huggingface.token','test-token');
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

    private function smallPng(): UploadedFile
    {
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC');

        return UploadedFile::fake()->createWithContent('device.png', $bytes);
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
