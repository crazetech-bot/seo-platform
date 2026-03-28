<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalNapIssue extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id', 'citation_id', 'field_type', 'our_value',
        'found_value', 'directory_name', 'severity', 'status',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(LocalSeoProject::class, 'project_id');
    }

    public function citation(): BelongsTo
    {
        return $this->belongsTo(LocalCitation::class, 'citation_id');
    }
}
