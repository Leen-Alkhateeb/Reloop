<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Reward extends Model
{
    use HasFactory;
    protected $fillable=['name','name_ar','description','description_ar','points_cost','benefit_type','discount_percent','stock','is_active'];
    protected $casts=['is_active'=>'boolean'];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public static function pointsProgress(int $availablePoints): array
    {
        $highestCost = (int) static::active()->max('points_cost');
        if ($highestCost < 1) {
            return ['available' => false, 'complete' => false, 'current' => 0, 'target' => 0, 'remaining' => 0, 'percent' => 0];
        }

        $nextCost = static::active()
            ->where('points_cost', '>', $availablePoints)
            ->min('points_cost');
        $target = (int) ($nextCost ?? $highestCost);
        $current = min(max(0, $availablePoints), $target);

        return [
            'available' => true,
            'complete' => $nextCost === null,
            'current' => $current,
            'target' => $target,
            'remaining' => $nextCost === null ? 0 : $target - max(0, $availablePoints),
            'percent' => $target > 0 ? (int) floor($current / $target * 100) : 0,
        ];
    }

    public function getLocalizedNameAttribute(): string
    {
        return app()->isLocale('ar') ? ($this->name_ar ?: $this->name) : $this->name;
    }

    public function getLocalizedDescriptionAttribute(): string
    {
        return app()->isLocale('ar')
            ? ($this->description_ar ?: __('ui.arabic_description_unavailable'))
            : ($this->description ?: '');
    }
}
