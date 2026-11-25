<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    use HasFactory;
    protected $fillable = ['product_id', 'path', 'is_primary', 'sort_order'];

    protected $casts = ['is_primary' => 'boolean'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getUrlAttribute(): string
    {
        if (str_starts_with($this->path, 'images/') || str_starts_with($this->path, '/images/')) {
            return asset(ltrim($this->path, '/'));
        }
        if (filter_var($this->path, FILTER_VALIDATE_URL)) {
            return $this->path;
        }
        return asset('storage/' . $this->path);
    }
}