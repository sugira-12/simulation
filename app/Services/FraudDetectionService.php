<?php

namespace App\Services;

use App\Jobs\NotifyAdminOfFraud;
use App\Jobs\ProcessSmsMessage;
use App\Models\Citizen;
use App\Models\FraudAlert;
use App\Models\SmsMessage;

class FraudDetectionService
{
    public function __construct(
        private readonly LocalAiDecisionEngine $engine,
        private readonly LanguageEngine $languageEngine,
    ) {}

    /**
     * @param  array<string, mixed>  $activity
     * @return array<string, mixed>
     */
    public function inspect(Citizen $citizen, array $activity, bool $queue = false): array
    {
        $decision = $this->engine->detectFraud($citizen, $activity);

        if (! $decision['suspicious']) {
            return [
                'decision' => $decision,
                'alert' => null,
                'sms' => null,
            ];
        }

        $lockedAt = null;

        if ($decision['action'] === 'lock_account') {
            $lockedAt = now();
            $citizen->forceFill([
                'account_status' => 'locked',
                'risk_level' => $decision['severity'],
            ])->save();
        }

        $alert = FraudAlert::create([
            'citizen_id' => $citizen->id,
            'phone' => $citizen->phone,
            'alert_type' => 'suspicious_ussd_activity',
            'severity' => $decision['severity'],
            'score' => $decision['score'],
            'reason' => $decision['reason'],
            'metadata' => array_merge($activity, ['rules' => $decision['rules']]),
            'account_locked_at' => $lockedAt,
            'status' => 'open',
        ]);

        $sms = SmsMessage::create([
            'citizen_id' => $citizen->id,
            'phone' => $citizen->phone,
            'message' => $this->languageEngine->line('fraud_locked', $citizen->language),
            'language' => $citizen->language,
        ]);

        $this->dispatchSms($sms, $queue);
        $queue ? NotifyAdminOfFraud::dispatch($alert->id) : NotifyAdminOfFraud::dispatchSync($alert->id, true);

        return [
            'decision' => $decision,
            'alert' => $alert->refresh(),
            'sms' => $sms->refresh(),
        ];
    }

    private function dispatchSms(SmsMessage $sms, bool $queue): void
    {
        $queue ? ProcessSmsMessage::dispatch($sms->id) : ProcessSmsMessage::dispatchSync($sms->id);
    }
}
