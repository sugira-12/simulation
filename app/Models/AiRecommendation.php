<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiRecommendation extends Model
{
    protected $fillable = [
        'citizen_id',
        'source_type',
        'source_id',
        'language',
        'recommendation',
        'confidence',
        'rules',
    ];

    protected function casts(): array
    {
        return [
            'source_id' => 'integer',
            'confidence' => 'decimal:2',
            'rules' => 'array',
        ];
    }

    public function citizen(): BelongsTo
    {
        return $this->belongsTo(Citizen::class);
    }
}
