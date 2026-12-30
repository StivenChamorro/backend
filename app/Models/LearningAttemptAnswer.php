<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningAttemptAnswer extends Model
{
    protected $fillable = [
        'learning_attempt_id',
        'question_id',
        'answer_id',
        'is_correct',
        'hints_used',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
    ];

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(LearningAttempt::class, 'learning_attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
