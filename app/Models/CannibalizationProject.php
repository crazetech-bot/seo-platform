<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CannibalizationProject extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'domain',
        'gsc_property',
        'status',
        'total_groups',
        'total_affected_urls',
        'error_message',
        'last_analyzed_at',
    ];

    protected $casts = [
        'last_analyzed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(CannibalizationGroup::class, 'cannibalization_project_id');
    }

    public function markAnalyzing(): void
    {
        $this->update(['status' => 'analyzing', 'error_message' => null]);
    }

    public function markCompleted(): void
    {
        $this->update([
            'status' => 'completed',
            'last_analyzed_at' => now(),
        ]);
    }

    public function markFailed(string $message): void
    {
        $this->update([
            'status' => 'failed',
            'error_message' => mb_substr($message, 0, 65535),
        ]);
    }
}
