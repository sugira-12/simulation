<?php

namespace Database\Seeders;

use App\Models\AiRecommendation;
use App\Models\Citizen;
use App\Models\EmergencyAlert;
use App\Models\UssdSession;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $aline = Citizen::updateOrCreate(
            ['phone' => '+250788000111'],
            [
                'name' => 'Aline Uwase',
                'district' => 'Kigali',
                'sector' => 'Nyarugenge',
                'language' => 'rw',
                'monthly_income' => 150000,
                'dependents' => 2,
                'has_bank_account' => false,
                'usage_count' => 5,
                'last_seen_at' => now(),
            ],
        );

        $eric = Citizen::updateOrCreate(
            ['phone' => '+250788000222'],
            [
                'name' => 'Eric Ndayisaba',
                'district' => 'Huye',
                'language' => 'rw',
                'monthly_income' => 30000,
                'dependents' => 5,
                'has_bank_account' => false,
                'usage_count' => 1,
                'last_seen_at' => now(),
            ],
        );

        UssdSession::updateOrCreate(
            ['session_code' => 'SEED-USSD-001'],
            [
                'citizen_id' => $aline->id,
                'phone' => $aline->phone,
                'status' => 'active',
                'input_path' => ['*777#', '1'],
                'selected_service' => 'micro_loan',
                'language' => $aline->language,
                'district' => $aline->district,
                'ai_context' => ['seed' => true],
                'started_at' => now(),
                'last_activity_at' => now(),
            ],
        );

        $alert = EmergencyAlert::updateOrCreate(
            ['citizen_id' => $eric->id, 'message' => 'Flooding near the bridge'],
            [
                'emergency_type' => 'flood',
                'district' => $eric->district,
                'severity' => 'high',
                'status' => 'open',
                'ai_recommendation' => 'Route to district emergency officer and send SMS confirmation.',
                'reported_at' => now(),
            ],
        );

        AiRecommendation::updateOrCreate(
            ['source_type' => 'emergency', 'source_id' => $alert->id],
            [
                'citizen_id' => $eric->id,
                'language' => $eric->language,
                'recommendation' => 'Prioritize flood response and keep the citizen reachable by SMS.',
                'confidence' => 0.82,
                'rules' => ['seed_emergency', 'flood_keyword'],
            ],
        );
    }
}
