<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;
    protected $fillable = [
        'parent_id', 'name_ar', 'name_en', 'slug', 'icon', 'base_points', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getLocalizedNameAttribute(): string
    {
        if (! app()->isLocale('ar')) {
            return $this->name_en ?: $this->name_ar;
        }

        if ($this->name_ar && $this->name_ar !== $this->name_en) {
            return $this->name_ar;
        }

        $categoryKeys = [
            'phone' => 'phones',
            'laptop' => 'laptops',
            'tablet' => 'tablets',
            'router' => 'routers',
            'tv' => 'televisions',
            'monitor' => 'monitors',
            'camera' => 'cameras',
            'gaming' => 'gaming',
            'console' => 'consoles',
            'headphones' => 'headphones',
            'cables' => 'cables',
            'accessories' => 'accessories',
            'battery' => 'batteries',
        ];
        $key = 'ui.category_' . ($categoryKeys[$this->slug] ?? $this->slug);
        $translated = __($key);

        return $translated !== $key ? $translated : ($this->name_ar ?: $this->name_en);
    }
}