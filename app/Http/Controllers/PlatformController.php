<?php
namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CollectionPoint;
use App\Models\Product;
use App\Models\Reward;
use App\Models\CommunityPost;
use App\Models\Order;
use App\Models\Submission;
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
            'aiProvider'=>ucfirst((string)config('services.ai.provider')),
            'aiModel'=>(string)config('services.ai.model'),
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
        } catch (QueryException $exception) {
            report($exception);

            return response()->view('pages.marketplace', [
                'products' => null,
                'categories' => collect(),
                'loadError' => true,
            ], 503);
        }

        return view('pages.marketplace', [
            'products' => $products,
            'categories' => $categories,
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
        $transactions=$isRegularUser?auth()->user()->pointTransactions()->latest()->paginate(15):collect();
        return view('pages.rewards',['rewards'=>Reward::where('is_active',true)->latest()->paginate(12),'profile'=>$profile,'transactions'=>$transactions]);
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

    public function community(Request $request): View
    {
        $members=\App\Models\User::where('is_active', true)->where('role','user')->with('profile')
            ->where(fn($q)=>auth()->check()?$q->whereKeyNot([auth()->id()]):$q)
            ->when($request->search,fn($q,$v)=>$q->where('name','like',"%$v%"))
            ->paginate(12)->withQueryString();
        $incoming=collect();
        $sent=collect();
        $accepted=collect();
        $friendships=collect();
        if(auth()->check()&&auth()->user()->role==='user'){
            $incoming=\App\Models\Friendship::where('recipient_id',auth()->id())->where('status','pending')->with('requester')->get();
            $sent=\App\Models\Friendship::where('requester_id',auth()->id())->where('status','pending')->with('recipient')->get();
            $accepted=\App\Models\Friendship::where('status','accepted')->where(fn($q)=>$q->where('requester_id',auth()->id())->orWhere('recipient_id',auth()->id()))->with(['requester','recipient'])->get();
            $friendships=\App\Models\Friendship::where(fn($q)=>$q->where('requester_id',auth()->id())->orWhere('recipient_id',auth()->id()))
                ->get()->keyBy(fn($friendship)=>$friendship->requester_id===auth()->id()?$friendship->recipient_id:$friendship->requester_id);
        }
        $listings=Product::available()->with(['seller.profile','images','category','comments.user.profile','comments.replies.user.profile'])->withCount('comments')->latest()->take(12)->get();
        $includeDevelopmentSamples = app()->environment(['local', 'testing']);
        $postsQuery = CommunityPost::query()
            ->when(! $includeDevelopmentSamples, fn ($query) => $query->whereHas('user', fn ($user) => $user->where('is_demo', false)))
            ->with([
                'user.profile',
                'product.images',
                'comments' => function ($comments) use ($includeDevelopmentSamples) {
                    if (! $includeDevelopmentSamples) {
                        $comments->whereHas('user', fn ($user) => $user->where('is_demo', false));
                    }

                    $comments->with([
                        'user.profile',
                        'replies' => function ($replies) use ($includeDevelopmentSamples) {
                            if (! $includeDevelopmentSamples) {
                                $replies->whereHas('user', fn ($user) => $user->where('is_demo', false));
                            }

                            $replies->with('user.profile');
                        },
                    ]);
                },
            ])
            ->when(auth()->check()&&auth()->user()->role==='user',fn($query)=>$query->with(['likes'=>fn($likes)=>$likes->whereKey(auth()->id())]))
            ->withCount([
                'allComments as comments_count' => fn ($comments) => $comments->when(! $includeDevelopmentSamples, fn ($query) => $query
                    ->whereHas('user', fn ($user) => $user->where('is_demo', false))),
                'likes',
            ]);

        $requestedPost = $request->integer('post');
        if ($requestedPost > 0) {
            $postsQuery->orderByRaw('CASE WHEN community_posts.id = ? THEN 0 ELSE 1 END', [$requestedPost]);
        }

        $posts = $postsQuery->latest()->paginate(8)->withQueryString();
        $activities=Order::where('status','completed')->whereHas('product')
            ->whereHas('user.profile', fn($q)=>$q->where('share_purchase_activity',true))
            ->with(['user.profile','product.images'])
            ->latest('updated_at')->take(8)->get();
        return view('pages.community',['members'=>$members,'incoming'=>$incoming,'sent'=>$sent,'accepted'=>$accepted,'friendships'=>$friendships,'listings'=>$listings,'posts'=>$posts,'activities'=>$activities]);
    }

    public function member(\App\Models\User $user): View
    {
        abort_unless($user->is_active && $user->role === 'user', 404);
        $user->load('profile');
        $listings=$user->products()->available()->with(['images','category'])->latest()->paginate(8);
        $friendship=null;
        if (auth()->check() && auth()->user()->role==='user' && auth()->id()!==$user->id) {
            $friendship=\App\Models\Friendship::where(fn($query)=>$query
                ->where(fn($q)=>$q->where('requester_id',auth()->id())->where('recipient_id',$user->id))
                ->orWhere(fn($q)=>$q->where('requester_id',$user->id)->where('recipient_id',auth()->id())))
                ->first();
        }

        return view('pages.member-profile', compact('user','listings','friendship'));
    }
}
