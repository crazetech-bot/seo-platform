<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContentProject extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'domain',
        'target_audience',
        'brand_voice',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pages(): HasMany
    {
        return $this->hasMany(ContentPage::class, 'project_id');
    }

    public function briefs(): HasMany
    {
        return $this->hasMany(ContentBrief::class, 'project_id');
    }

    public function gaps(): HasMany
    {
        return $this->hasMany(ContentGap::class, 'project_id');
    }
}
