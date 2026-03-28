<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SeoReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'project_id',
        'title',
        'description',
        'sections',
        'date_from',
        'date_to',
        'status',
        'file_path',
        'file_size',
        'error_message',
        'generated_at',
    ];

    protected $casts = [
        'sections' => 'array',
        'date_from' => 'date',
        'date_to' => 'date',
        'generated_at' => 'datetime',
        'file_size' => 'integer',
    ];

    // ── Relationships ──

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function reportSections(): HasMany
    {
        return $this->hasMany(ReportSection::class);
    }

    public function schedule(): HasOne
    {
        return $this->hasOne(ReportSchedule::class);
    }

    // ── Status Methods ──

    public function markGenerating(): void
    {
        $this->update([
            'status' => 'generating',
            'error_message' => null,
        ]);
    }

    public function markReady(string $filePath, int $fileSize): void
    {
        $this->update([
            'status' => 'ready',
            'file_path' => $filePath,
            'file_size' => $fileSize,
            'generated_at' => now(),
            'error_message' => null,
        ]);
    }

    public function markFailed(string $message): void
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $message,
        ]);
    }

    // ── Accessors ──

    public function formattedFileSize(): string
    {
        if (!$this->file_size) return '—';

        $units = ['B', 'KB', 'MB', 'GB'];
        $size = $this->file_size;
        $unit = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return round($size, 1) . ' ' . $units[$unit];
    }

    public function getStatusColor(): string
    {
        return match ($this->status) {
            'draft' => 'gray',
            'generating' => 'blue',
            'ready' => 'emerald',
            'failed' => 'rose',
            default => 'gray',
        };
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'generating' => 'Generating',
            'ready' => 'Ready',
            'failed' => 'Failed',
            default => ucfirst($this->status),
        };
    }
}
