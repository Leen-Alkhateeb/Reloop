<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CollectionPoint extends Model
{
    use HasFactory;
    protected $fillable = [
        'name', 'city', 'address', 'latitude', 'longitude',
        'phone', 'working_hours', 'is_active', 'is_demo', 'is_verified',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'is_active' => 'boolean',
        'is_demo' => 'boolean',
        'is_verified' => 'boolean',
    ];

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}