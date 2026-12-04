<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CommunityPost extends Model
{
    use HasFactory;
    protected $fillable=['user_id','product_id','body','body_ar','body_en','service','rating','image_path'];
    protected $casts=['rating'=>'integer'];
    public function user():BelongsTo{return $this->belongsTo(User::class);}
    public function product():BelongsTo{return $this->belongsTo(Product::class);}
    public function comments():HasMany{return $this->hasMany(CommunityComment::class)->whereNull('parent_comment_id')->latest();}
    public function allComments():HasMany{return $this->hasMany(CommunityComment::class);}
    public function likes():BelongsToMany{return $this->belongsToMany(User::class,'community_post_likes')->withTimestamps();}
    public function getLocalizedBodyAttribute(): string
    {
        return app()->isLocale('ar') ? ($this->body_ar ?: $this->body) : ($this->body_en ?: $this->body);
    }
}
