<?php

namespace App\Console\Commands;

use App\Models\AiRecommendation;
use App\Services\CitizenDirectory;
use App\Services\LanguageEngine;
use App\Services\LocalAiDecisionEngine;
use Illuminate\Console\Command;

class AssistantAskCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'assistant:ask
        {phone : Citizen phone number}
        {question* : Offline assistant question}
        {--name=Offline Citizen : Citizen name}
        {--district=Kigali : Citizen district}
        {--language=auto : en, rw, fr, or auto}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ask the internet-free AI assistant a citizen-service question';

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
        ]);

        $language = $languageEngine->choose($citizen, $requestedLanguage, (string) $this->option('district'));
        $question = trim(implode(' ', (array) $this->argument('question')));
        $question = $question !== '' ? $question : 'What can this system do offline?';
        $answer = $engine->answerAssistant($citizen, $question, $language);

        AiRecommendation::create([
            'citizen_id' => $citizen->id,
            'source_type' => 'assistant',
            'source_id' => null,
            'language' => $language,
            'recommendation' => $answer,
            'confidence' => 0.78,
            'rules' => ['keyword_router', 'offline_rule_base'],
        ]);

        $this->info($languageEngine->line('assistant_console_title', $language));
        $this->line($languageEngine->line('assistant_console_question', $language).': '.$question);
        $this->line($languageEngine->line('assistant_console_answer', $language).': '.$answer);

        return self::SUCCESS;
    }
}
