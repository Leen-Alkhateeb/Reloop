<?php
namespace App\Http\Controllers;

use App\Models\{AuditLog,Conversation,Friendship,Message,Order,Product,ProductImage,Reward,SaleFinancialRecord,Submission,SubmissionImage,User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use App\Services\ImageAnalysisException;
use App\Services\ImageAnalysisService;
use App\Mail\NewInspectionMail;
use App\Models\CommunityPost;
use App\Models\CommunityComment;
use App\Models\ProductComment;
use App\Models\CommunityReport;
use Illuminate\Support\Facades\Log;

class UserFeatureController extends Controller
{
    public function __construct(private readonly ImageAnalysisService $imageAnalysisService)
    {
    }

    public function communityPostStore(Request $r)
    {
        $d=$r->validate([
            'body'=>'required|string|max:2000',
            'service'=>'required|in:inspection,marketplace,dropoff,rewards',
            'rating'=>'required|integer|between:1,5',
            'product_id'=>'nullable|exists:products,id',
            'image'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
        if (!empty($d['product_id'])) abort_unless(Order::where('user_id',auth()->id())->where('product_id',$d['product_id'])->where('status','completed')->exists(),403);
        $path=$r->hasFile('image')?$r->file('image')->store('community','public'):null;
        CommunityPost::create(['user_id'=>auth()->id(),'product_id'=>$d['product_id']??null,'body'=>$d['body'],'service'=>$d['service'],'rating'=>$d['rating'],'image_path'=>$path]);
        return back()->with('status',__('ui.post_published'));
    }

    public function communityCommentStore(Request $r,CommunityPost $post)
    {
        $d=$r->validate(['body'=>'required|string|max:1000','parent_comment_id'=>'nullable|integer|exists:community_comments,id']);
        if(isset($d['parent_comment_id'])) abort_unless(CommunityComment::whereKey($d['parent_comment_id'])->where('community_post_id',$post->id)->exists(),422,__('ui.comment_reply_mismatch'));
        $comment = CommunityComment::create(['community_post_id'=>$post->id,'user_id'=>auth()->id(),'parent_comment_id'=>$d['parent_comment_id']??null,'body'=>$d['body']]);
        if ($r->expectsJson()) {
            $comment->load('user.profile');
            $photo = $comment->user->profile?->profile_image;
            $avatar = $photo ? (filter_var($photo, FILTER_VALIDATE_URL) ? $photo : (str_starts_with($photo, 'images/') ? asset($photo) : asset('storage/'.$photo))) : null;
            return response()->json(['message'=>__('ui.comment_added'),'comment'=>[
                'name'=>$comment->user->display_name,
                'profile_url'=>route('community.member',$comment->user),
                'avatar_url'=>$avatar,
                'initial'=>mb_strtoupper(mb_substr($comment->user->display_name,0,1)),
                'body'=>$comment->body,
                'time'=>$comment->created_at->diffForHumans(),
                'comments_count_label'=>__('ui.comments', ['count'=>$post->comments()->count()]),
            ]], 201);
        }
        return back()->with('status',__('ui.comment_added'));
    }

    public function communityPostLike(CommunityPost $post)
    {
        $like=$post->likes()->where('users.id',auth()->id());
        $like->exists() ? $like->detach(auth()->id()) : $post->likes()->attach(auth()->id());
        return back()->with('status',__('ui.reaction_updated'));
    }

    public function communityPostReport(Request $request,CommunityPost $post)
    {
        $data=$request->validate(['reason'=>'required|string|max:500']);
        CommunityReport::firstOrCreate(['reporter_id'=>auth()->id(),'reportable_type'=>CommunityPost::class,'reportable_id'=>$post->id],['reason'=>$data['reason']]);
        return back()->with('status',__('ui.report_received'));
    }

    public function productCommentStore(Request $request,Product $product)
    {
        abort_if($product->status==='draft',404);
        $data=$request->validate(['body'=>'required|string|max:1000','parent_comment_id'=>'nullable|integer|exists:product_comments,id']);
        if(isset($data['parent_comment_id'])) abort_unless(ProductComment::whereKey($data['parent_comment_id'])->where('product_id',$product->id)->exists(),422,__('ui.comment_reply_mismatch'));
        ProductComment::create(['product_id'=>$product->id,'user_id'=>auth()->id(),'parent_comment_id'=>$data['parent_comment_id']??null,'body'=>$data['body']]);
        return back()->with('status',__('ui.comment_added'));
    }

    public function productReport(Request $request,Product $product)
    {
        abort_if($product->status==='draft',404);
        $data=$request->validate(['reason'=>'required|string|max:500']);
        CommunityReport::firstOrCreate(['reporter_id'=>auth()->id(),'reportable_type'=>Product::class,'reportable_id'=>$product->id],['reason'=>$data['reason']]);
        return back()->with('status',__('ui.report_received'));
    }
    public function dashboard()
    {
        $u=auth()->user();
        return view('pages.dashboard',['profile'=>$u->profile,'submissions'=>$u->submissions()->latest()->take(5)->get(),'orders'=>$u->orders()->latest()->take(5)->get()]);
    }

    public function profileEdit() { return view('pages.profile',['profile'=>auth()->user()->profile]); }
    public function profileUpdate(Request $r)
    {
        $d=$r->validate(['name'=>'required|string|max:255','phone'=>'nullable|string|max:20','city'=>'nullable|string|max:100','address'=>'nullable|string|max:255','bio'=>'nullable|string|max:2000','photo'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:5120','share_purchase_activity'=>'nullable|boolean','locale'=>'nullable|in:en,ar','theme'=>'nullable|in:light,dark']);
        if($r->hasFile('photo')) {
            $storedImage=$r->file('photo')->store('profiles','public');
            if($storedImage===false) return back()->withErrors(['photo'=>__('ui.profile_photo_upload_failed')])->withInput();
            $d['profile_image']=$storedImage;
        }
        $u=auth()->user(); $u->update(['name'=>$d['name']]);
        $u->profile()->update([
            ...array_intersect_key($d,array_flip(['phone','city','address','bio','profile_image','share_purchase_activity','locale','theme'])),
            'share_purchase_activity'=>(bool)($d['share_purchase_activity']??false),
        ]);
        $u->unsetRelation('profile');
        if(isset($d['locale'])) $r->session()->put('locale',$d['locale']);
        if(isset($d['theme'])) $r->session()->put('theme',$d['theme']);
        return back()->with('status',__('ui.profile_updated'));
    }

    public function inspectionStore(Request $r)
    {
        if (! config('services.ai.enabled')) {
            return redirect()->route('inspect')->with('warning', __('ui.ai_temporarily_disabled'));
        }
        if (($configurationError = $this->imageAnalysisService->configurationErrorReason()) !== null) {
            return redirect()->route('inspect')->withInput($r->except('photos'))
                ->with('warning', __('ui.ai_scan_error_'.$configurationError));
        }

        $data=$r->validate([
            'category_id'=>'required|exists:categories,id','collection_point_id'=>'nullable|exists:collection_points,id',
            'title'=>'required|string|max:255','device_type'=>'nullable|string|max:100','brand'=>'nullable|string|max:100','model'=>'nullable|string|max:100','description'=>'nullable|string|max:4000',
            'photos'=>'required|array|min:1|max:6','photos.*'=>[
                'required','image','mimes:jpg,jpeg,png,webp','max:5120',
                function (string $attribute, mixed $file, \Closure $fail): void {
                    if (! in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) {
                        $fail(__('ui.ai_invalid_image'));
                    }
                },
            ],
        ]);
        $submission=DB::transaction(function() use($r,$data){
            $s=Submission::create(['user_id'=>auth()->id(),'category_id'=>$data['category_id'],'collection_point_id'=>$data['collection_point_id']??null,'title'=>$data['title'],'description'=>$data['description']??null,'device_type'=>$data['device_type']??null,'brand'=>$data['brand']??null,'model'=>$data['model']??null,'status'=>'pending_ai']);
            foreach($r->file('photos') as $i=>$file){
                $bytes=file_get_contents($file->getRealPath());
                SubmissionImage::create(['submission_id'=>$s->id,'path'=>'blob://submission/'.$s->id.'/'.$i,'data'=>$bytes,'mime_type'=>$file->getMimeType(),'file_size'=>$file->getSize(),'file_hash'=>hash('sha256',$bytes),'is_primary'=>$i===0,'sort_order'=>$i]);
            }
            return $s;
        });

        $this->analyzeInspection($submission);
        $submission->refresh();
        if ($redirect = $this->discardRejectedInspection($submission)) {
            return $redirect;
        }
        if ($submission->ai_error === null && $submission->aiAnalyses()->exists()) {
            $this->notifyAdminsOfInspection($submission);
        }
        return redirect()->route('user.inspections.show',$submission)->with(
            $submission->ai_error?'warning':'status',
            $submission->ai_error?$this->inspectionAnalysisMessage($submission->ai_error):__('ui.ai_scan_success')
        );
    }

    public function inspectionRetry(Submission $submission)
    {
        abort_unless($submission->user_id===auth()->id(),403);
        if (! config('services.ai.enabled')) {
            return back()->with('warning', __('ui.ai_temporarily_disabled'));
        }
        abort_unless($submission->ai_error && !$submission->aiAnalyses()->exists() && $submission->images()->exists(),422,__('ui.ai_retry_unavailable'));
        if (($configurationError = $this->imageAnalysisService->configurationErrorReason()) !== null) {
            return back()->with('warning', __('ui.ai_scan_error_'.$configurationError));
        }

        $submission->update(['status'=>'pending_ai','ai_error'=>null]);
        $this->analyzeInspection($submission);
        $submission->refresh();
        if ($redirect = $this->discardRejectedInspection($submission)) {
            return $redirect;
        }
        if ($submission->ai_error === null && $submission->aiAnalyses()->exists()) {
            $this->notifyAdminsOfInspection($submission);
        }

        return redirect()->route('user.inspections.show',$submission)->with(
            $submission->ai_error?'warning':'status',
            $submission->ai_error?$this->inspectionAnalysisMessage($submission->ai_error):__('ui.ai_scan_success')
        );
    }

    public function inspectionDestroy(Submission $submission)
    {
        DB::transaction(function () use ($submission): void {
            $lockedSubmission = Submission::query()
                ->whereKey($submission->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $lockedSubmission->user_id === auth()->id()
                    && $lockedSubmission->canBeDeletedByOwner(),
                403
            );

            $lockedSubmission->delete();
        });

        return redirect()->route('user.inspections')->with('status', __('ui.inspection_deleted'));
    }

    private function inspectionAnalysisMessage(string $error): string
    {
        $translationKey = 'ui.ai_scan_error_'.$error;

        return trans()->has($translationKey) ? __($translationKey) : __('ui.ai_scan_failed');
    }

    private function analyzeInspection(Submission $submission): void
    {
        try {
            $images=$submission->images->map(fn (SubmissionImage $image): array => [
                'data' => $image->data,
                'mime_type' => $image->mime_type,
            ])->all();
            $context=array_filter([
                'Title'=>$submission->title,
                'Device type'=>$submission->device_type,
                'Brand'=>$submission->brand,
                'Model'=>$submission->model,
                'User notes'=>$submission->description,
            ],fn($value)=>is_string($value)&&trim($value)!=='');
            $analysis=$this->imageAnalysisService->analyze($images, $context);
            $submission->aiAnalyses()->create([
                'detected_item'=>$analysis['detected_item'],
                'confidence'=>$analysis['confidence'],
                'detected_condition'=>$analysis['detected_condition'],
                'suggested_points'=>$analysis['suggested_points'],
                'recommendation'=>$analysis['recommendation'],
                'summary'=>$analysis['summary'],
                'raw_response'=>$analysis['raw_response'],
                'model'=>$analysis['model'],
                'provider'=>$analysis['provider'],
            ]);
            $submission->update([
                'device_type'=>$analysis['detected_item'] !== 'Unknown' ? $analysis['detected_item'] : $submission->device_type,
                'condition'=>$analysis['detected_condition'],
                'estimated_value'=>$analysis['estimated_value'],
                'inspection_time'=>now(),
                'status'=>'pending_admin',
                'ai_error'=>null,
            ]);
        } catch (ImageAnalysisException $exception) {
            $errorCode=$exception->reason;
            Log::warning('AI image analysis failed.', ['submission_id'=>$submission->id,'error_code'=>$errorCode]);
            $submission->update(['status'=>'pending_ai','ai_error'=>$errorCode]);
        } catch (\Throwable $exception) {
            Log::error('AI image analysis failed unexpectedly.', ['submission_id'=>$submission->id,'error_code'=>'ai_service_error']);
            $submission->update(['status'=>'pending_ai','ai_error'=>'ai_service_error']);
        }
    }

    private function notifyAdminsOfInspection(Submission $submission): void
    {
        $recipients=User::query()->where('role','admin')->where('is_active',true)->whereNotNull('email')->pluck('email')->all();
        if(filled(config('services.admin_email'))) $recipients[] = config('services.admin_email');
        foreach(array_unique($recipients) as $email) Mail::to($email)->send(new NewInspectionMail($submission));
    }

    private function discardRejectedInspection(Submission $submission): ?\Illuminate\Http\RedirectResponse
    {
        $messages = [
            'ai_not_electronic_device' => 'ui.ai_scan_error_ai_not_electronic_device',
            'ai_not_authentic_device_photo' => 'ui.ai_scan_error_ai_not_authentic_device_photo',
        ];
        $translation = $messages[$submission->ai_error] ?? null;
        if ($translation === null) {
            return null;
        }

        $submission->images()->delete();
        $submission->delete();

        return redirect()->route('inspect')->with('warning', __($translation));
    }

    public function inspections() { return view('pages.inspections',['items'=>auth()->user()->submissions()->latest()->with('images','aiAnalysis')->paginate(12)]); }
    public function inspectionShow(Submission $submission)
    {
        abort_unless(auth()->user()->isAdmin()||$submission->user_id===auth()->id(),403);
        abort_if(auth()->user()->isAdmin() && ! $submission->aiAnalyses()->exists(), 404);
        $submission->load(['images','aiAnalysis','category','collectionPoint']);
        return view('pages.inspection-show',['submission'=>$submission]);
    }
    public function inspectionImage(SubmissionImage $image)
    {
        abort_unless(auth()->user()->isAdmin()||$image->submission->user_id===auth()->id(),403);
        abort_if(auth()->user()->isAdmin() && ! $image->submission->aiAnalyses()->exists(), 404);
        $data=$image->data; if($data===null||strlen($data)<1) abort(404);
        $response = response($data)
            ->header('Content-Type',$image->mime_type)
            ->header('X-Content-Type-Options','nosniff')
            ->header('Vary','Cookie')
            ->setPrivate()
            ->setMaxAge(86400)
            ->setEtag($image->file_hash ?: hash('sha256',$data))
            ->setLastModified($image->updated_at ?? $image->created_at);
        $response->isNotModified(request());

        return $response;
    }

    public function orderStore(Request $r,Product $product)
    {
        abort_if($product->seller_id===auth()->id(),422,__('ui.cannot_buy_own_listing'));
        $d=$r->validate([
            'shipping_address'=>'required|string|max:255',
            'governorate'=>'required|in:amman,zarqa,irbid,balqa',
            'agreed_price'=>'prohibited',
            'phone'=>'required|string|min:7|max:30',
        ],['agreed_price.prohibited'=>__('ui.order_price_fixed')]);
        $user=auth()->user();
        $order=DB::transaction(function() use($product,$d,$user){
            $locked=Product::whereKey($product->id)->lockForUpdate()->first();
            abort_if($locked->stock<1||$locked->status!=='available',422,__('ui.listing_unavailable'));
            $user->profile()->lockForUpdate()->first();
            $order=$this->createPendingOrder($locked,$user,(float)$locked->price,$d['shipping_address'],$d['governorate'],$d['phone']);
            $this->notifyAdminsOfMarketplaceOrders([$order],$user);
            return $order;
        });
        return redirect()->route('user.orders.show',$order);
    }

    public function cart()
    {
        $cart=(array)session('shopping_cart',[]);
        $ids=array_values(array_unique(array_filter(array_map('intval',array_keys($cart)),fn(int $id): bool => $id > 0)));
        $products=Product::query()->whereIn('id',$ids)->with(['images','seller'])->get();
        $existingIds=$products->modelKeys();
        $missingIds=array_diff($ids,$existingIds);
        if ($missingIds) {
            foreach ($missingIds as $id) unset($cart[$id],$cart[(string)$id]);
            session()->put('shopping_cart',$cart);
        }

        return view('pages.cart',[
            'products'=>$products,
            'availableDiscounts'=>auth()->user()->profile?->availableDeviceDiscountCount() ?? 0,
            'availableRewardDiscountPercent'=>auth()->user()->profile?->availableDeviceRewardDiscountPercent() ?? 0,
        ]);
    }

    public function cartStore(Request $request,Product $product)
    {
        abort_if($product->seller_id===auth()->id(),422,__('ui.cannot_buy_own_listing'));
        abort_if($product->stock<1||$product->status!=='available',422,__('ui.listing_unavailable'));

        $cart=(array)$request->session()->get('shopping_cart',[]);
        $cart[(string)$product->id]=true;
        $request->session()->put('shopping_cart',$cart);

        return redirect()->route('user.cart')->with('status',__('ui.cart_added'));
    }

    public function cartDestroy(Request $request,Product $product)
    {
        $cart=(array)$request->session()->get('shopping_cart',[]);
        unset($cart[$product->id],$cart[(string)$product->id]);
        $request->session()->put('shopping_cart',$cart);

        return redirect()->route('user.cart')->with('status',__('ui.cart_removed'));
    }

    public function cartCheckout(Request $request)
    {
        $cart=(array)$request->session()->get('shopping_cart',[]);
        $productIds=array_values(array_unique(array_filter(array_map('intval',array_keys($cart)),fn(int $id): bool => $id > 0)));
        if (!$productIds) {
            return redirect()->route('user.cart')->withErrors(['cart'=>__('ui.cart_empty_message')]);
        }

        $rules=[
            'shipping_address'=>'required|string|max:255',
            'governorate'=>'required|in:amman,zarqa,irbid,balqa',
            'phone'=>'required|string|min:7|max:30',
            'agreed_prices'=>'prohibited',
        ];
        $data=$request->validate($rules,['agreed_prices.prohibited'=>__('ui.order_price_fixed')]);
        $user=auth()->user();

        DB::transaction(function() use($productIds,$data,$user): array {
            $user->profile()->lockForUpdate()->first();
            $createdOrders=[];
            foreach ($productIds as $productId) {
                $locked=Product::query()->whereKey($productId)->lockForUpdate()->first();
                if (!$locked||$locked->stock<1||$locked->status!=='available') {
                    throw ValidationException::withMessages(['cart'=>__('ui.cart_item_unavailable')]);
                }
                if ($locked->seller_id===$user->id) {
                    throw ValidationException::withMessages(['cart'=>__('ui.cannot_buy_own_listing')]);
                }

                $createdOrders[]=$this->createPendingOrder($locked,$user,(float)$locked->price,$data['shipping_address'],$data['governorate'],$data['phone']);
            }

            $this->notifyAdminsOfMarketplaceOrders($createdOrders,$user);

            return $createdOrders;
        });

        $request->session()->forget('shopping_cart');

        return redirect()->route('user.orders')->with('status',__('ui.cart_order_sent'));
    }

    private function createPendingOrder(Product $product,User $user,float $agreedPrice,string $shippingAddress,string $governorate,?string $buyerPhone): Order
    {
        $discountSubmission=Submission::query()
            ->where('user_id',$user->id)
            ->where('status','completed')
            ->where('points_awarded','>=',100)
            ->whereDoesntHave('discountOrder',fn($query)=>$query->where('status','!=','cancelled'))
            ->orderBy('received_at')
            ->lockForUpdate()
            ->first();
        $rewardDiscountTransaction=$user->pointTransactions()
            ->select('point_transactions.*')
            ->join('rewards','point_transactions.reference_id','=','rewards.id')
            ->where('point_transactions.type','redeemed')
            ->where('point_transactions.reference_type',Reward::class)
            ->where('rewards.benefit_type','device_discount')
            ->whereNotNull('rewards.discount_percent')
            ->whereDoesntHave('rewardDiscountOrder',fn($query)=>$query->where('status','!=','cancelled'))
            ->with('reference')
            ->orderByDesc('rewards.discount_percent')
            ->orderBy('point_transactions.id')
            ->lockForUpdate()
            ->first();
        $rewardDiscountPercent=(int)($rewardDiscountTransaction?->reference?->discount_percent ?? 0);
        $dropoffDiscountPercent=$discountSubmission ? 10 : 0;
        $useRewardDiscount=$rewardDiscountTransaction && $rewardDiscountPercent >= $dropoffDiscountPercent;
        $discountPercent=$useRewardDiscount ? $rewardDiscountPercent : $dropoffDiscountPercent;
        $discountAmount=round($agreedPrice*$discountPercent/100,2);

        return Order::create([
            'order_number'=>'RL-'.Str::upper(Str::random(10)),
            'user_id'=>$user->id,
            'seller_id'=>$product->seller_id,
            'product_id'=>$product->id,
            'quantity'=>1,
            'unit_price'=>$agreedPrice,
            'discount_percent'=>$discountPercent,
            'discount_submission_id'=>$useRewardDiscount ? null : $discountSubmission?->id,
            'reward_discount_transaction_id'=>$useRewardDiscount ? $rewardDiscountTransaction->id : null,
            'points_used'=>0,
            'total'=>round($agreedPrice-$discountAmount,2),
            'status'=>'pending',
            'shipping_address'=>$shippingAddress,
            'governorate'=>$governorate,
            'buyer_phone'=>$buyerPhone,
        ]);
    }

    private function notifyAdminsOfMarketplaceOrders(array $orders,User $buyer): void
    {
        $admins=User::query()->where('role','admin')->where('is_active',true)->with('profile')->get();
        foreach ($orders as $order) {
            $product=$order->product()->firstOrFail();
            foreach ($admins as $admin) {
                $locale=in_array($admin->profile?->locale,['ar','en'],true) ? $admin->profile->locale : 'en';
                $productName=$locale==='ar' ? ($product->name_ar ?: $product->name_en) : ($product->name_en ?: $product->name_ar);
                $admin->notifications()->create([
                    'id'=>(string)Str::uuid(),
                    'type'=>'marketplace_order',
                    'data'=>[
                        'title'=>__('ui.marketplace_order_notification_title',[],$locale),
                        'body'=>__('ui.marketplace_order_notification_body',['buyer'=>$buyer->name,'product'=>$productName],$locale),
                        'url'=>route('admin.orders'),
                        'order_id'=>$order->id,
                        'order_number'=>$order->order_number,
                    ],
                ]);
            }
        }
    }

    public function orders(){ $u=auth()->user(); return view('pages.orders',['orders'=>Order::where(fn($q)=>$q->where('user_id',$u->id)->orWhere('seller_id',$u->id))->latest()->with(['product','user','product.seller'])->paginate(12)]); }
    public function orderShow(Order $order){ abort_unless(auth()->user()->isAdmin()||$order->user_id===auth()->id()||$order->seller_id===auth()->id(),403); return view('pages.order-show',['order'=>$order->load(['product','user','product.seller'])]); }
    public function orderDestroy(Order $order)
    {
        abort_unless($order->user_id===auth()->id(),403);

        DB::transaction(function() use($order): void {
            $locked=Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->status!=='pending'||$locked->approved_at,422,__('ui.order_delete_not_allowed'));

            DB::table('notifications')
                ->where('type','marketplace_order')
                ->where('data->order_id',$locked->id)
                ->delete();

            $locked->delete();
        });

        return redirect()->route('user.orders')->with('status',__('ui.order_deleted'));
    }

    public function orderStatus(Request $r,Order $order)
    {
        abort_unless(auth()->user()->isAdmin()||$order->seller_id===auth()->id(),403);
        $d=$r->validate(['status'=>'required|in:pending,paid,completed,cancelled']);
        DB::transaction(function()use($d,$order){
            $locked=Order::whereKey($order->id)->lockForUpdate()->first();
            $allowed=[
                'pending'=>$locked->approved_at ? ['paid','cancelled'] : ['cancelled'],
                'paid'=>['completed','cancelled'],
                'completed'=>[],
                'cancelled'=>[],
            ];
            abort_unless(in_array($d['status'],$allowed[$locked->status]??[],true),422,__('ui.invalid_order_transition'));
            $locked->update([
                'status'=>$d['status'],
                'discount_submission_id'=>$d['status']==='cancelled' ? null : $locked->discount_submission_id,
                'reward_discount_transaction_id'=>$d['status']==='cancelled' ? null : $locked->reward_discount_transaction_id,
            ]);
            if($d['status']==='completed') {
                $sale=(float)$locked->total; $rate=(float)(\Illuminate\Support\Facades\DB::table('platform_settings')->where('key','commission_rate')->value('value') ?? 20); $commission=round($sale*$rate/100,2); $net=round($sale-$commission,2);
                $record=SaleFinancialRecord::firstOrCreate(['order_id'=>$locked->id],['seller_id'=>$locked->seller_id,'sale_amount'=>$sale,'commission_amount'=>$commission,'seller_net_amount'=>$net,'commission_rate'=>$rate,'completed_at'=>now()]);
                $locked->product()->update(['stock'=>0,'status'=>'sold_out']);
            }
        });
        return back()->with('status',__('ui.order_status_updated'));
    }

    public function wallet(){ $u=auth()->user(); return view('pages.wallet',['profile'=>$u->profile,'transactions'=>$u->pointTransactions()->latest()->paginate(15,['*'],'transactions_page'),'rewards'=>Reward::active()->latest()->paginate(12,['*'],'rewards_page'),'rewardProgress'=>Reward::pointsProgress((int)($u->profile?->points_balance ?? 0))]); }
    public function rewardRedeem(Request $request, Reward $reward)
    {
        $validated = $request->validate(['request_key' => ['required', 'uuid']]);
        $user = $request->user();

        $redemption = DB::transaction(function () use ($reward, $user, $validated): array {
            $profile = $user->profile()->lockForUpdate()->firstOrFail();
            $duplicate = $user->pointTransactions()->where('request_key', $validated['request_key'])->first();
            if ($duplicate) {
                if ($duplicate->reference_type !== Reward::class || (int) $duplicate->reference_id !== (int) $reward->id) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['redeem' => __('ui.reward_unavailable')]);
                }
                $duplicateTier = [
                    'membership_bronze' => 'bronze',
                    'membership_silver' => 'silver',
                    'membership_gold' => 'gold',
                ][$reward->benefit_type] ?? null;
                return ['code' => $duplicate->reward_code, 'membership_tier' => $duplicateTier];
            }

            $lockedReward = Reward::query()->whereKey($reward->id)->lockForUpdate()->firstOrFail();
            if (!$lockedReward->is_active || (int) $lockedReward->points_cost < 1) {
                throw \Illuminate\Validation\ValidationException::withMessages(['redeem' => __('ui.reward_unavailable')]);
            }
            if ($lockedReward->stock !== null && $lockedReward->stock < 1) {
                throw \Illuminate\Validation\ValidationException::withMessages(['redeem' => __('ui.reward_out_of_stock')]);
            }
            if ($profile->points_balance < $lockedReward->points_cost) {
                throw \Illuminate\Validation\ValidationException::withMessages(['redeem' => __('ui.insufficient_points')]);
            }

            $membershipTier = [
                'membership_bronze' => 'bronze',
                'membership_silver' => 'silver',
                'membership_gold' => 'gold',
            ][$lockedReward->benefit_type] ?? null;
            if ($membershipTier) {
                $tierRanks = ['bronze' => 1, 'silver' => 2, 'gold' => 3];
                if (($tierRanks[$profile->membership_tier] ?? 0) >= $tierRanks[$membershipTier]) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['redeem' => __('ui.membership_tier_already_reached')]);
                }
            }

            $profile->points_balance -= $lockedReward->points_cost;
            if ($membershipTier) {
                $profile->membership_tier = $membershipTier;
            }
            $profile->save();
            if ($lockedReward->stock !== null) {
                $lockedReward->stock -= 1;
                $lockedReward->save();
            }

            $rewardCode = $lockedReward->benefit_type === 'repair_discount'
                ? 'RL-REP-'.Str::upper(Str::random(10))
                : null;
            $user->pointTransactions()->create([
                'type' => 'redeemed',
                'points' => -$lockedReward->points_cost,
                'balance_after' => $profile->points_balance,
                'reference_type' => Reward::class,
                'reference_id' => $lockedReward->id,
                'request_key' => $validated['request_key'],
                'reward_code' => $rewardCode,
                'description' => 'Redeemed '.$lockedReward->name,
            ]);
            return ['code' => $rewardCode, 'membership_tier' => $membershipTier];
        }, 3);

        if ($redemption['code']) {
            return back()->with('status', __('ui.repair_reward_redeemed', ['code' => $redemption['code']]));
        }
        if ($redemption['membership_tier']) {
            return back()->with('status', __('ui.membership_reward_redeemed', [
                'tier' => __('ui.membership_'.$redemption['membership_tier']),
            ]));
        }
        if ($reward->benefit_type === 'device_discount') {
            return back()->with('status', __('ui.device_reward_redeemed', ['percent' => $reward->discount_percent]));
        }
        return back()->with('status', __('ui.reward_redeemed'));
    }

    public function sendFriend(Request $r)
    {
        $d=$r->validate(['recipient_id'=>'required|exists:users,id']);
        abort_unless(\App\Models\User::whereKey($d['recipient_id'])->where('role','user')->where('is_active',true)->exists(),404);
        abort_if($d['recipient_id']==auth()->id(),422,__('ui.cannot_friend_self'));
        $exists=Friendship::where(fn($q)=>$q->where('requester_id',auth()->id())->where('recipient_id',$d['recipient_id'])->orWhere(fn($x)=>$x->where('requester_id',$d['recipient_id'])->where('recipient_id',auth()->id())))->first();
        abort_if($exists && in_array($exists->status,['pending','accepted'],true),422,__('ui.friend_request_exists'));
        if ($exists) { $exists->update(['requester_id'=>auth()->id(),'recipient_id'=>$d['recipient_id'],'status'=>'pending']); $f=$exists; }
        else $f=Friendship::create(['requester_id'=>auth()->id(),'recipient_id'=>$d['recipient_id'],'status'=>'pending']);
        $firstId = min(auth()->id(), (int) $d['recipient_id']);
        $secondId = max(auth()->id(), (int) $d['recipient_id']);
        Conversation::firstOrCreate(['user_one_id' => $firstId, 'user_two_id' => $secondId]);
        \App\Models\User::find($d['recipient_id'])->notify(new \App\Notifications\FriendRequestNotification($f));
        return back()->with('status',__('ui.friend_request_sent'));
    }
    public function friendshipUpdate(Request $r,Friendship $friendship)
    {
        $d=$r->validate(['action'=>'required|in:accept,reject,cancel']);
        if($d['action']==='cancel') abort_unless($friendship->requester_id===auth()->id()&&$friendship->status==='pending',403);
        else abort_unless($friendship->recipient_id===auth()->id()&&$friendship->status==='pending',403);
        $friendship->update(['status'=>$d['action']==='accept'?'accepted':($d['action']==='reject'?'rejected':'cancelled')]);
        if($friendship->status==='accepted') { $a=min($friendship->requester_id,$friendship->recipient_id); $b=max(...[$friendship->requester_id,$friendship->recipient_id]); Conversation::firstOrCreate(['user_one_id'=>$a,'user_two_id'=>$b]); $friendship->requester->notify(new \App\Notifications\FriendAcceptedNotification($friendship)); }
        return back()->with('status',__('ui.friend_request_updated'));
    }
    public function conversations()
    {
        $u=auth()->id();
        $conversations=Conversation::where(fn($q)=>$q->where('user_one_id',$u)->orWhere('user_two_id',$u))
            ->whereExists(function($query){ $query->selectRaw('1')->from('friendships')->whereIn('status',['pending','accepted'])->where(function($pair){ $pair->whereColumn('requester_id','conversations.user_one_id')->whereColumn('recipient_id','conversations.user_two_id')->orWhere(fn($reverse)=>$reverse->whereColumn('requester_id','conversations.user_two_id')->whereColumn('recipient_id','conversations.user_one_id')); }); })
            ->with(['userOne.profile','userTwo.profile','latestMessage.sender'])
            ->withCount(['messages as unread_count' => fn ($messages) => $messages->whereNull('read_at')->where('sender_id', '!=', $u)])
            ->orderByDesc('updated_at')->paginate(15);
        return view('pages.conversations',['conversations'=>$conversations]);
    }
    public function startCommunityConversation(\App\Models\User $user)
    {
        abort_unless($user->is_active && $user->role === 'user', 404);
        abort_if($user->id === auth()->id(), 422);
        abort_unless(Friendship::whereIn('status',['pending','accepted'])->where(fn($q)=>$q->where(fn($x)=>$x->where('requester_id',auth()->id())->where('recipient_id',$user->id))->orWhere(fn($x)=>$x->where('requester_id',$user->id)->where('recipient_id',auth()->id())))->exists(),403);

        $conversation = Conversation::firstOrCreate([
            'user_one_id' => min(auth()->id(), $user->id),
            'user_two_id' => max(auth()->id(), $user->id),
        ]);

        return redirect()->route('user.conversations.show', $conversation);
    }
    public function conversationShow(Conversation $conversation)
    {
        abort_unless($this->canAccessConversation($conversation),403);
        $conversation->load(['messages.sender','userOne','userTwo']);
        $conversation->messages()->whereNull('read_at')->where('sender_id','!=',auth()->id())->update(['read_at'=>now()]);
        return view('pages.conversation-show',['conversation'=>$conversation]);
    }
    public function messageStore(Request $r,Conversation $conversation)
    {
        abort_unless($this->isConversationParticipant($conversation),403);
        abort_unless($this->canAccessConversation($conversation),403);
        $d=$r->validate(['body'=>'required|string|max:2000']);
        if ($this->isOffPlatformContact($d['body'])) {
            $conversation->messages()->create(['sender_id'=>auth()->id(),'body'=>$d['body'],'is_violation'=>true,'violation_reason'=>'off_platform_contact']);
            foreach (\App\Models\User::where('role','admin')->where('is_active',true)->get() as $admin) $admin->notify(new \App\Notifications\ConversationViolationNotification($conversation,auth()->user()));
            return back()->withErrors(['body'=>'التواصل والدفع يتم داخل الموقع فقط']);
        }
        $sentMessage = $conversation->messages()->create(['sender_id'=>auth()->id(),'body'=>$d['body']]);
        $conversation->touch();
        $recipient = $conversation->user_one_id === auth()->id() ? $conversation->userTwo : $conversation->userOne;
        $recipient->notify(new \App\Notifications\CommunityMessageReceivedNotification($conversation, auth()->user(), $sentMessage));
        return back();
    }
    private function isOffPlatformContact(string $body): bool
    {
        $text=mb_strtolower($body);
        return preg_match('/(?:\+?\d[\d\s().-]{6,}\d)|(?:https?:\/\/|www\.)|(?:\b[\w.+-]+@[\w.-]+\.[a-z]{2,}\b)|(?:@[\w.]{2,})|(?:whatsapp|wa\.me|telegram|t\.me|instagram|facebook|snapchat|tiktok|واتساب|تلغرام|تيليجرام|انستغرام|فيسبوك|سناب)|(?:كلمني\s*خاص|راسلني\s*خاص|تواصل\s*خاص|ببعتلك\s*كاش|ابعث\s*كاش|الدفع\s*خارج|شراء\s*مباشر|message\s*me\s*privately|send\s*cash|pay\s*outside)/iu',$text)===1;
    }
    private function isConversationParticipant(Conversation $conversation): bool
    {
        return in_array(auth()->id(),[$conversation->user_one_id,$conversation->user_two_id],true);
    }
    private function canAccessConversation(Conversation $conversation): bool
    {
        return $this->isConversationParticipant($conversation) && Friendship::whereIn('status',['pending','accepted'])->where(fn($q)=>$q->where(fn($x)=>$x->where('requester_id',$conversation->user_one_id)->where('recipient_id',$conversation->user_two_id))->orWhere(fn($x)=>$x->where('requester_id',$conversation->user_two_id)->where('recipient_id',$conversation->user_one_id)))->exists();
    }
    public function notifications(){ $n=auth()->user()->notifications()->paginate(20); return view('pages.notifications',['notifications'=>$n]); }
    public function notificationRead(string $id){ $n=auth()->user()->notifications()->whereKey($id)->firstOrFail();$n->markAsRead();return redirect()->to($n->data['url']??route('notifications')); }
}
