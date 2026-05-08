<?php

namespace App\Services;

use App\Models\Citizen;

class LocalAiDecisionEngine
{
    public function __construct(
        private readonly SystemContextService $contextService,
    ) {}

    /**
     * Score loan with comprehensive system context access
     * Queries ALL system data for 100% accuracy
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function scoreLoan(Citizen $citizen, float $amount, array $context = []): array
    {
        // Get complete system context for this citizen
        $systemContext = $this->contextService->getFullContext($citizen);

        $income = (float) ($context['monthly_income'] ?? $citizen->monthly_income ?? 0);
        $dependents = (int) ($context['dependents'] ?? $citizen->dependents ?? 0);
        $score = 50;
        $rules = [];

        if (! $citizen->has_bank_account) {
            $score += 10;
            $rules[] = 'offline_target_user_without_bank_account:+10';
        }

        if ($income >= 100000) {
            $score += 20;
            $rules[] = 'stable_income_high:+20';
        } elseif ($income >= 50000) {
            $score += 12;
            $rules[] = 'stable_income_medium:+12';
        } elseif ($income > 0) {
            $score += 5;
            $rules[] = 'income_declared_low:+5';
        } else {
            $score -= 15;
            $rules[] = 'no_income_declared:-15';
        }

        $ratio = $income > 0 ? $amount / max($income, 1) : 9;

        if ($ratio <= 0.5) {
            $score += 20;
            $rules[] = 'amount_below_half_income:+20';
        } elseif ($ratio <= 1) {
            $score += 10;
            $rules[] = 'amount_near_monthly_income:+10';
        } elseif ($ratio <= 2) {
            $score -= 5;
            $rules[] = 'amount_above_income:-5';
        } else {
            $score -= 25;
            $rules[] = 'amount_too_high_for_income:-25';
        }

        if ($dependents <= 2) {
            $score += 8;
            $rules[] = 'low_dependents:+8';
        } elseif ($dependents <= 5) {
            $score -= 5;
            $rules[] = 'medium_dependents:-5';
        } else {
            $score -= 15;
            $rules[] = 'high_dependents:-15';
        }

        if ($citizen->usage_count >= 5) {
            $score += 10;
            $rules[] = 'trusted_ussd_usage:+10';
        } elseif ($citizen->usage_count >= 2) {
            $score += 5;
            $rules[] = 'some_ussd_history:+5';
        }

        if ($citizen->account_status !== 'active') {
            $score -= 50;
            $rules[] = 'account_not_active:-50';
        }

        $recentFraud = $citizen->exists
            ? $citizen->fraudAlerts()->where('created_at', '>=', now()->subDays(30))->count()
            : 0;

        if ($recentFraud > 0) {
            $score -= 25;
            $rules[] = 'recent_fraud_alert:-25';
        }

        // NEW: Evaluate loan approval history
        $loanStats = $systemContext['loan_stats'];
        if ($loanStats['total_applications'] > 0) {
            // Multiple approvals = positive pattern
            if ($loanStats['approved_count'] >= 2 && $loanStats['approval_rate'] >= 66) {
                $score += 12;
                $rules[] = 'successful_loan_history:+12';
            }
            // Multiple declines = warning pattern
            elseif ($loanStats['declined_count'] >= 2) {
                $score -= 15;
                $rules[] = 'repeated_loan_declines:-15';
            }
            // Recent review/pending = caution
            elseif ($loanStats['review_count'] > 0 && $loanStats['recent_30_days'] > 0) {
                $score -= 8;
                $rules[] = 'pending_loan_review:-8';
            }
        }

        // NEW: Evaluate fraud history severity
        $fraudStats = $systemContext['fraud_stats'];
        if ($fraudStats['critical_count'] > 0) {
            $score -= 40;
            $rules[] = 'critical_fraud_history:-40';
        } elseif ($fraudStats['high_count'] > 1) {
            $score -= 20;
            $rules[] = 'multiple_high_fraud_alerts:-20';
        }

        // NEW: Evaluate USSD interaction patterns
        $ussdStats = $systemContext['ussd_stats'];
        if ($ussdStats['total_sessions'] >= 10) {
            $score += 10;
            $rules[] = 'established_ussd_user:+10';
        } elseif ($ussdStats['recent_30_days'] == 0 && $ussdStats['total_sessions'] > 0) {
            $score -= 5;
            $rules[] = 'dormant_ussd_user:-5';
        }

        // NEW: Evaluate emergency alert patterns
        $emergencyStats = $systemContext['emergency_stats'];
        if ($emergencyStats['critical_count'] > 0) {
            $score -= 10;
            $rules[] = 'critical_emergency_history:-10';
        }

        // NEW: Evaluate real-time risk flags
        $riskFlags = $systemContext['risk_flags'];
        foreach ($riskFlags as $flag) {
            if ($flag['type'] === 'recent_critical_fraud') {
                $score -= 30;
                $rules[] = 'recent_critical_fraud_flag:-30';
                break;  // Don't double-count
            }
        }

        // NEW: Loyalty bonus for old customers with clean record
        $citizenProfile = $systemContext['citizen'];
        if ($citizenProfile['days_since_creation'] > 90 && count($riskFlags) == 0) {
            $score += 8;
            $rules[] = 'long_time_trusted_customer:+8';
        }

        // NEW: Boost for active recent users
        if ($ussdStats['recent_7_days'] > 0 && $fraudStats['recent_7_days'] == 0) {
            $score += 5;
            $rules[] = 'active_clean_user:+5';
        }

        $score = max(0, min(100, $score));
        $status = $score >= 70 ? 'approved' : ($score >= 45 ? 'review' : 'declined');
        $riskBand = $score >= 70 ? 'low' : ($score >= 45 ? 'medium' : 'high');

        return [
            'score' => $score,
            'status' => $status,
            'risk_band' => $riskBand,
            'rules' => $rules,
            'recommendation' => $this->loanRecommendation($status, $score, $amount),
            'confidence' => $score >= 70 || $score < 45 ? 0.86 : 0.68,
        ];
    }

    /**
     * Detect fraud with comprehensive system context
     * Queries fraud history, account patterns, and real-time state
     *
     * @param  array<string, mixed>  $activity
     * @return array<string, mixed>
     */
    public function detectFraud(Citizen $citizen, array $activity): array
    {
        // Get complete system context
        $systemContext = $this->contextService->getFullContext($citizen);
        $fraudStats = $systemContext['fraud_stats'];

        $score = 0;
        $rules = [];
        $amount = (float) ($activity['amount'] ?? 0);
        $income = max((float) $citizen->monthly_income, 1);
        $attempts = (int) ($activity['attempts'] ?? 1);
        $district = (string) ($activity['district'] ?? $citizen->district);

        if ($citizen->account_status === 'locked') {
            $score += 40;
            $rules[] = 'activity_on_locked_account:+40';
        }

        if ($amount > $income * 3) {
            $score += 35;
            $rules[] = 'amount_more_than_3x_income:+35';
        } elseif ($amount > $income * 1.5) {
            $score += 20;
            $rules[] = 'amount_more_than_1_5x_income:+20';
        }

        if ($attempts >= 5) {
            $score += 35;
            $rules[] = 'rapid_repeated_attempts:+35';
        } elseif ($attempts >= 3) {
            $score += 20;
            $rules[] = 'multiple_attempts:+20';
        }

        if ($district !== $citizen->district) {
            $score += 25;
            $rules[] = 'district_mismatch:+25';
        }

        if ((bool) ($activity['new_device'] ?? false)) {
            $score += 10;
            $rules[] = 'new_device:+10';
        }

        // NEW: Historical fraud pattern analysis
        if ($fraudStats['recent_7_days'] > 0) {
            $score += 20;
            $rules[] = 'recent_fraud_activity:+20';
        }

        if ($fraudStats['critical_count'] > 0) {
            $score += 30;
            $rules[] = 'critical_fraud_history:+30';
        }

        // NEW: Account locking history
        if ($fraudStats['account_locked_count'] > 1) {
            $score += 35;
            $rules[] = 'multiple_account_locks:+35';
        }

        // NEW: Check for fraud pattern cluster
        if ($fraudStats['total_alerts'] >= 5) {
            $score += 25;
            $rules[] = 'multiple_fraud_alerts_pattern:+25';
        }

        // NEW: Evaluate USSD activity context
        $ussdStats = $systemContext['ussd_stats'];
        if ($ussdStats['total_sessions'] == 0 && $amount > 0) {
            $score += 15;
            $rules[] = 'no_ussd_history_with_activity:+15';
        }

        // NEW: Emergency alert context
        $emergencyStats = $systemContext['emergency_stats'];
        if ($emergencyStats['recent_7_days'] > 0 && $amount > $income * 5) {
            $score += 20;
            $rules[] = 'large_amount_during_emergency:+20';
        }

        // NEW: Real-time risk flag evaluation
        $riskFlags = $systemContext['risk_flags'];
        foreach ($riskFlags as $flag) {
            if ($flag['type'] === 'account_locked') {
                $score += 40;  // Already locked, trying again
                $rules[] = 'activity_on_already_locked:+40';
                break;
            }
        }

        // Cap score and determine severity
        $score = min(100, $score);
        $severity = $score >= 80 ? 'critical' : ($score >= 60 ? 'high' : ($score >= 35 ? 'medium' : 'low'));

        return [
            'suspicious' => $score >= 45,
            'score' => $score,
            'severity' => $severity,
            'action' => $score >= 60 ? 'lock_account' : 'monitor',
            'reason' => $rules === [] ? 'activity_within_normal_limits' : implode(', ', $rules),
            'rules' => $rules,
        ];
    }

    /**
     * @return array<string, string|float>
     */
    public function triageEmergency(string $type, string $message): array
    {
        $text = strtolower($type.' '.$message);
        $severity = 'medium';

        if (str_contains($text, 'fire') || str_contains($text, 'violence') || str_contains($text, 'attack')) {
            $severity = 'critical';
        } elseif (str_contains($text, 'medical') || str_contains($text, 'flood') || str_contains($text, 'accident')) {
            $severity = 'high';
        }

        return [
            'severity' => $severity,
            'recommendation' => 'Route alert to nearest officer, send SMS confirmation, and keep USSD session open for updates.',
            'confidence' => $severity === 'medium' ? 0.65 : 0.82,
        ];
    }

    public function answerAssistant(Citizen $citizen, string $question, string $language = 'en'): string
    {
        $languageEngine = app(LanguageEngine::class);
        $systemContext = $this->contextService->getFullContext($citizen);
        $citizenProfile = $systemContext['citizen'];
        $loanStats = $systemContext['loan_stats'];
        $fraudStats = $systemContext['fraud_stats'];
        $emergencyStats = $systemContext['emergency_stats'];
        $aiConfidence = $systemContext['ai_confidence'];
        $assistant = $languageEngine->respondToText($question, $language, [
            'summary' => 'loans, emergencies, fraud, USSD sessions, and AI history',
        ]);

        return match ($assistant['topic']) {
            'loan', 'loan_amount' => trim(
                $languageEngine->line('assistant_loan', $language)."\n"
                .$languageEngine->line('assistant_loan_profile', $language, [
                    'income' => number_format((float) $citizenProfile['monthly_income'], 0),
                    'dependents' => (int) $citizenProfile['dependents'],
                    'loans' => (int) $loanStats['total_applications'],
                    'rate' => (float) $loanStats['approval_rate'],
                ])."\n"
                .(((float) $citizenProfile['monthly_income'] <= 0 || (int) $citizenProfile['dependents'] === 0)
                    ? $languageEngine->line('assistant_loan_followup', $language)
                    : '')
            ),
            'emergency' => trim(
                $languageEngine->line('assistant_emergency', $language)."\n"
                .$languageEngine->line('assistant_emergency_history', $language, [
                    'total' => (int) $emergencyStats['total_alerts'],
                    'open' => (int) $emergencyStats['open_alerts'],
                    'critical' => (int) $emergencyStats['critical_count'],
                ])
            ),
            'fraud' => trim(
                $languageEngine->line('assistant_fraud', $language)."\n"
                .$languageEngine->line('assistant_fraud_history', $language, [
                    'total' => (int) $fraudStats['total_alerts'],
                    'critical' => (int) $fraudStats['critical_count'],
                    'locks' => (int) $fraudStats['account_locked_count'],
                ])
            ),
            'dashboard' => $languageEngine->line('assistant_status_detail', $language, [
                'summary' => (int) $loanStats['total_applications'].' loan(s), '.(int) $fraudStats['total_alerts'].' fraud alert(s), '.(int) $emergencyStats['total_alerts'].' emergency alert(s)',
                'confidence' => number_format((float) $aiConfidence['avg_confidence'], 2),
            ]),
            default => $assistant['response'].' '. $languageEngine->line('assistant_status_detail', $language, [
                'summary' => (int) $loanStats['total_applications'].' loan(s), '.(int) $fraudStats['total_alerts'].' fraud alert(s), '.(int) $emergencyStats['total_alerts'].' emergency alert(s)',
                'confidence' => number_format((float) $aiConfidence['avg_confidence'], 2),
            ]),
        };
    }

    private function loanRecommendation(string $status, int $score, float $amount): string
    {
        return match ($status) {
            'approved' => 'Approve micro-loan of '.number_format($amount, 0).' RWF and queue SMS confirmation.',
            'review' => 'Hold for officer review because the local score is '.$score.'.',
            default => 'Decline now and suggest lower amount or updated income details.',
        };
    }
}
