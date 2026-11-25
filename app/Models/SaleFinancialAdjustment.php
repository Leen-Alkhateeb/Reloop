<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class SaleFinancialAdjustment extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_financial_record_id',
        'admin_id',
        'sale_delta',
        'commission_delta',
        'seller_net_delta',
        'reason',
    ];

    protected $casts = [
        'sale_delta' => 'decimal:2',
        'commission_delta' => 'decimal:2',
        'seller_net_delta' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Sale financial adjustments are immutable.'));
        static::deleting(fn () => throw new LogicException('Sale financial adjustments are immutable.'));
    }

    public function financialRecord(): BelongsTo
    {
        return $this->belongsTo(SaleFinancialRecord::class, 'sale_financial_record_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
