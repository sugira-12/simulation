<?php

namespace App\Console\Commands;

use App\Services\CitizenDirectory;
use App\Services\FraudDetectionService;
use App\Services\LanguageEngine;
use Illuminate\Console\Command;

class FraudSimulateCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fraud:simulate
        {phone : Citizen phone number}
        {--name=Offline Citizen : Citizen name}
        {--income=50000 : Monthly income in RWF}
        {--district=Kigali : Registered citizen district}
        {--activity-district=Rubavu : District where the suspicious activity happened}
        {--amount=200000 : Suspicious transaction amount}
        {--attempts=5 : Number of rapid attempts}
        {--language=auto : en, rw, fr, or auto}
        {--new-device : Mark activity as coming from a new device}
        {--queue : Queue SMS/admin notification jobs}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Simulate real-time fraud detection, account locking, admin alert, and SMS';

    /**
     * Execute the console command.
     */
    public function handle(
        CitizenDirectory $directory,
        LanguageEngine $languageEngine,
        FraudDetectionService $fraudDetection,
    ): int {
        $requestedLanguage = $this->option('language') === 'auto' ? null : (string) $this->option('language');
        $citizen = $directory->findOrCreate((string) $this->argument('phone'), [
            'name' => $this->option('name'),
            'district' => $this->option('district'),
            'language' => $requestedLanguage ?? 'en',
            'monthly_income' => (float) $this->option('income'),
        ]);

        $citizen->language = $languageEngine->choose($citizen, $requestedLanguage, (string) $this->option('district'));
        $citizen->save();

        $result = $fraudDetection->inspect($citizen, [
            'amount' => (float) $this->option('amount'),
            'attempts' => (int) $this->option('attempts'),
            'district' => (string) $this->option('activity-district'),
            'new_device' => (bool) $this->option('new-device'),
        ], (bool) $this->option('queue'));

        $decision = $result['decision'];

        if (! $result['alert']) {
            $this->info($languageEngine->line('fraud_console_normal', $citizen->language));
        } else {
            $this->warn($languageEngine->line('fraud_console_suspicious', $citizen->language, ['action' => $decision['action']]));
        }

        $this->table([
            $languageEngine->line('loan_console_field', $citizen->language),
            $languageEngine->line('loan_console_value', $citizen->language),
        ], [
            [$languageEngine->line('fraud_console_score', $citizen->language), $decision['score']],
            [$languageEngine->line('fraud_console_severity', $citizen->language), $decision['severity']],
            [$languageEngine->line('fraud_console_reason', $citizen->language), $decision['reason']],
            [$languageEngine->line('fraud_console_account_status', $citizen->language), $citizen->refresh()->account_status],
            [$languageEngine->line('fraud_console_alert_id', $citizen->language), $result['alert']->id ?? 'none'],
            [$languageEngine->line('fraud_console_sms_status', $citizen->language), $result['sms']->status ?? 'not sent'],
        ]);

        if ($this->option('queue')) {
            $this->line($languageEngine->line('fraud_console_run_queue', $citizen->language));
        }

        return self::SUCCESS;
    }
}
