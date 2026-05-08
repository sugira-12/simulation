<?php

namespace App\Console\Commands;

use App\Jobs\AnalyzeLoanApplication;
use App\Jobs\GenerateDailyReport;
use App\Jobs\ProcessSmsMessage;
use App\Models\AiRecommendation;
use App\Models\EmergencyAlert;
use App\Models\LoanApplication;
use App\Models\SmsMessage;
use App\Models\UssdSession;
use App\Services\CitizenDirectory;
use App\Services\DashboardService;
use App\Services\FraudDetectionService;
use App\Services\LanguageEngine;
use App\Services\LocalAiDecisionEngine;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class EmergencyDemoCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'emergency:demo {--queue : Queue background jobs instead of running them immediately}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run a complete terminal demo of the offline emergency and citizen service platform';

    /**
     * Execute the console command.
     */
    public function handle(
        CitizenDirectory $directory,
        LanguageEngine $languageEngine,
        LocalAiDecisionEngine $engine,
        FraudDetectionService $fraudDetection,
        DashboardService $dashboard,
    ): int {
        $queue = (bool) $this->option('queue');

        $this->info('AI-POWERED OFFLINE EMERGENCY & CITIZEN SERVICE PLATFORM');
        $this->line('Mode: '.($queue ? 'queued jobs' : 'immediate terminal demo'));

        $loanCitizen = $directory->findOrCreate('+250788000111', [
            'name' => 'Aline Uwase',
            'district' => 'Kigali',
            'language' => 'rw',
            'monthly_income' => 150000,
            'dependents' => 2,
            'has_bank_account' => false,
        ]);

        for ($i = 0; $i < 4; $i++) {
            $loanCitizen = $directory->markUsage($loanCitizen);
        }

        UssdSession::create([
            'citizen_id' => $loanCitizen->id,
            'phone' => $loanCitizen->phone,
            'session_code' => 'DEMO-LOAN-'.Str::upper(Str::random(6)),
            'status' => 'active',
            'input_path' => ['*777#', '1', '50000'],
            'selected_service' => 'micro_loan',
            'language' => $loanCitizen->language,
            'district' => $loanCitizen->district,
            'ai_context' => ['demo' => true],
            'started_at' => now(),
            'last_activity_at' => now(),
        ]);

        $loan = LoanApplication::create([
            'citizen_id' => $loanCitizen->id,
            'amount' => 50000,
            'purpose' => 'Emergency food stock',
            'monthly_income' => 150000,
            'dependents' => 2,
            'employment_type' => 'informal',
        ]);

        $queue
            ? AnalyzeLoanApplication::dispatch($loan->id)
            : AnalyzeLoanApplication::dispatchSync($loan->id, true);

        $fraudCitizen = $directory->findOrCreate('+250788000222', [
            'name' => 'Eric Ndayisaba',
            'district' => 'Huye',
            'language' => 'en',
            'monthly_income' => 30000,
            'dependents' => 5,
        ]);

        $fraudResult = $fraudDetection->inspect($fraudCitizen, [
            'amount' => 250000,
            'attempts' => 6,
            'district' => 'Rubavu',
            'new_device' => true,
        ], $queue);

        $emergencyCitizen = $directory->findOrCreate('+250788000333', [
            'name' => 'Chantal Mukamana',
            'district' => 'Musanze',
            'sector' => 'Muhoza',
            'language' => 'rw',
            'monthly_income' => 70000,
        ]);

        $triage = $engine->triageEmergency('fire', 'Fire near the market, people need urgent help');
        $emergency = EmergencyAlert::create([
            'citizen_id' => $emergencyCitizen->id,
            'emergency_type' => 'fire',
            'district' => $emergencyCitizen->district,
            'sector' => $emergencyCitizen->sector,
            'severity' => $triage['severity'],
            'message' => 'Fire near the market, people need urgent help',
            'status' => 'open',
            'ai_recommendation' => $triage['recommendation'],
            'reported_at' => now(),
        ]);

        AiRecommendation::create([
            'citizen_id' => $emergencyCitizen->id,
            'source_type' => 'emergency',
            'source_id' => $emergency->id,
            'language' => $emergencyCitizen->language,
            'recommendation' => $triage['recommendation'],
            'confidence' => $triage['confidence'],
            'rules' => ['fire_keyword', 'critical_priority'],
        ]);

        $emergencySms = SmsMessage::create([
            'citizen_id' => $emergencyCitizen->id,
            'phone' => $emergencyCitizen->phone,
            'message' => $languageEngine->line('emergency_ack', $emergencyCitizen->language, ['severity' => $triage['severity']]),
            'language' => $emergencyCitizen->language,
        ]);

        $queue
            ? ProcessSmsMessage::dispatch($emergencySms->id)
            : ProcessSmsMessage::dispatchSync($emergencySms->id);

        $assistantAnswer = $engine->answerAssistant($loanCitizen, 'How do I apply for a loan offline?', 'en');
        AiRecommendation::create([
            'citizen_id' => $loanCitizen->id,
            'source_type' => 'assistant',
            'source_id' => null,
            'language' => 'en',
            'recommendation' => $assistantAnswer,
            'confidence' => 0.78,
            'rules' => ['loan_keyword', 'offline_assistant'],
        ]);

        $queue ? GenerateDailyReport::dispatch() : GenerateDailyReport::dispatchSync();

        $loan->refresh();
        $this->table(['Demo Feature', 'Result'], [
            ['USSD micro-loan', $queue ? 'Queued for AI analysis' : strtoupper($loan->status).' score '.$loan->score],
            ['Fraud detection', ($fraudResult['alert'] ? 'Alert #'.$fraudResult['alert']->id : 'No alert').' | account '.$fraudCitizen->refresh()->account_status],
            ['Emergency alert', 'Alert #'.$emergency->id.' | severity '.$emergency->severity],
            ['Internet-free assistant', $assistantAnswer],
        ]);

        $snapshot = $dashboard->snapshot();
        $this->table(['Dashboard Metric', 'Value'], [
            ['Active USSD sessions', $snapshot['active_ussd_sessions']],
            ['Fraud attempts', $snapshot['fraud_attempts']],
            ['Locked accounts', $snapshot['locked_accounts']],
            ['Open emergency alerts', $snapshot['open_emergency_alerts']],
            ['Pending queue jobs', $snapshot['queue']['pending_jobs']],
        ]);

        if ($queue) {
            $this->line('Process jobs with: php artisan queue:work --stop-when-empty');
        }

        return self::SUCCESS;
    }
}
