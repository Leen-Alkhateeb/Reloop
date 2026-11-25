<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionImage extends Model
{
    protected $fillable = ['submission_id','path','data','mime_type','file_size','file_hash','is_primary','sort_order'];

    protected $casts = ['is_primary' => 'boolean'];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->path);
    }
}