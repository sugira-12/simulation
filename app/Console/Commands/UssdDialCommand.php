<?php

namespace App\Console\Commands;

use App\Services\UssdGatewayService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class UssdDialCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ussd:dial
        {phone : Citizen phone number}
        {code : USSD short code to dial, for example *182#}
        {inputs?* : Optional menu path, for example: 1 50000}
        {--name=Offline Citizen : Citizen name}
        {--district=Kigali : Citizen district}
        {--language=auto : en, rw, fr, or auto}
        {--income=0 : Monthly income for loan scoring}
        {--dependents=0 : Number of dependents}
        {--queue : Queue background jobs instead of processing immediately}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dial the USSD short code and open the offline citizen-service menu';

    /**
     * Execute the console command.
     */
    public function handle(UssdGatewayService $gateway): int
    {
        $phone = (string) $this->argument('phone');
        $shortCode = (string) $this->argument('code');
        $inputs = (array) ($this->argument('inputs') ?? []);
        $sessionId = 'DIAL-'.Str::upper(Str::random(8));
        $profile = $this->profile($sessionId);

        if ($inputs !== []) {
            $result = $gateway->handle($phone, $shortCode, $inputs, $profile);
            $this->line($result['ussd']);

            return self::SUCCESS;
        }

        $result = $gateway->handle($phone, $shortCode, [], $profile);
        $this->line($result['ussd']);

        while ($result['continue']) {
            if ($result['reset_input'] ?? false) {
                $inputs = [];
            }

            $answer = $this->ask('Reply');

            if ($answer === null || trim($answer) === '') {
                $this->line('END Session closed.');

                return self::SUCCESS;
            }

            $inputs[] = trim($answer);
            $result = $gateway->handle($phone, $shortCode, $inputs, $profile);
            $this->line($result['ussd']);
        }

        return self::SUCCESS;
    }

    /**
     * @return array<string, mixed>
     */
    private function profile(string $sessionId): array
    {
        return [
            'session_id' => $sessionId,
            'name' => $this->option('name'),
            'district' => $this->option('district'),
            'language' => $this->option('language'),
            'monthly_income' => (float) $this->option('income'),
            'dependents' => (int) $this->option('dependents'),
            'queue' => (bool) $this->option('queue'),
            'source' => 'terminal_dial',
        ];
    }
}
