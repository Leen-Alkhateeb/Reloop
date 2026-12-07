<?php
namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CollectionPoint;
use App\Models\Product;
use App\Models\Reward;
use App\Models\CommunityPost;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlatformController extends Controller
{
    public function inspect(Request $request): View
    {
        $categories=Category::active()->get();
        $hubs=CollectionPoint::active()->get();
        $history=auth()->check()?auth()->user()->submissions()->latest()->with('images','aiAnalysis')->paginate(10):collect();
        return view('pages.inspect',[
            'categories'=>$categories,
            'hubs'=>$hubs,
            'selectedHubId'=>$request->query('hub'),
            'history'=>$history,
        ]);
    }

    public function marketplace(Request $request): View|Response
    {
        try {
            $products = Product::query()->available()
                ->with(['category', 'primaryImage', 'seller.profile'])
                ->when($request->search, fn ($query, $value) => $query->where(fn ($matches) => $matches
                    ->where('name_en', 'like', "%$value%")
                    ->orWhere('name_ar', 'like', "%$value%")))
                ->when($request->category, fn ($query, $value) => $query->where('category_id', $value))
                ->when($request->condition, fn ($query, $value) => $query->where('condition', $value))
                ->when($request->min_price, fn ($query, $value) => $query->where('price', '>=', $value))
                ->when($request->max_price, fn ($query, $value) => $query->where('price', '<=', $value))
                ->latest()
                ->paginate(12)
                ->withQueryString();
            $categories = Category::active()->get();
            $marketplaceAdmin = User::query()
                ->where('role', 'admin')
                ->where('is_active', true)
                ->with('profile')
                ->orderBy('id')
                ->first();
        } catch (QueryException $exception) {
            report($exception);

            return response()->view('pages.marketplace', [
                'products' => null,
                'categories' => collect(),
                'marketplaceAdmin' => null,
                'loadError' => true,
            ], 503);
        }

        return view('pages.marketplace', [
            'products' => $products,
            'categories' => $categories,
            'marketplaceAdmin' => $marketplaceAdmin,
            'loadError' => false,
        ]);
    }

    public function showProduct(Product $product): View
    {
        abort_if(!$product->status || $product->status==='draft',404);
        $product->load(['category','images','seller.profile','comments.user.profile','comments.replies.user.profile']);
        return view('pages.product-show',['product'=>$product]);
    }

    public function rewards(): View
    {
        $isRegularUser=auth()->check()&&auth()->user()->role==='user';
        $profile=$isRegularUser?auth()->user()->profile:null;
        $transactions=$isRegularUser?auth()->user()->pointTransactions()->latest()->paginate(15,['*'],'transactions_page'):collect();
        $currentPoints=(int)($profile?->points_balance ?? 0);
        return view('pages.rewards',[
            'rewards'=>Reward::active()->latest()->paginate(12,['*'],'rewards_page'),
            'profile'=>$profile,
            'transactions'=>$transactions,
            'rewardProgress'=>Reward::pointsProgress($currentPoints),
        ]);
    }

    public function locations(): View
    {
        $includeDevelopmentSamples = app()->environment(['local', 'testing']);
        $visibleHubs = CollectionPoint::active()
            ->where(function ($query) use ($includeDevelopmentSamples) {
                $query->where(function ($verified) {
                    $verified->where('is_verified', true)->where('is_demo', false);
                });

                if ($includeDevelopmentSamples) {
                    $query->orWhere('is_demo', true);
                }
            });

        $hubs = (clone $visibleHubs)->latest()->get();
        $mapHubs = (clone $visibleHubs)
            ->where('is_verified', true)
            ->where('is_demo', false)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get(['id', 'name', 'address', 'city', 'working_hours', 'latitude', 'longitude']);
        $mapHubsData = $mapHubs->map(fn (CollectionPoint $hub) => [
            'id' => $hub->id,
            'name' => $hub->name,
            'address' => $hub->address,
            'city' => $hub->city,
            'hours' => $hub->working_hours,
            'latitude' => (float) $hub->latitude,
            'longitude' => (float) $hub->longitude,
        ])->values()->toJson();

        return view('pages.locations', compact('hubs', 'mapHubs', 'mapHubsData'));
    }

    public function about(): View
    {
        return view('pages.about');
    }

    public function community(): View
    {
        $showDevelopmentProfiles = app()->environment(['local', 'testing']);
        $postsQuery = CommunityPost::query()
            ->whereNotNull('service')
            ->whereNotNull('rating')
            ->whereHas('user', fn ($user) => $user->where('is_active', true)->when(! $showDevelopmentProfiles, fn ($visible) => $visible->where('is_demo', false)))
            ->with([
                'user.profile',
                'product.primaryImage',
                'comments' => fn ($comments) => $comments
                    ->whereHas('user', fn ($user) => $user->where('is_active', true)->when(! $showDevelopmentProfiles, fn ($visible) => $visible->where('is_demo', false)))
                    ->with('user.profile'),
            ])
            ->withCount(['comments' => fn ($comments) => $comments
                ->whereHas('user', fn ($user) => $user->where('is_active', true)->when(! $showDevelopmentProfiles, fn ($visible) => $visible->where('is_demo', false)))]);

        $posts = $postsQuery->latest()->paginate(10)->withQueryString();
        $communityPeople = $posts->getCollection()
            ->flatMap(fn (CommunityPost $post) => collect([$post->user])->merge($post->comments->pluck('user')))
            ->filter(fn ($user) => $user && $user->is_active && ($showDevelopmentProfiles || ! $user->is_demo) && $user->role === 'user')
            ->unique('id')
            ->reject(fn ($user) => auth()->id() === $user->id)
            ->take(10)
            ->values();
        $conversations = collect();
        $reviewProducts = auth()->check() && auth()->user()->role === 'user'
            ? Product::whereHas('orders', fn ($orders) => $orders->where('user_id',auth()->id())->where('status','completed'))->with('primaryImage')->get()
            : collect();
        $friendshipStatuses = collect();

        if (auth()->check() && auth()->user()->role === 'user') {
            $userId = auth()->id();
            $friendshipStatuses = \App\Models\Friendship::query()
                ->where(fn ($query) => $query->where('requester_id', $userId)->orWhere('recipient_id', $userId))
                ->get()
                ->keyBy(fn ($friendship) => $friendship->requester_id === $userId ? $friendship->recipient_id : $friendship->requester_id);
            $conversations = Conversation::query()
                ->where(fn ($query) => $query->where('user_one_id', $userId)->orWhere('user_two_id', $userId))
                ->with(['userOne.profile', 'userTwo.profile', 'latestMessage.sender'])
                ->latest('updated_at')
                ->take(8)
                ->get();
        }

        return view('pages.community', compact('posts', 'communityPeople', 'conversations', 'reviewProducts', 'friendshipStatuses'));
    }

    public function member(\App\Models\User $user): View
    {
        abort_unless($user->is_active && $user->role === 'user', 404);
        $user->load('profile');
        $listings=$user->products()->available()->with(['images','category'])->latest()->paginate(8);
        $memberReviews = CommunityPost::query()
            ->where('user_id', $user->id)
            ->whereNotNull('service')
            ->whereNotNull('rating')
            ->withCount('comments')
            ->latest()
            ->paginate(6, ['*'], 'reviews_page');
        $friendship=null;
        if (auth()->check() && auth()->user()->role==='user' && auth()->id()!==$user->id) {
            $friendship=\App\Models\Friendship::where(fn($query)=>$query
                ->where(fn($q)=>$q->where('requester_id',auth()->id())->where('recipient_id',$user->id))
                ->orWhere(fn($q)=>$q->where('requester_id',$user->id)->where('recipient_id',auth()->id())))
                ->first();
        }

        return view('pages.member-profile', compact('user','listings','friendship','memberReviews'));
    }
}
