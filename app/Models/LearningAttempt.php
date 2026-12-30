<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningAttempt extends Model
{
    protected $fillable = [
        'children_id',
        'level_id',
        'status',
        'elapsed_seconds',
        'active_since',
        'score',
        'correct_answers',
        'completed_at',
    ];

    protected $casts = [
        'active_since' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Children::class, 'children_id');
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(LearningAttemptAnswer::class);
    }
}
