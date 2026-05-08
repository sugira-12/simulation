<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanApplication extends Model
{
    protected $fillable = [
        'citizen_id',
        'amount',
        'purpose',
        'monthly_income',
        'dependents',
        'employment_type',
        'score',
        'status',
        'risk_band',
        'rules',
        'recommendation',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'monthly_income' => 'decimal:2',
            'dependents' => 'integer',
            'score' => 'integer',
            'rules' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function citizen(): BelongsTo
    {
        return $this->belongsTo(Citizen::class);
    }
}
