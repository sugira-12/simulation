<?php

namespace App\Console\Commands;

use App\Jobs\AnalyzeLoanApplication;
use App\Models\LoanApplication;
use App\Services\CitizenDirectory;
use App\Services\LanguageEngine;
use Illuminate\Console\Command;

class LoanApplyCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'loan:apply
        {phone : Citizen phone number}
        {amount : Requested micro-loan amount in RWF}
        {--name=Offline Citizen : Citizen name}
        {--income=0 : Monthly income in RWF}
        {--dependents=0 : Number of dependents}
        {--district=Kigali : Citizen district}
        {--language=auto : en, rw, fr, or auto}
        {--purpose=Emergency micro-loan : Loan purpose}
        {--queue : Send AI analysis and SMS to Laravel queue}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Apply for an offline USSD micro-loan and score it with the local AI rule engine';

    /**
     * Execute the console command.
     */
    public function handle(CitizenDirectory $directory, LanguageEngine $languageEngine): int
    {
        $requestedLanguage = $this->option('language') === 'auto' ? null : (string) $this->option('language');
        $citizen = $directory->findOrCreate((string) $this->argument('phone'), [
            'name' => $this->option('name'),
            'district' => $this->option('district'),
            'language' => $requestedLanguage ?? 'en',
            'monthly_income' => (float) $this->option('income'),
            'dependents' => (int) $this->option('dependents'),
            'has_bank_account' => false,
        ]);

        $citizen->language = $languageEngine->choose($citizen, $requestedLanguage, (string) $this->option('district'));
        $citizen->save();
        $directory->markUsage($citizen);

        $loan = LoanApplication::create([
            'citizen_id' => $citizen->id,
            'amount' => (float) $this->argument('amount'),
            'purpose' => (string) $this->option('purpose'),
            'monthly_income' => (float) $this->option('income'),
            'dependents' => (int) $this->option('dependents'),
            'employment_type' => 'informal',
        ]);

        if ($this->option('queue')) {
            AnalyzeLoanApplication::dispatch($loan->id);
            $this->info($languageEngine->line('loan_console_queued', $citizen->language));
            $this->line($languageEngine->line('loan_console_run_queue', $citizen->language));

            return self::SUCCESS;
        }

        AnalyzeLoanApplication::dispatchSync($loan->id, true);
        $loan->refresh();

        $this->info($languageEngine->line('loan_console_processed', $citizen->language));
        $this->table([$languageEngine->line('loan_console_field', $citizen->language), $languageEngine->line('loan_console_value', $citizen->language)], [
            [$languageEngine->line('loan_console_citizen', $citizen->language), $citizen->name.' ('.$citizen->phone.')'],
            [$languageEngine->line('loan_console_amount', $citizen->language), number_format((float) $loan->amount, 0).' RWF'],
            [$languageEngine->line('loan_console_score', $citizen->language), $loan->score],
            [$languageEngine->line('loan_console_status', $citizen->language), strtoupper($loan->status)],
            [$languageEngine->line('loan_console_risk_band', $citizen->language), $loan->risk_band],
            [$languageEngine->line('loan_console_recommendation', $citizen->language), $loan->recommendation],
        ]);

        return self::SUCCESS;
    }
}
