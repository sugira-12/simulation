<?php

namespace App\Console\Commands;

use App\Jobs\AnalyzeLoanApplication;
use App\Jobs\ProcessSmsMessage;
use App\Models\AiRecommendation;
use App\Models\EmergencyAlert;
use App\Models\LoanApplication;
use App\Models\SmsMessage;
use App\Models\UssdSession;
use App\Services\CitizenDirectory;
use App\Services\LanguageEngine;
use App\Services\LocalAiDecisionEngine;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class UssdSessionCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ussd:session
        {phone : Citizen phone number}
        {inputs?* : Optional USSD inputs, for example: 1 50000}
        {--name=Offline Citizen : Citizen name}
        {--district=Kigali : Citizen district}
        {--language=auto : en, rw, fr, or auto}
        {--income=0 : Monthly income for loan scoring}
        {--dependents=0 : Number of dependents}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Simulate an offline USSD citizen-service session from the terminal';

    /**
     * Execute the console command.
     */
    public function handle(
        CitizenDirectory $directory,
        LanguageEngine $languageEngine,
        LocalAiDecisionEngine $engine,
    ): int {
        $requestedLanguage = $this->option('language') === 'auto' ? null : (string) $this->option('language');
        $citizen = $directory->findOrCreate((string) $this->argument('phone'), [
            'name' => $this->option('name'),
            'district' => $this->option('district'),
            'language' => $requestedLanguage ?? 'en',
            'monthly_income' => (float) $this->option('income'),
            'dependents' => (int) $this->option('dependents'),
            'has_bank_account' => false,
        ]);

        $citizen = $directory->markUsage($citizen);
        $language = $languageEngine->choose($citizen, $requestedLanguage, (string) $this->option('district'));
        $inputs = (array) ($this->argument('inputs') ?? []);
        $selected = $this->serviceFromInput($inputs[0] ?? null);

        $session = UssdSession::create([
            'citizen_id' => $citizen->id,
            'phone' => $citizen->phone,
            'session_code' => 'USSD-'.Str::upper(Str::random(8)),
            'status' => $inputs === [] ? 'active' : 'completed',
            'input_path' => $inputs,
            'selected_service' => $selected,
            'language' => $language,
            'district' => $citizen->district,
            'ai_context' => ['source' => 'terminal_ussd'],
            'started_at' => now(),
            'last_activity_at' => now(),
            'ended_at' => $inputs === [] ? null : now(),
        ]);

        $this->info($languageEngine->line('ussd_console_session', $language).': '.$session->session_code);

        if ($inputs === []) {
            $this->line($languageEngine->line('menu', $language));

            return self::SUCCESS;
        }

        if ($selected === 'micro_loan') {
            $amount = (float) ($inputs[1] ?? 50000);
            $loan = LoanApplication::create([
                'citizen_id' => $citizen->id,
                'amount' => $amount,
                'purpose' => 'USSD micro-loan',
                'monthly_income' => (float) $this->option('income'),
                'dependents' => (int) $this->option('dependents'),
                'employment_type' => 'informal',
            ]);

            AnalyzeLoanApplication::dispatchSync($loan->id, true);
            $loan->refresh();
            $this->line($languageEngine->line('ussd_console_loan_status', $language).': '.strtoupper($loan->status).' | '.$languageEngine->line('score_label', $language).': '.$loan->score);
        } elseif ($selected === 'emergency') {
            $message = implode(' ', array_slice($inputs, 1)) ?: 'USSD emergency reported';
            $triage = $engine->triageEmergency('ussd', $message);
            $alert = EmergencyAlert::create([
                'citizen_id' => $citizen->id,
                'emergency_type' => 'ussd',
                'district' => $citizen->district,
                'sector' => $citizen->sector,
                'severity' => $triage['severity'],
                'message' => $message,
                'status' => 'open',
                'ai_recommendation' => $triage['recommendation'],
                'reported_at' => now(),
            ]);

            AiRecommendation::create([
                'citizen_id' => $citizen->id,
                'source_type' => 'emergency',
                'source_id' => $alert->id,
                'language' => $language,
                'recommendation' => $triage['recommendation'],
                'confidence' => $triage['confidence'],
                'rules' => ['ussd_triage', 'keyword_severity'],
            ]);

            $sms = SmsMessage::create([
                'citizen_id' => $citizen->id,
                'phone' => $citizen->phone,
                'message' => $languageEngine->line('emergency_ack', $language, ['severity' => $triage['severity']]),
                'language' => $language,
            ]);
            ProcessSmsMessage::dispatchSync($sms->id);
            $this->line($languageEngine->line('ussd_console_emergency_status', $language).': #'.$alert->id.' | '.$languageEngine->line('priority_label', $language).': '.$triage['severity']);
        } else {
            $question = implode(' ', array_slice($inputs, 1)) ?: 'What can this system do offline?';
            $answer = $engine->answerAssistant($citizen, $question, $language);
            $this->line($answer);
        }

        return self::SUCCESS;
    }

    private function serviceFromInput(?string $input): string
    {
        return match ($input) {
            '1' => 'micro_loan',
            '2' => 'emergency',
            '3' => 'assistant',
            default => 'menu',
        };
    }
}
