<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

class PointTransaction extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id', 'type', 'points', 'balance_after',
        'reference_type', 'reference_id', 'description',
        'request_key',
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
}
