<?php

namespace App\Services;

use App\Jobs\AnalyzeLoanApplication;
use App\Jobs\ProcessSmsMessage;
use App\Models\AiRecommendation;
use App\Models\EmergencyAlert;
use App\Models\LoanApplication;
use App\Models\SmsMessage;
use App\Models\UssdSession;
use Illuminate\Support\Str;

class UssdGatewayService
{
    public function __construct(
        private readonly CitizenDirectory $directory,
        private readonly LanguageEngine $languageEngine,
        private readonly LocalAiDecisionEngine $engine,
        private readonly DashboardService $dashboard,
    ) {}

    /**
     * @param  array<int, string>|string|null  $inputPath
     * @param  array<string, mixed>  $profile
     * @return array<string, mixed>
     */
    public function handle(string $phone, string $shortCode, array|string|null $inputPath = null, array $profile = []): array
    {
        $expectedCode = config('ussd.short_code', '*182#');

        if ($shortCode !== $expectedCode) {
            return [
                'continue' => false,
                'reset_input' => false,
                'ussd' => 'END '.$this->t('invalid_code', 'en', ['short_code' => $expectedCode]),
                'message' => $this->t('invalid_code', 'en', ['short_code' => $expectedCode]),
                'session' => null,
            ];
        }

        $path = $this->normalizeInputPath($inputPath);
        $requestedLanguage = ($profile['language'] ?? 'auto') === 'auto' ? null : ($profile['language'] ?? null);
        $citizen = $this->directory->findOrCreate($phone, [
            'name' => $profile['name'] ?? 'Offline Citizen',
            'district' => $profile['district'] ?? 'Kigali',
            'sector' => $profile['sector'] ?? null,
            'language' => $requestedLanguage,
            'monthly_income' => (float) ($profile['monthly_income'] ?? 0),
            'dependents' => (int) ($profile['dependents'] ?? 0),
            'has_bank_account' => false,
        ]);

        $citizen = $this->directory->markUsage($citizen);
        $language = $this->languageEngine->choose($citizen, $requestedLanguage, $profile['district'] ?? null);
        $citizen->forceFill(['language' => $language])->save();

        if (($path[0] ?? null) === '4' && isset($path[1]) && $this->languageFromInput($path[1])) {
            $language = $this->languageFromInput($path[1]);
            $citizen->forceFill(['language' => $language])->save();
            $remainingPath = array_slice($path, 2);

            if ($remainingPath === []) {
                $session = $this->saveSession($citizen, $shortCode, $path, 'language', $profile);

                return $this->continue(
                    $this->mainMenu($shortCode, $language, $this->t('language_changed', $language, ['language' => $this->languageName($language)])),
                    $session,
                    resetInput: true,
                );
            }

            $path = $remainingPath;
        }

        $selectedService = $this->serviceFromInput($path[0] ?? null);
        $session = $this->saveSession($citizen, $shortCode, $path, $selectedService, $profile);

        if ($path === []) {
            return $this->continue($this->mainMenu($shortCode, $language), $session);
        }

        return match ($selectedService) {
            'micro_loan' => $this->handleLoan($session, $path, $profile),
            'emergency' => $this->handleEmergency($session, $path, $language, $profile),
            'assistant' => $this->handleAssistant($session, $path, $language),
            'language' => $this->handleLanguage($session, $path),
            'dashboard' => $this->handleDashboard($session),
            'exit' => $this->end($session, $this->t('exit', $language, ['short_code' => $shortCode])),
            default => $this->continue($this->mainMenu($shortCode, $language, $this->t('invalid_option', $language)), $session),
        };
    }

    /**
     * @param  array<int, string>|string|null  $inputPath
     * @return array<int, string>
     */
    private function normalizeInputPath(array|string|null $inputPath): array
    {
        if (is_string($inputPath)) {
            $inputPath = $inputPath === '' ? [] : explode('*', $inputPath);
        }

        return array_values(array_filter(
            array_map(fn ($value): string => trim((string) $value), $inputPath ?? []),
            fn (string $value): bool => $value !== '',
        ));
    }

    private function saveSession(object $citizen, string $shortCode, array $path, string $selectedService, array $profile): UssdSession
    {
        $sessionCode = (string) ($profile['session_id'] ?? 'USSD-'.Str::upper(Str::random(8)));
        $existingSession = UssdSession::where('session_code', $sessionCode)->first();
        $existingContext = is_array($existingSession?->ai_context) ? $existingSession->ai_context : [];

        $aiContext = array_merge($existingContext, [
            'short_code' => $shortCode,
            'source' => $profile['source'] ?? 'ussd_gateway',
        ]);

        return UssdSession::updateOrCreate(
            ['session_code' => $sessionCode],
            [
                'citizen_id' => $citizen->id,
                'phone' => $citizen->phone,
                'status' => $path === [] ? 'active' : 'active',
                'input_path' => $path,
                'selected_service' => $selectedService,
                'language' => $citizen->language,
                'district' => $citizen->district,
                'ai_context' => $aiContext,
                'started_at' => now(),
                'last_activity_at' => now(),
                'ended_at' => null,
            ],
        );
    }

    private function mainMenu(string $shortCode, string $language, ?string $notice = null): string
    {
        $menu = $this->t('ussd_menu', $language, ['short_code' => $shortCode]);

        return $notice ? $notice."\n".$menu : $menu;
    }

    private function handleLoan(UssdSession $session, array $path, array $profile): array
    {
        $language = $session->language;
        $context = is_array($session->ai_context) ? $session->ai_context : [];
        $draft = $context['loan_flow'] ?? [
            'step' => 'income',
            'monthly_income' => null,
            'dependents' => null,
        ];
        $stepCount = count($path) - 1;
        $input = $stepCount > 0 ? (string) $path[array_key_last($path)] : null;
        $step = match (true) {
            $stepCount <= 1 => 'income',
            $stepCount === 2 => 'dependents',
            default => 'amount',
        };

        if ($input === null) {
            return $this->continue($this->loanPromptForStep($step, $language), $session);
        }

        if ($input === '0') {
            $this->clearLoanDraft($session, $context);

            return $this->continue($this->mainMenu(config('ussd.short_code'), $language), $session);
        }

        if ($step === 'income') {
            $monthlyIncome = (float) $input;

            if ($monthlyIncome <= 0) {
                return $this->continue($this->t('invalid_income', $language), $session);
            }

            $draft['monthly_income'] = $monthlyIncome;
            $draft['step'] = 'dependents';
            $this->storeLoanDraft($session, $context, $draft, $path, $profile);

            return $this->continue($this->t('loan_dependents_prompt', $language), $session);
        }

        if ($step === 'dependents') {
            $dependents = (int) $input;

            if ($dependents < 0) {
                return $this->continue($this->t('invalid_dependents', $language), $session);
            }

            $draft['dependents'] = $dependents;
            $draft['step'] = 'amount';
            $this->storeLoanDraft($session, $context, $draft, $path, $profile);

            return $this->continue($this->t('loan_amount_prompt', $language), $session);
        }

        $amount = (float) $input;

        if ($amount <= 0) {
            return $this->continue($this->t('invalid_amount', $language), $session);
        }

        $monthlyIncome = (float) ($draft['monthly_income'] ?? $profile['monthly_income'] ?? $session->citizen?->monthly_income ?? 0);
        $dependents = (int) ($draft['dependents'] ?? $profile['dependents'] ?? $session->citizen?->dependents ?? 0);

        $loan = LoanApplication::create([
            'citizen_id' => $session->citizen_id,
            'amount' => $amount,
            'purpose' => 'USSD micro-loan',
            'monthly_income' => $monthlyIncome,
            'dependents' => $dependents,
            'employment_type' => 'informal',
        ]);

        $this->clearLoanDraft($session, $context);

        if ((bool) ($profile['queue'] ?? false)) {
            AnalyzeLoanApplication::dispatch($loan->id);

            return $this->end($session, $this->t('loan_queued_ussd', $language));
        }

        AnalyzeLoanApplication::dispatchSync($loan->id, true);
        $loan->refresh();

        return $this->end($session, $this->t('loan_status_ussd', $language, [
            'status' => $this->statusName($loan->status, $language),
            'score' => $loan->score,
            'recommendation' => $this->loanRecommendation($loan->status, (float) $loan->amount, (int) $loan->score, $language),
        ]));
    }

    private function loanPromptForStep(string $step, string $language): string
    {
        return match ($step) {
            'dependents' => $this->t('loan_dependents_prompt', $language),
            'amount' => $this->t('loan_amount_prompt', $language),
            default => $this->t('loan_income_prompt', $language),
        };
    }

    private function storeLoanDraft(UssdSession $session, array $context, array $draft, array $path, array $profile): void
    {
        $context['loan_flow'] = $draft;

        $session->forceFill([
            'input_path' => $path,
            'language' => $session->language,
            'district' => $session->district,
            'ai_context' => array_merge($context, [
                'short_code' => $profile['short_code'] ?? config('ussd.short_code'),
                'source' => $profile['source'] ?? 'ussd_gateway',
            ]),
            'last_activity_at' => now(),
        ])->save();
    }

    private function clearLoanDraft(UssdSession $session, array $context): void
    {
        unset($context['loan_flow']);

        $session->forceFill([
            'ai_context' => $context,
            'last_activity_at' => now(),
        ])->save();
    }

    private function handleEmergency(UssdSession $session, array $path, string $language, array $profile): array
    {
        if (! isset($path[1])) {
            return $this->continue($this->t('emergency_type_prompt', $language), $session);
        }

        if (! isset($path[2])) {
            return $this->continue($this->t('emergency_describe_prompt', $language), $session);
        }

        $type = $this->emergencyType($path[1]);
        $message = $path[2];
        $triage = $this->engine->triageEmergency($type, $message);

        $alert = EmergencyAlert::create([
            'citizen_id' => $session->citizen_id,
            'emergency_type' => $type,
            'district' => $session->citizen?->district ?? 'Kigali',
            'sector' => $session->citizen?->sector,
            'severity' => $triage['severity'],
            'message' => $message,
            'status' => 'open',
            'ai_recommendation' => $triage['recommendation'],
            'reported_at' => now(),
        ]);

        AiRecommendation::create([
            'citizen_id' => $session->citizen_id,
            'source_type' => 'emergency',
            'source_id' => $alert->id,
            'language' => $language,
            'recommendation' => $triage['recommendation'],
            'confidence' => $triage['confidence'],
            'rules' => ['ussd_short_code', 'keyword_severity'],
        ]);

        $sms = SmsMessage::create([
            'citizen_id' => $session->citizen_id,
            'phone' => $session->phone,
            'message' => $this->languageEngine->line('emergency_ack', $language, [
                'severity' => $this->severityName((string) $triage['severity'], $language),
            ]),
            'language' => $language,
        ]);

        (bool) ($profile['queue'] ?? false)
            ? ProcessSmsMessage::dispatch($sms->id)
            : ProcessSmsMessage::dispatchSync($sms->id);

        return $this->end($session, $this->t('emergency_received', $language, [
            'id' => $alert->id,
            'severity' => $this->severityName((string) $triage['severity'], $language),
        ]));
    }

    private function handleAssistant(UssdSession $session, array $path, string $language): array
    {
        if (! isset($path[1])) {
            return $this->continue($this->t('assistant_question_prompt', $language), $session);
        }

        $answer = $this->engine->answerAssistant($session->citizen, $path[1], $language);

        AiRecommendation::create([
            'citizen_id' => $session->citizen_id,
            'source_type' => 'assistant',
            'source_id' => null,
            'language' => $language,
            'recommendation' => $answer,
            'confidence' => 0.78,
            'rules' => ['ussd_short_code', 'keyword_router'],
        ]);

        return $this->end($session, $answer);
    }

    private function handleLanguage(UssdSession $session, array $path): array
    {
        $currentLanguage = $session->language;

        if (! isset($path[1])) {
            return $this->continue($this->t('language_prompt', $currentLanguage), $session);
        }

        $language = match ($path[1]) {
            '1', 'en' => 'en',
            '2', 'rw' => 'rw',
            '3', 'fr' => 'fr',
            default => null,
        };

        if (! $language) {
            return $this->continue($this->t('language_invalid', $currentLanguage), $session);
        }

        $session->citizen?->forceFill(['language' => $language])->save();
        $session->forceFill(['language' => $language])->save();

        return $this->continue(
            $this->mainMenu(config('ussd.short_code'), $language, $this->t('language_changed', $language, ['language' => $this->languageName($language)])),
            $session,
            resetInput: true,
        );
    }

    private function handleDashboard(UssdSession $session): array
    {
        $snapshot = $this->dashboard->snapshot();

        return $this->end(
            $session,
            $this->t('dashboard_summary', $session->language, [
                'sessions' => $snapshot['active_ussd_sessions'],
                'fraud' => $snapshot['fraud_attempts'],
                'emergencies' => $snapshot['open_emergency_alerts'],
            ]),
        );
    }

    /**
     * @param  array<string, string|int|float>  $replace
     */
    private function t(string $key, string $language, array $replace = []): string
    {
        return $this->languageEngine->line($key, $language, $replace);
    }

    private function continue(string $message, UssdSession $session, bool $resetInput = false): array
    {
        $session->update([
            'status' => 'active',
            'last_activity_at' => now(),
            'ended_at' => null,
        ]);

        return [
            'continue' => true,
            'reset_input' => $resetInput,
            'ussd' => 'CON '.$message,
            'message' => $message,
            'session' => $session->refresh(),
        ];
    }

    private function end(UssdSession $session, string $message): array
    {
        $session->update([
            'status' => 'completed',
            'last_activity_at' => now(),
            'ended_at' => now(),
        ]);

        return [
            'continue' => false,
            'reset_input' => false,
            'ussd' => 'END '.$message,
            'message' => $message,
            'session' => $session->refresh(),
        ];
    }

    private function serviceFromInput(?string $input): string
    {
        return match ($input) {
            '1' => 'micro_loan',
            '2' => 'emergency',
            '3' => 'assistant',
            '4' => 'language',
            '5' => 'dashboard',
            '0' => 'exit',
            default => 'menu',
        };
    }

    private function languageFromInput(string $input): ?string
    {
        return match ($input) {
            '1', 'en' => 'en',
            '2', 'rw' => 'rw',
            '3', 'fr' => 'fr',
            default => null,
        };
    }

    private function languageName(string $language): string
    {
        return match ($language) {
            'rw' => 'Kinyarwanda',
            'fr' => 'French',
            default => 'English',
        };
    }

    private function statusName(string $status, string $language): string
    {
        return match ($status) {
            'approved' => $this->t('status_approved', $language),
            'review' => $this->t('status_review', $language),
            default => $this->t('status_declined', $language),
        };
    }

    private function loanRecommendation(string $status, float $amount, int $score, string $language): string
    {
        return match ($status) {
            'approved' => $this->t('loan_recommendation_approved', $language, [
                'amount' => number_format($amount, 0),
            ]),
            'review' => $this->t('loan_recommendation_review', $language, [
                'score' => $score,
            ]),
            default => $this->t('loan_recommendation_declined', $language),
        };
    }

    private function severityName(string $severity, string $language): string
    {
        return match ($severity) {
            'critical' => $this->t('severity_critical', $language),
            'high' => $this->t('severity_high', $language),
            'medium' => $this->t('severity_medium', $language),
            default => $this->t('severity_low', $language),
        };
    }

    private function emergencyType(string $input): string
    {
        return match ($input) {
            '1' => 'fire',
            '2' => 'medical',
            '3' => 'flood',
            '4' => 'security',
            default => Str::lower($input),
        };
    }
}
