<?php

namespace App\Services;

use App\Models\Citizen;

class CitizenDirectory
{
    public function findOrCreate(string $phone, array $data = []): Citizen
    {
        $phone = $this->normalizePhone($phone);

        $citizen = Citizen::firstOrNew(['phone' => $phone]);

        $citizen->fill([
            'name' => $data['name'] ?? $citizen->name ?? 'Offline Citizen',
            'national_id' => $data['national_id'] ?? $citizen->national_id,
            'district' => $data['district'] ?? $citizen->district ?? 'Kigali',
            'sector' => $data['sector'] ?? $citizen->sector,
            'language' => $data['language'] ?? $citizen->language ?? 'en',
            'location_lat' => $data['location_lat'] ?? $citizen->location_lat,
            'location_lng' => $data['location_lng'] ?? $citizen->location_lng,
            'account_status' => $data['account_status'] ?? $citizen->account_status ?? 'active',
            'risk_level' => $data['risk_level'] ?? $citizen->risk_level ?? 'low',
            'monthly_income' => $data['monthly_income'] ?? $citizen->monthly_income ?? 0,
            'dependents' => $data['dependents'] ?? $citizen->dependents ?? 0,
            'has_bank_account' => $data['has_bank_account'] ?? $citizen->has_bank_account ?? false,
            'last_seen_at' => now(),
        ]);

        $citizen->save();

        return $citizen;
    }

    public function markUsage(Citizen $citizen): Citizen
    {
        $citizen->increment('usage_count');
        $citizen->forceFill(['last_seen_at' => now()])->save();

        return $citizen->refresh();
    }

    public function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/\s+/', '', trim($phone)) ?? trim($phone);

        if (str_starts_with($phone, '07')) {
            return '+25'.$phone;
        }

        if (str_starts_with($phone, '250')) {
            return '+'.$phone;
        }

        return $phone;
    }
}
