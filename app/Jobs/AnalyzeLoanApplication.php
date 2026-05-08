<?php

namespace App\Jobs;

use App\Models\AiRecommendation;
use App\Models\LoanApplication;
use App\Models\SmsMessage;
use App\Services\LanguageEngine;
use App\Services\LocalAiDecisionEngine;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AnalyzeLoanApplication implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public int $loanApplicationId,
        public bool $sendSmsNow = false,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(LocalAiDecisionEngine $engine, LanguageEngine $language): void
    {
        $loan = LoanApplication::with('citizen')->find($this->loanApplicationId);

        if (! $loan || ! $loan->citizen) {
            return;
        }

        $decision = $engine->scoreLoan($loan->citizen, (float) $loan->amount, [
            'monthly_income' => $loan->monthly_income,
            'dependents' => $loan->dependents,
        ]);

        $loan->update([
            'score' => $decision['score'],
            'status' => $decision['status'],
            'risk_band' => $decision['risk_band'],
            'rules' => $decision['rules'],
            'recommendation' => $decision['recommendation'],
            'processed_at' => now(),
        ]);

        AiRecommendation::create([
            'citizen_id' => $loan->citizen_id,
            'source_type' => 'loan',
            'source_id' => $loan->id,
            'language' => $loan->citizen->language,
            'recommendation' => $decision['recommendation'],
            'confidence' => $decision['confidence'],
            'rules' => $decision['rules'],
        ]);

        $lineKey = match ($decision['status']) {
            'approved' => 'loan_approved',
            'review' => 'loan_review',
            default => 'loan_declined',
        };

        $sms = SmsMessage::create([
            'citizen_id' => $loan->citizen_id,
            'phone' => $loan->citizen->phone,
            'message' => $language->line($lineKey, $loan->citizen->language, ['score' => $decision['score']]),
            'language' => $loan->citizen->language,
        ]);

        $this->sendSmsNow
            ? ProcessSmsMessage::dispatchSync($sms->id)
            : ProcessSmsMessage::dispatch($sms->id);
    }
}
