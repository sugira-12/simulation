<?php

namespace App\Jobs;

use App\Models\AiRecommendation;
use App\Services\DashboardService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateDailyReport implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct() {}

    /**
     * Execute the job.
     */
    public function handle(DashboardService $dashboard): void
    {
        $snapshot = $dashboard->snapshot();

        AiRecommendation::create([
            'source_type' => 'report',
            'source_id' => null,
            'language' => 'en',
            'recommendation' => 'Daily offline report: '.$snapshot['active_ussd_sessions']
                .' active USSD sessions, '.$snapshot['fraud_attempts']
                .' fraud attempts, '.$snapshot['open_emergency_alerts'].' open emergency alerts.',
            'confidence' => 0.90,
            'rules' => [
                'loan_status' => $snapshot['loan_status'],
                'queue' => $snapshot['queue'],
            ],
        ]);
    }
}
