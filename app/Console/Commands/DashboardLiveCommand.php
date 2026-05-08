<?php

namespace App\Console\Commands;

use App\Services\DashboardService;
use Illuminate\Console\Command;

class DashboardLiveCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dashboard:live {--json : Print dashboard snapshot as JSON}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Show terminal dashboard analytics for USSD, fraud, loans, users, heatmaps, and AI recommendations';

    /**
     * Execute the console command.
     */
    public function handle(DashboardService $dashboard): int
    {
        $snapshot = $dashboard->snapshot();

        if ($this->option('json')) {
            $this->line(json_encode($snapshot, JSON_PRETTY_PRINT));

            return self::SUCCESS;
        }

        $this->info('AI-Powered Offline Emergency & Citizen Service Dashboard');
        $this->table(['Metric', 'Value'], [
            ['Active USSD sessions', $snapshot['active_ussd_sessions']],
            ['Locked accounts', $snapshot['locked_accounts']],
            ['Fraud attempts', $snapshot['fraud_attempts']],
            ['Open emergency alerts', $snapshot['open_emergency_alerts']],
            ['Pending queue jobs', $snapshot['queue']['pending_jobs']],
            ['Failed queue jobs', $snapshot['queue']['failed_jobs']],
        ]);

        $this->line('Loan status: '.json_encode($snapshot['loan_status']));
        $this->line('User demographics: '.json_encode($snapshot['user_demographics']));
        $this->line('Heatmap: '.json_encode($snapshot['heatmap']));

        if ($snapshot['ai_recommendations'] !== []) {
            $this->table(['Source', 'Confidence', 'Recommendation'], array_map(
                fn (array $item): array => [$item['source'], $item['confidence'], $item['recommendation']],
                $snapshot['ai_recommendations'],
            ));
        }

        return self::SUCCESS;
    }
}
