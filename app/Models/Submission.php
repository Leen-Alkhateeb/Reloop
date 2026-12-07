<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Submission extends Model
{
    protected $fillable = [
        'user_id', 'category_id', 'collection_point_id', 'reviewed_by',
        'title', 'description', 'condition', 'status', 'points_awarded', 'ai_error',
        'rejection_reason', 'reviewed_at', 'dropoff_deadline', 'received_at','device_type','brand','model','specifications','estimated_value','inspection_time',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'dropoff_deadline' => 'datetime',
        'received_at' => 'datetime',
        'inspection_time' => 'datetime',
        'estimated_value' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function collectionPoint(): BelongsTo
    {
        return $this->belongsTo(CollectionPoint::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function images(): HasMany
    {
        return $this->hasMany(SubmissionImage::class)->orderBy('sort_order');
    }

    public function aiAnalysis(): HasOne
    {
        return $this->hasOne(AiAnalysis::class)->latestOfMany();
    }

    public function aiAnalyses(): HasMany
    {
        return $this->hasMany(AiAnalysis::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AdminMessage::class);
    }

    public function inspection(): HasOne
    {
        return $this->hasOne(MaintenanceInspection::class);
    }

    public function pointTransactions(): MorphMany
    {
        return $this->morphMany(PointTransaction::class, 'reference');
    }

    public function discountOrder(): HasOne
    {
        return $this->hasOne(Order::class, 'discount_submission_id');
    }

    public function canBeDeletedByOwner(): bool
    {
        return in_array($this->status, ['pending_ai', 'pending_admin'], true)
            && $this->reviewed_by === null
            && $this->reviewed_at === null
            && (int) $this->points_awarded === 0;
    }

    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopePendingAdmin($query)
    {
        return $query->where('status', 'pending_admin');
    }
}
