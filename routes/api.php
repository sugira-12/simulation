<?php

use App\Http\Controllers\Api\CitizenServiceController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', [CitizenServiceController::class, 'dashboard']);
Route::post('/ussd/callback', [CitizenServiceController::class, 'ussdCallback']);
Route::post('/loans/apply', [CitizenServiceController::class, 'applyLoan']);
Route::post('/fraud/simulate', [CitizenServiceController::class, 'simulateFraud']);
Route::post('/assistant/ask', [CitizenServiceController::class, 'askAssistant']);
Route::post('/emergencies/report', [CitizenServiceController::class, 'reportEmergency']);
