<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

class PointTransaction extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id', 'type', 'points', 'balance_after',
        'reference_type', 'reference_id', 'description',
        'request_key', 'reward_code',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Wallet transactions are immutable.'));
        static::deleting(fn () => throw new LogicException('Wallet transactions are immutable.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** بيرجع Submission أو Order */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function rewardDiscountOrder(): HasOne
    {
        return $this->hasOne(Order::class, 'reward_discount_transaction_id');
    }
}
