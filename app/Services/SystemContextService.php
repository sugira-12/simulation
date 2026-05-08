<?php

namespace App\Services;

use App\Models\Citizen;
use Illuminate\Support\Collection;

/**
 * SystemContextService: Gathers complete system context for AI decision-making
 * 
 * This service queries ALL available system data to ensure the AI has 100% accuracy.
 * It provides a comprehensive snapshot of:
 * - Citizen profile and history
 * - Loan application patterns
 * - Fraud alert history and patterns
 * - USSD session activity
 * - Emergency alert patterns
 * - SMS communication history
 * - AI recommendation history
 * - System queue status
 * - Real-time risk assessment
 */
class SystemContextService
{
    /**
     * Get complete system context for a citizen
     * Queries ALL available data sources for maximum accuracy
     *
     * @return array<string, mixed>
     */
    public function getFullContext(Citizen $citizen): array
    {
        return [
            // Core citizen profile
            'citizen' => $this->getCitizenProfile($citizen),
            
            // Loan history and patterns
            'loan_history' => $this->getLoanHistory($citizen),
            'loan_stats' => $this->getLoanStats($citizen),
            
            // Fraud detection context
            'fraud_history' => $this->getFraudHistory($citizen),
            'fraud_stats' => $this->getFraudStats($citizen),
            
            // USSD interaction patterns
            'ussd_sessions' => $this->getUssdSessions($citizen),
            'ussd_stats' => $this->getUssdStats($citizen),
            
            // Emergency history
            'emergency_history' => $this->getEmergencyHistory($citizen),
            'emergency_stats' => $this->getEmergencyStats($citizen),
            
            // Communication patterns
            'sms_history' => $this->getSmsHistory($citizen),
            
            // AI decision history
            'ai_history' => $this->getAiHistory($citizen),
            'ai_confidence' => $this->getAiConfidence($citizen),
            
            // Real-time risk flags
            'risk_flags' => $this->getRiskFlags($citizen),
            
            // System state
            'system_state' => $this->getSystemState($citizen),
        ];
    }

    /**
     * Get core citizen profile data
     */
    private function getCitizenProfile(Citizen $citizen): array
    {
        return [
            'id' => $citizen->id,
            'phone' => $citizen->phone,
            'name' => $citizen->name,
            'district' => $citizen->district,
            'sector' => $citizen->sector,
            'language' => $citizen->language,
            'monthly_income' => (float) $citizen->monthly_income,
            'dependents' => (int) $citizen->dependents,
            'account_status' => $citizen->account_status,
            'risk_level' => $citizen->risk_level,
            'has_bank_account' => (bool) $citizen->has_bank_account,
            'usage_count' => (int) $citizen->usage_count,
            'location_lat' => $citizen->location_lat,
            'location_lng' => $citizen->location_lng,
            'last_seen_at' => $citizen->last_seen_at,
            'created_at' => $citizen->created_at,
            'days_since_creation' => $citizen->created_at->diffInDays(now()),
            'days_since_last_seen' => $citizen->last_seen_at ? $citizen->last_seen_at->diffInDays(now()) : null,
        ];
    }

    /**
     * Get complete loan application history
     */
    private function getLoanHistory(Citizen $citizen): array
    {
        $loans = $citizen->loanApplications()->orderByDesc('created_at')->get();

        return $loans->map(fn ($loan) => [
            'id' => $loan->id,
            'amount' => (float) $loan->amount,
            'status' => $loan->status,
            'score' => (int) $loan->score,
            'risk_band' => $loan->risk_band,
            'purpose' => $loan->purpose,
            'processed_at' => $loan->processed_at,
            'created_at' => $loan->created_at,
            'days_ago' => $loan->created_at->diffInDays(now()),
        ])->toArray();
    }

    /**
     * Get loan application statistics
     */
    private function getLoanStats(Citizen $citizen): array
    {
        $loans = $citizen->loanApplications();

        return [
            'total_applications' => $loans->count(),
            'approved_count' => $loans->where('status', 'approved')->count(),
            'review_count' => $loans->where('status', 'review')->count(),
            'declined_count' => $loans->where('status', 'declined')->count(),
            'avg_score' => (int) $loans->avg('score'),
            'highest_score' => (int) ($loans->max('score') ?? 0),
            'lowest_score' => (int) ($loans->min('score') ?? 0),
            'total_amount_requested' => (float) $loans->sum('amount'),
            'avg_amount_requested' => (float) ($loans->avg('amount') ?? 0),
            'processed_count' => $loans->whereNotNull('processed_at')->count(),
            'recent_30_days' => $loans->where('created_at', '>=', now()->subDays(30))->count(),
            'approval_rate' => $loans->count() > 0 ? round($loans->where('status', 'approved')->count() / $loans->count() * 100, 2) : 0,
        ];
    }

    /**
     * Get complete fraud alert history
     */
    private function getFraudHistory(Citizen $citizen): array
    {
        $alerts = $citizen->fraudAlerts()->orderByDesc('created_at')->get();

        return $alerts->map(fn ($alert) => [
            'id' => $alert->id,
            'alert_type' => $alert->alert_type,
            'severity' => $alert->severity,
            'score' => (int) $alert->score,
            'reason' => $alert->reason,
            'status' => $alert->status,
            'account_locked_at' => $alert->account_locked_at,
            'created_at' => $alert->created_at,
            'days_ago' => $alert->created_at->diffInDays(now()),
        ])->toArray();
    }

    /**
     * Get fraud statistics
     */
    private function getFraudStats(Citizen $citizen): array
    {
        $alerts = $citizen->fraudAlerts();

        return [
            'total_alerts' => $alerts->count(),
            'open_alerts' => $alerts->where('status', 'open')->count(),
            'resolved_alerts' => $alerts->where('status', 'resolved')->count(),
            'critical_count' => $alerts->where('severity', 'critical')->count(),
            'high_count' => $alerts->where('severity', 'high')->count(),
            'medium_count' => $alerts->where('severity', 'medium')->count(),
            'low_count' => $alerts->where('severity', 'low')->count(),
            'avg_score' => (int) ($alerts->avg('score') ?? 0),
            'highest_score' => (int) ($alerts->max('score') ?? 0),
            'account_locked_count' => $alerts->whereNotNull('account_locked_at')->count(),
            'recent_30_days' => $alerts->where('created_at', '>=', now()->subDays(30))->count(),
            'recent_7_days' => $alerts->where('created_at', '>=', now()->subDays(7))->count(),
            'last_alert_ago_days' => $alerts->count() > 0 ? $alerts->first()->created_at->diffInDays(now()) : null,
        ];
    }

    /**
     * Get USSD session history and patterns
     */
    private function getUssdSessions(Citizen $citizen): array
    {
        $sessions = $citizen->ussdSessions()->orderByDesc('created_at')->limit(10)->get();

        return $sessions->map(fn ($session) => [
            'id' => $session->id,
            'session_code' => $session->session_code,
            'status' => $session->status,
            'selected_service' => $session->selected_service,
            'language' => $session->language,
            'district' => $session->district,
            'input_path' => $session->input_path,
            'started_at' => $session->started_at,
            'ended_at' => $session->ended_at,
            'duration_minutes' => $session->ended_at ? $session->started_at->diffInMinutes($session->ended_at) : null,
        ])->toArray();
    }

    /**
     * Get USSD interaction statistics
     */
    private function getUssdStats(Citizen $citizen): array
    {
        $sessions = $citizen->ussdSessions();

        return [
            'total_sessions' => $sessions->count(),
            'active_sessions' => $sessions->where('status', 'active')->count(),
            'completed_sessions' => $sessions->where('status', 'ended')->count(),
            'loan_sessions' => $sessions->where('selected_service', 'micro_loan')->count(),
            'emergency_sessions' => $sessions->where('selected_service', 'emergency')->count(),
            'assistant_sessions' => $sessions->where('selected_service', 'assistant')->count(),
            'recent_30_days' => $sessions->where('started_at', '>=', now()->subDays(30))->count(),
            'recent_7_days' => $sessions->where('started_at', '>=', now()->subDays(7))->count(),
            'today' => $sessions->where('started_at', '>=', now()->startOfDay())->count(),
        ];
    }

    /**
     * Get emergency alert history
     */
    private function getEmergencyHistory(Citizen $citizen): array
    {
        $alerts = $citizen->emergencyAlerts()->orderByDesc('created_at')->get();

        return $alerts->map(fn ($alert) => [
            'id' => $alert->id,
            'emergency_type' => $alert->emergency_type,
            'severity' => $alert->severity,
            'status' => $alert->status,
            'message' => $alert->message,
            'district' => $alert->district,
            'reported_at' => $alert->reported_at,
            'created_at' => $alert->created_at,
            'days_ago' => $alert->created_at->diffInDays(now()),
        ])->toArray();
    }

    /**
     * Get emergency statistics
     */
    private function getEmergencyStats(Citizen $citizen): array
    {
        $alerts = $citizen->emergencyAlerts();

        return [
            'total_alerts' => $alerts->count(),
            'open_alerts' => $alerts->where('status', 'open')->count(),
            'resolved_alerts' => $alerts->where('status', 'resolved')->count(),
            'critical_count' => $alerts->where('severity', 'critical')->count(),
            'high_count' => $alerts->where('severity', 'high')->count(),
            'medium_count' => $alerts->where('severity', 'medium')->count(),
            'fire_count' => $alerts->where('emergency_type', 'fire')->count(),
            'medical_count' => $alerts->where('emergency_type', 'medical')->count(),
            'flood_count' => $alerts->where('emergency_type', 'flood')->count(),
            'security_count' => $alerts->where('emergency_type', 'security')->count(),
            'recent_30_days' => $alerts->where('created_at', '>=', now()->subDays(30))->count(),
            'recent_7_days' => $alerts->where('created_at', '>=', now()->subDays(7))->count(),
        ];
    }

    /**
     * Get SMS communication history
     */
    private function getSmsHistory(Citizen $citizen): array
    {
        $messages = $citizen->smsMessages()->orderByDesc('created_at')->limit(10)->get();

        return $messages->map(fn ($sms) => [
            'id' => $sms->id,
            'message' => substr($sms->message, 0, 50).'...',
            'language' => $sms->language,
            'delivery_status' => $sms->delivery_status,
            'sent_at' => $sms->sent_at,
            'created_at' => $sms->created_at,
        ])->toArray();
    }

    /**
     * Get AI recommendation history and decisions
     */
    private function getAiHistory(Citizen $citizen): array
    {
        $recommendations = $citizen->aiRecommendations()->orderByDesc('created_at')->limit(10)->get();

        return $recommendations->map(fn ($rec) => [
            'id' => $rec->id,
            'source_type' => $rec->source_type,
            'source_id' => $rec->source_id,
            'recommendation' => substr($rec->recommendation, 0, 50).'...',
            'confidence' => (float) $rec->confidence,
            'rules' => $rec->rules,
            'created_at' => $rec->created_at,
            'days_ago' => $rec->created_at->diffInDays(now()),
        ])->toArray();
    }

    /**
     * Calculate AI decision confidence over time
     */
    private function getAiConfidence(Citizen $citizen): array
    {
        $recommendations = $citizen->aiRecommendations();

        return [
            'total_decisions' => $recommendations->count(),
            'avg_confidence' => round($recommendations->avg('confidence'), 2),
            'high_confidence_count' => $recommendations->where('confidence', '>=', 0.8)->count(),
            'medium_confidence_count' => $recommendations->whereBetween('confidence', [0.6, 0.79])->count(),
            'low_confidence_count' => $recommendations->where('confidence', '<', 0.6)->count(),
            'loan_decisions' => $recommendations->where('source_type', 'loan')->count(),
            'emergency_decisions' => $recommendations->where('source_type', 'emergency')->count(),
        ];
    }

    /**
     * Get real-time risk flags
     */
    private function getRiskFlags(Citizen $citizen): array
    {
        $flags = [];

        // Flag: Locked account
        if ($citizen->account_status === 'locked') {
            $flags[] = ['type' => 'account_locked', 'severity' => 'critical', 'message' => 'Account is currently locked'];
        }

        // Flag: Recent critical fraud
        $recentCriticalFraud = $citizen->fraudAlerts()
            ->where('severity', 'critical')
            ->where('created_at', '>=', now()->subDays(7))
            ->count();
        if ($recentCriticalFraud > 0) {
            $flags[] = ['type' => 'recent_critical_fraud', 'severity' => 'critical', 'message' => "Critical fraud detected in last 7 days ($recentCriticalFraud times)"];
        }

        // Flag: Multiple fraud attempts
        $totalFraud = $citizen->fraudAlerts()->where('created_at', '>=', now()->subDays(30))->count();
        if ($totalFraud >= 3) {
            $flags[] = ['type' => 'multiple_fraud_attempts', 'severity' => 'high', 'message' => "Multiple fraud attempts ($totalFraud in last 30 days)"];
        }

        // Flag: High-risk open emergencies
        $openCriticalEmergencies = $citizen->emergencyAlerts()
            ->where('status', 'open')
            ->where('severity', 'critical')
            ->count();
        if ($openCriticalEmergencies > 0) {
            $flags[] = ['type' => 'open_critical_emergency', 'severity' => 'high', 'message' => "Open critical emergency ($openCriticalEmergencies)"];
        }

        // Flag: No income declared
        if ($citizen->monthly_income == 0) {
            $flags[] = ['type' => 'no_income_declared', 'severity' => 'medium', 'message' => 'No monthly income declared'];
        }

        // Flag: High dependents
        if ($citizen->dependents > 5) {
            $flags[] = ['type' => 'high_dependents', 'severity' => 'medium', 'message' => "High number of dependents ({$citizen->dependents})"];
        }

        // Flag: New citizen (less than 7 days)
        if ($citizen->created_at->diffInDays(now()) < 7) {
            $flags[] = ['type' => 'new_citizen', 'severity' => 'low', 'message' => 'New citizen profile'];
        }

        // Flag: Inactive (no activity in 30 days)
        if ($citizen->last_seen_at && $citizen->last_seen_at->diffInDays(now()) > 30) {
            $flags[] = ['type' => 'inactive', 'severity' => 'low', 'message' => "No activity for {$citizen->last_seen_at->diffInDays(now())} days"];
        }

        // Flag: Repeated loan declines
        $declinedLoans = $citizen->loanApplications()->where('status', 'declined')->count();
        if ($declinedLoans >= 2) {
            $flags[] = ['type' => 'repeated_loan_declines', 'severity' => 'medium', 'message' => "Loan declined $declinedLoans times"];
        }

        return $flags;
    }

    /**
     * Get system state that affects decisions
     */
    private function getSystemState(Citizen $citizen): array
    {
        return [
            'timestamp' => now()->toIso8601String(),
            'citizen_account_active' => $citizen->account_status === 'active',
            'fraud_alerts_open' => $citizen->fraudAlerts()->where('status', 'open')->count(),
            'emergency_alerts_open' => $citizen->emergencyAlerts()->where('status', 'open')->count(),
            'ussd_sessions_active' => $citizen->ussdSessions()->where('status', 'active')->count(),
            'pending_sms' => $citizen->smsMessages()->whereNull('sent_at')->count(),
            'recent_interactions_24h' => $citizen->ussdSessions()->where('started_at', '>=', now()->subHours(24))->count(),
        ];
    }
}
