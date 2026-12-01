<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CollectionPoint;
use App\Models\CommunityComment;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        // Active categories appear in this order in the hero and category section.
        $order = ['phone', 'laptop', 'tablet', 'router', 'tv', 'monitor', 'camera', 'gaming', 'console', 'headphones', 'cables', 'accessories', 'battery'];

        $icons = [
            'phone' => 'smartphone', 'laptop' => 'laptop_mac', 'tablet' => 'tablet',
            'router' => 'router', 'tv' => 'tv', 'monitor' => 'desktop_windows',
            'camera' => 'photo_camera', 'gaming' => 'sports_esports', 'console' => 'sports_esports',
            'headphones' => 'headphones', 'cables' => 'cable', 'accessories' => 'devices_other',
            'battery' => 'battery_full',
        ];

        $slides = Category::active()
            ->whereIn('slug', $order)
            ->get()
            ->sortBy(fn ($category) => array_search($category->slug, $order, true))
            ->values()
            ->map(fn ($category) => [
                'slug' => $category->slug,
                'name' => $category->localized_name,
                'points' => $category->base_points,
                'icon' => $icons[$category->slug] ?? 'devices',
                'image' => asset("images/devices/{$category->slug}.jpg"),
            ]);

        if ($slides->isEmpty()) {
            $fallbackDevices = [
                ['slug' => 'phone', 'name' => __('ui.category_phones'), 'icon' => 'smartphone'],
                ['slug' => 'laptop', 'name' => __('ui.category_laptops'), 'icon' => 'laptop_mac'],
                ['slug' => 'tv', 'name' => __('ui.category_televisions'), 'icon' => 'tv'],
                ['slug' => 'camera', 'name' => __('ui.category_cameras'), 'icon' => 'photo_camera'],
                ['slug' => 'gaming', 'name' => __('ui.category_gaming'), 'icon' => 'sports_esports'],
            ];

            $slides = collect($fallbackDevices)->map(fn ($device) => [
                ...$device,
                'points' => 0,
                'image' => asset("images/devices/{$device['slug']}.jpg"),
            ]);
        }
        $includeDevelopmentSamples = app()->environment(['local', 'testing']);
        $communityComments = CommunityComment::query()
            ->whereNull('parent_comment_id')
            ->whereHas('user', fn ($query) => $query->where('is_active', true))
            ->whereHas('post.user', fn ($query) => $query->where('is_active', true))
            ->when(! $includeDevelopmentSamples, fn ($query) => $query
                ->whereHas('user', fn ($user) => $user->where('is_demo', false))
                ->whereHas('post.user', fn ($user) => $user->where('is_demo', false)))
            ->with(['user.profile', 'post.user'])
            ->latest('created_at')
            ->latest('id')
            ->take(3)
            ->get();

        return view('home', [
            'slides' => $slides,
            'tiers' => config('rewards.tiers'),
            'hubs' => CollectionPoint::active()->take(3)->get(),
            'hubCount' => CollectionPoint::active()->count(),
            'communityComments' => $communityComments,
        ]);
    }
}

