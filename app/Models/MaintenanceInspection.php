<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceInspection extends Model
{
    protected $fillable = [
        'submission_id', 'technician_id', 'grade', 'outcome', 'repair_cost',
        'estimated_resale_price', 'notes', 'inspected_at',
    ];

    protected $casts = [
        'repair_cost' => 'decimal:2',
        'estimated_resale_price' => 'decimal:2',
        'inspected_at' => 'datetime',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }
}