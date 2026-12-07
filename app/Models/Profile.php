<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Profile extends Model
{
    protected $fillable = [
        'user_id', 'profile_image', 'phone', 'city', 'address', 'bio',
        'points_balance', 'lifetime_points', 'level', 'membership_tier', 'locale', 'theme',
        'share_purchase_activity',
        'display_name_ar', 'display_name_en',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getProfileImageUrlAttribute(): ?string
    {
        $image = $this->profile_image;

        if (! $image) {
            return null;
        }

        if (filter_var($image, FILTER_VALIDATE_URL)) {
            return $image;
        }

        return str_starts_with($image, 'images/')
            ? asset($image)
            : asset('storage/'.$image);
    }

    protected function casts(): array
    {
        return ['share_purchase_activity' => 'boolean'];
    }

    /** نسبة الخصم حسب المستوى الحالي */
    public function discountPercent(): int
    {
        return collect(config('rewards.tiers'))
            ->where('level', $this->level)
            ->value('discount') ?? 0;
    }

    public function availableDeviceDiscountCount(): int
    {
        return Submission::query()
            ->where('user_id', $this->user_id)
            ->where('status', 'completed')
            ->where('points_awarded', '>=', 100)
            ->whereDoesntHave('discountOrder', fn ($query) => $query->where('status', '!=', 'cancelled'))
            ->count();
    }

    public function availableDeviceRewardDiscountPercent(): int
    {
        return PointTransaction::query()
            ->where('user_id', $this->user_id)
            ->where('type', 'redeemed')
            ->whereHasMorph('reference', [Reward::class], fn ($query) => $query->where('benefit_type', 'device_discount'))
            ->whereDoesntHave('rewardDiscountOrder', fn ($query) => $query->where('status', '!=', 'cancelled'))
            ->with('reference')
            ->get()
            ->map(fn (PointTransaction $transaction) => (int) ($transaction->reference?->discount_percent ?? 0))
            ->max() ?? 0;
    }

    /** تحديث المستوى حسب مجموع النقاط الكلي */
    public function refreshLevel(): void
    {
        $tier = collect(config('rewards.tiers'))
            ->sortByDesc('min_points')
            ->first(fn ($t) => $this->lifetime_points >= $t['min_points']);

        $this->update(['level' => $tier['level']]);
    }
}
