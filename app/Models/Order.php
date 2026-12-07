<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Order extends Model
{
    use HasFactory;
    protected $fillable = [
        'order_number', 'user_id', 'product_id', 'quantity', 'unit_price',
        'seller_id','discount_percent','discount_submission_id','reward_discount_transaction_id','points_used','total','status','shipping_address','governorate','buyer_phone','approved_at','payment_provider','payment_reference',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'total' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function pointTransactions(): MorphMany
    {
        return $this->morphMany(PointTransaction::class, 'reference');
    }

    public function discountSubmission(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'discount_submission_id');
    }

    public function rewardDiscountTransaction(): BelongsTo
    {
        return $this->belongsTo(PointTransaction::class, 'reward_discount_transaction_id');
    }
}
