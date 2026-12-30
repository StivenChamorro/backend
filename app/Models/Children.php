<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Children extends Model
{
    use HasFactory;

    protected $table = 'childrens';

    protected $fillable = [
        'nickname',
        'avatar',
        'avatar_article_id',
        'about',
        'user_id',
        'relation',
    ];

    protected $casts = [
        'diamonds' => 'integer',
    ];

    protected $hidden = [
        'birthdate',
        'gender',
        'relation',
        'name',
        'lastname',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(LearningAttempt::class, 'children_id');
    }

    public function exchanges(): HasMany
    {
        return $this->hasMany(Exchange::class, 'children_id');
    }
}
