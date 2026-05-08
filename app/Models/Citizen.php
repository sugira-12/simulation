<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Citizen extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'national_id',
        'district',
        'sector',
        'language',
        'location_lat',
        'location_lng',
        'account_status',
        'risk_level',
        'monthly_income',
        'dependents',
        'has_bank_account',
        'usage_count',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'location_lat' => 'decimal:7',
            'location_lng' => 'decimal:7',
            'monthly_income' => 'decimal:2',
            'dependents' => 'integer',
            'has_bank_account' => 'boolean',
            'usage_count' => 'integer',
            'last_seen_at' => 'datetime',
        ];
    }

    public function loanApplications(): HasMany
    {
        return $this->hasMany(LoanApplication::class);
    }

    public function ussdSessions(): HasMany
    {
        return $this->hasMany(UssdSession::class);
    }

    public function fraudAlerts(): HasMany
    {
        return $this->hasMany(FraudAlert::class);
    }

    public function emergencyAlerts(): HasMany
    {
        return $this->hasMany(EmergencyAlert::class);
    }

    public function smsMessages(): HasMany
    {
        return $this->hasMany(SmsMessage::class);
    }

    public function aiRecommendations(): HasMany
    {
        return $this->hasMany(AiRecommendation::class);
    }
}
