<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalGbpReview extends Model
{
    use HasFactory;

    protected $fillable = [
        'gbp_profile_id', 'review_id', 'reviewer_name', 'rating',
        'comment', 'owner_reply', 'reply_date', 'review_date',
        'sentiment', 'keywords', 'status',
    ];

    protected $casts = [
        'keywords' => 'array',
        'reply_date' => 'datetime',
        'review_date' => 'datetime',
    ];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(LocalGbpProfile::class, 'gbp_profile_id');
    }
}
