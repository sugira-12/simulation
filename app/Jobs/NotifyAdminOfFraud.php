<?php

namespace App\Jobs;

use App\Models\AiRecommendation;
use App\Models\FraudAlert;
use App\Models\SmsMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class NotifyAdminOfFraud implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public int $fraudAlertId,
        public bool $sendSmsNow = false,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $alert = FraudAlert::with('citizen')->find($this->fraudAlertId);

        if (! $alert) {
            return;
        }

        $message = 'ADMIN ALERT: '.$alert->severity.' fraud score '.$alert->score
            .' for '.$alert->phone.'. Reason: '.$alert->reason;

        AiRecommendation::create([
            'citizen_id' => $alert->citizen_id,
            'source_type' => 'fraud',
            'source_id' => $alert->id,
            'language' => $alert->citizen?->language ?? 'en',
            'recommendation' => 'Lock account, verify citizen identity, and review the USSD activity metadata.',
            'confidence' => min(0.95, $alert->score / 100),
            'rules' => $alert->metadata['rules'] ?? [],
        ]);

        $sms = SmsMessage::create([
            'citizen_id' => null,
            'phone' => 'ADMIN',
            'message' => $message,
            'language' => 'en',
        ]);

        $this->sendSmsNow
            ? ProcessSmsMessage::dispatchSync($sms->id)
            : ProcessSmsMessage::dispatch($sms->id);
    }
}
