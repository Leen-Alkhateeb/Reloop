<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Reward extends Model
{
    use HasFactory;
    protected $fillable=['name','name_ar','description','description_ar','points_cost','stock','is_active'];
    protected $casts=['is_active'=>'boolean'];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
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
