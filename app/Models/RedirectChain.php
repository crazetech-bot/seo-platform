<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RedirectChain extends Model
{
    use HasFactory;

    protected $fillable = [
        'redirect_project_id',
        'start_url',
        'chain_urls',
        'chain_length',
        'final_url',
        'final_status',
        'is_loop',
        'severity',
    ];

    protected $casts = [
        'chain_urls' => 'array',
        'is_loop' => 'boolean',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(RedirectProject::class, 'redirect_project_id');
    }
}
