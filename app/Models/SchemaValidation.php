<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchemaValidation extends Model
{
    use HasFactory;

    protected $fillable = [
        'detection_id',
        'rule',
        'status',
        'message',
        'field_path',
        'expected',
        'actual',
    ];

    public function detection(): BelongsTo
    {
        return $this->belongsTo(SchemaDetection::class, 'detection_id');
    }
}
