<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $fillable=['conversation_id','sender_id','body','read_at','is_violation','violation_reason'];
    protected $casts=['read_at'=>'datetime','is_violation'=>'boolean'];
    public function scopeViolations($query) { return $query->where('is_violation', true); }
    public function conversation(): BelongsTo { return $this->belongsTo(Conversation::class); }
    public function sender(): BelongsTo { return $this->belongsTo(User::class,'sender_id'); }
}
