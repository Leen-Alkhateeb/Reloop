<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CollectionPoint;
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
                'name' => $category->name_en,
                'points' => $category->base_points,
                'icon' => $icons[$category->slug] ?? 'devices',
                'image' => asset("images/devices/{$category->slug}.jpg"),
            ]);

        if ($slides->isEmpty()) {
            $fallbackDevices = [
                ['slug' => 'phone', 'name' => 'Smartphones', 'icon' => 'smartphone'],
                ['slug' => 'laptop', 'name' => 'Laptops', 'icon' => 'laptop_mac'],
                ['slug' => 'tv', 'name' => 'Smart TVs', 'icon' => 'tv'],
                ['slug' => 'camera', 'name' => 'Cameras', 'icon' => 'photo_camera'],
                ['slug' => 'gaming', 'name' => 'Gaming gear', 'icon' => 'sports_esports'],
            ];

            $slides = collect($fallbackDevices)->map(fn ($device) => [
                ...$device,
                'points' => 0,
                'image' => asset("images/devices/{$device['slug']}.jpg"),
            ]);
        }
        return view('home', [
            'slides' => $slides,
            'tiers' => config('rewards.tiers'),
            'hubs' => CollectionPoint::active()->take(3)->get(),
        ]);
    }
}

