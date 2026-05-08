<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\AnalyzeLoanApplication;
use App\Jobs\ProcessSmsMessage;
use App\Models\AiRecommendation;
use App\Models\EmergencyAlert;
use App\Models\LoanApplication;
use App\Models\SmsMessage;
use App\Services\CitizenDirectory;
use App\Services\DashboardService;
use App\Services\FraudDetectionService;
use App\Services\LanguageEngine;
use App\Services\LocalAiDecisionEngine;
use App\Services\UssdGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CitizenServiceController extends Controller
{
    public function dashboard(DashboardService $dashboard): JsonResponse
    {
        return response()->json($dashboard->snapshot());
    }

    public function ussdCallback(Request $request, UssdGatewayService $gateway)
    {
        $phone = (string) ($request->input('phone') ?? $request->input('phoneNumber') ?? '');
        $shortCode = (string) ($request->input('code') ?? $request->input('serviceCode') ?? config('ussd.short_code'));

        if ($phone === '') {
            return response('END Phone number is required.', 422, ['Content-Type' => 'text/plain']);
        }

        $result = $gateway->handle($phone, $shortCode, (string) $request->input('text', ''), [
            'session_id' => $request->input('session_id') ?? $request->input('sessionId'),
            'name' => $request->input('name', 'Offline Citizen'),
            'district' => $request->input('district', 'Kigali'),
            'language' => $request->input('language', 'auto'),
            'monthly_income' => (float) $request->input('monthly_income', 0),
            'dependents' => (int) $request->input('dependents', 0),
            'queue' => (bool) $request->boolean('queue'),
            'source' => 'api_ussd_callback',
        ]);

        return response($result['ussd'], 200, ['Content-Type' => 'text/plain']);
    }

    public function applyLoan(
        Request $request,
        CitizenDirectory $directory,
        LanguageEngine $languageEngine,
    ): JsonResponse {
        $data = $request->validate([
            'phone' => ['required', 'string'],
            'name' => ['sometimes', 'string'],
            'amount' => ['required', 'numeric', 'min:1'],
            'monthly_income' => ['sometimes', 'numeric', 'min:0'],
            'dependents' => ['sometimes', 'integer', 'min:0'],
            'district' => ['sometimes', 'string'],
            'language' => ['sometimes', 'in:auto,en,rw,fr'],
            'purpose' => ['sometimes', 'string'],
            'queue' => ['sometimes', 'boolean'],
        ]);

        $requestedLanguage = ($data['language'] ?? 'auto') === 'auto' ? null : $data['language'];
        $citizen = $directory->findOrCreate($data['phone'], [
            'name' => $data['name'] ?? 'Offline Citizen',
            'district' => $data['district'] ?? 'Kigali',
            'language' => $requestedLanguage ?? 'en',
            'monthly_income' => $data['monthly_income'] ?? 0,
            'dependents' => $data['dependents'] ?? 0,
            'has_bank_account' => false,
        ]);

        $citizen->language = $languageEngine->choose($citizen, $requestedLanguage, $data['district'] ?? null);
        $citizen->save();
        $directory->markUsage($citizen);

        $loan = LoanApplication::create([
            'citizen_id' => $citizen->id,
            'amount' => $data['amount'],
            'purpose' => $data['purpose'] ?? 'Emergency micro-loan',
            'monthly_income' => $data['monthly_income'] ?? $citizen->monthly_income,
            'dependents' => $data['dependents'] ?? $citizen->dependents,
            'employment_type' => 'informal',
        ]);

        if ((bool) ($data['queue'] ?? false)) {
            AnalyzeLoanApplication::dispatch($loan->id);

            return response()->json([
                'message' => 'Loan queued for local AI analysis.',
                'loan_application_id' => $loan->id,
            ], 202);
        }

        AnalyzeLoanApplication::dispatchSync($loan->id, true);

        return response()->json([
            'message' => 'Loan processed by local AI rule engine.',
            'loan' => $loan->refresh(),
        ]);
    }

    public function simulateFraud(
        Request $request,
        CitizenDirectory $directory,
        LanguageEngine $languageEngine,
        FraudDetectionService $fraudDetection,
    ): JsonResponse {
        $data = $request->validate([
            'phone' => ['required', 'string'],
            'name' => ['sometimes', 'string'],
            'monthly_income' => ['sometimes', 'numeric', 'min:0'],
            'district' => ['sometimes', 'string'],
            'activity_district' => ['sometimes', 'string'],
            'amount' => ['required', 'numeric', 'min:0'],
            'attempts' => ['sometimes', 'integer', 'min:1'],
            'new_device' => ['sometimes', 'boolean'],
            'language' => ['sometimes', 'in:auto,en,rw,fr'],
            'queue' => ['sometimes', 'boolean'],
        ]);

        $requestedLanguage = ($data['language'] ?? 'auto') === 'auto' ? null : $data['language'];
        $citizen = $directory->findOrCreate($data['phone'], [
            'name' => $data['name'] ?? 'Offline Citizen',
            'district' => $data['district'] ?? 'Kigali',
            'language' => $requestedLanguage ?? 'en',
            'monthly_income' => $data['monthly_income'] ?? 0,
        ]);

        $citizen->language = $languageEngine->choose($citizen, $requestedLanguage, $data['district'] ?? null);
        $citizen->save();

        $result = $fraudDetection->inspect($citizen, [
            'amount' => $data['amount'],
            'attempts' => $data['attempts'] ?? 1,
            'district' => $data['activity_district'] ?? $citizen->district,
            'new_device' => $data['new_device'] ?? false,
        ], (bool) ($data['queue'] ?? false));

        return response()->json($result, $result['alert'] ? 201 : 200);
    }

    public function askAssistant(
        Request $request,
        CitizenDirectory $directory,
        LanguageEngine $languageEngine,
        LocalAiDecisionEngine $engine,
    ): JsonResponse {
        $data = $request->validate([
            'phone' => ['required', 'string'],
            'question' => ['required', 'string'],
            'name' => ['sometimes', 'string'],
            'district' => ['sometimes', 'string'],
            'language' => ['sometimes', 'in:auto,en,rw,fr'],
        ]);

        $requestedLanguage = ($data['language'] ?? 'auto') === 'auto' ? null : $data['language'];
        $citizen = $directory->findOrCreate($data['phone'], [
            'name' => $data['name'] ?? 'Offline Citizen',
            'district' => $data['district'] ?? 'Kigali',
            'language' => $requestedLanguage ?? 'en',
        ]);
        $language = $languageEngine->choose($citizen, $requestedLanguage, $data['district'] ?? null);
        $answer = $engine->answerAssistant($citizen, $data['question'], $language);

        AiRecommendation::create([
            'citizen_id' => $citizen->id,
            'source_type' => 'assistant',
            'source_id' => null,
            'language' => $language,
            'recommendation' => $answer,
            'confidence' => 0.78,
            'rules' => ['keyword_router', 'offline_rule_base'],
        ]);

        return response()->json([
            'answer' => $answer,
            'language' => $language,
        ]);
    }

    public function reportEmergency(
        Request $request,
        CitizenDirectory $directory,
        LanguageEngine $languageEngine,
        LocalAiDecisionEngine $engine,
    ): JsonResponse {
        $data = $request->validate([
            'phone' => ['required', 'string'],
            'name' => ['sometimes', 'string'],
            'emergency_type' => ['required', 'string'],
            'message' => ['required', 'string'],
            'district' => ['sometimes', 'string'],
            'sector' => ['sometimes', 'string'],
            'latitude' => ['sometimes', 'numeric'],
            'longitude' => ['sometimes', 'numeric'],
            'language' => ['sometimes', 'in:auto,en,rw,fr'],
            'queue' => ['sometimes', 'boolean'],
        ]);

        $requestedLanguage = ($data['language'] ?? 'auto') === 'auto' ? null : $data['language'];
        $citizen = $directory->findOrCreate($data['phone'], [
            'name' => $data['name'] ?? 'Offline Citizen',
            'district' => $data['district'] ?? 'Kigali',
            'sector' => $data['sector'] ?? null,
            'language' => $requestedLanguage ?? 'en',
        ]);
        $language = $languageEngine->choose($citizen, $requestedLanguage, $data['district'] ?? null);
        $triage = $engine->triageEmergency($data['emergency_type'], $data['message']);

        $alert = EmergencyAlert::create([
            'citizen_id' => $citizen->id,
            'emergency_type' => $data['emergency_type'],
            'district' => $data['district'] ?? $citizen->district,
            'sector' => $data['sector'] ?? $citizen->sector,
            'severity' => $triage['severity'],
            'message' => $data['message'],
            'status' => 'open',
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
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
            'rules' => ['api_triage', 'keyword_severity'],
        ]);

        $sms = SmsMessage::create([
            'citizen_id' => $citizen->id,
            'phone' => $citizen->phone,
            'message' => $languageEngine->line('emergency_ack', $language, ['severity' => $triage['severity']]),
            'language' => $language,
        ]);

        (bool) ($data['queue'] ?? false)
            ? ProcessSmsMessage::dispatch($sms->id)
            : ProcessSmsMessage::dispatchSync($sms->id);

        return response()->json([
            'message' => 'Emergency alert recorded offline.',
            'alert' => $alert->refresh(),
            'sms' => $sms->refresh(),
        ], 201);
    }
}
