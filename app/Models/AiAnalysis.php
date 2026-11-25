<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiAnalysis extends Model
{
    protected $table = 'ai_analyses';

    protected $fillable = [
        'submission_id', 'detected_item', 'suggested_category_id', 'confidence',
        'detected_condition', 'suggested_points', 'recommendation',
        'summary', 'raw_response', 'model', 'provider',
    ];

    protected $casts = [
        'confidence' => 'decimal:2',
        'raw_response' => 'array',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function suggestedCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'suggested_category_id');
    }
}