<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class SaleFinancialRecord extends Model
{
    use HasFactory;
    protected $fillable=['order_id','seller_id','sale_amount','commission_amount','seller_net_amount','commission_rate','completed_at'];
    protected $casts=['sale_amount'=>'decimal:2','commission_amount'=>'decimal:2','seller_net_amount'=>'decimal:2','completed_at'=>'datetime'];
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Sale financial records are immutable.'));
        static::deleting(fn () => throw new LogicException('Sale financial records are immutable.'));
    }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function seller(): BelongsTo { return $this->belongsTo(User::class,'seller_id'); }
    public function adjustments(): HasMany
    {
        return $this->hasMany(SaleFinancialAdjustment::class);
    }
}
