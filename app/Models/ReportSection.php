<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportSection extends Model
{
    use HasFactory;

    protected $fillable = [
        'seo_report_id',
        'type',
        'title',
        'sort_order',
        'config',
        'data_snapshot',
    ];

    protected $casts = [
        'config' => 'array',
        'sort_order' => 'integer',
    ];

    // ── Relationships ──

    public function report(): BelongsTo
    {
        return $this->belongsTo(SeoReport::class, 'seo_report_id');
    }

    // ── Data Accessors ──

    public function getDataAttribute(): ?array
    {
        if (!$this->data_snapshot) return null;
        return json_decode($this->data_snapshot, true);
    }

    public function setDataAttribute($value): void
    {
        $this->attributes['data_snapshot'] = is_string($value) ? $value : json_encode($value);
    }
}
