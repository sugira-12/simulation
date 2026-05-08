<?php

namespace App\Services;

use App\Models\AiRecommendation;
use App\Models\Citizen;
use App\Models\EmergencyAlert;
use App\Models\FraudAlert;
use App\Models\LoanApplication;
use App\Models\UssdSession;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        return [
            'active_ussd_sessions' => UssdSession::where('status', 'active')->count(),
            'locked_accounts' => Citizen::where('account_status', 'locked')->count(),
            'fraud_attempts' => FraudAlert::count(),
            'open_emergency_alerts' => EmergencyAlert::where('status', 'open')->count(),
            'loan_status' => $this->countBy(LoanApplication::class, 'status'),
            'user_demographics' => [
                'districts' => $this->countBy(Citizen::class, 'district'),
                'languages' => $this->countBy(Citizen::class, 'language'),
                'risk_levels' => $this->countBy(Citizen::class, 'risk_level'),
            ],
            'heatmap' => [
                'emergencies_by_district' => $this->countBy(EmergencyAlert::class, 'district'),
                'active_sessions_by_district' => $this->activeSessionsByDistrict(),
            ],
            'ai_recommendations' => AiRecommendation::latest()
                ->limit(5)
                ->get(['source_type', 'source_id', 'recommendation', 'confidence', 'created_at'])
                ->map(fn (AiRecommendation $item): array => [
                    'source' => $item->source_type.'#'.($item->source_id ?? 'general'),
                    'confidence' => (float) $item->confidence,
                    'recommendation' => $item->recommendation,
                    'created_at' => optional($item->created_at)->toDateTimeString(),
                ])
                ->all(),
            'queue' => [
                'pending_jobs' => DB::table('jobs')->count(),
                'failed_jobs' => DB::table('failed_jobs')->count(),
            ],
        ];
    }

    /**
     * @param  class-string<Model>  $model
     * @return array<string, int>
     */
    private function countBy(string $model, string $column): array
    {
        return $model::query()
            ->select($column, DB::raw('count(*) as total'))
            ->groupBy($column)
            ->orderByDesc('total')
            ->pluck('total', $column)
            ->map(fn ($value): int => (int) $value)
            ->all();
    }

    /**
     * @return array<string, int>
     */
    private function activeSessionsByDistrict(): array
    {
        return UssdSession::query()
            ->where('status', 'active')
            ->select('district', DB::raw('count(*) as total'))
            ->groupBy('district')
            ->pluck('total', 'district')
            ->map(fn ($value): int => (int) $value)
            ->all();
    }
}
