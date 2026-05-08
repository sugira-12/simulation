<?php

namespace App\Jobs;

use App\Models\SmsMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessSmsMessage implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(public int $smsMessageId) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $sms = SmsMessage::find($this->smsMessageId);

        if (! $sms) {
            return;
        }

        $sms->update([
            'status' => 'sent',
            'provider_response' => 'OFFLINE_SMS_GATEWAY: queued for local modem delivery',
            'sent_at' => now(),
        ]);
    }
}
