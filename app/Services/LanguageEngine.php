<?php

namespace App\Services;

use App\Models\Citizen;
use Illuminate\Support\Str;

class LanguageEngine
{
    /**
     * @var array<string, array<string, string>>
     */
    private array $lines = [
        'en' => [
            'menu' => "AI Offline Services\n1. Micro-loan\n2. Emergency alert\n3. Ask assistant",
            'ussd_menu' => "Welcome to Offline AI Services (:short_code)\n1. Apply for micro-loan\n2. Report emergency\n3. Ask AI assistant\n4. Change language\n5. Dashboard summary\n0. Exit",
            'invalid_code' => 'Invalid USSD code. Dial :short_code to start.',
            'invalid_option' => 'Invalid option. Try again.',
            'exit' => 'Thank you for using :short_code.',
            'loan_income_prompt' => "Enter your monthly income in RWF\n0. Back",
            'loan_dependents_prompt' => "Enter number of dependents\n0. Back",
            'loan_amount_prompt' => "Enter loan amount in RWF\n0. Back",
            'invalid_amount' => "Invalid amount. Enter loan amount in RWF\n0. Back",
            'invalid_income' => "Invalid income. Enter your monthly income in RWF\n0. Back",
            'invalid_dependents' => "Invalid dependents. Enter number of dependents\n0. Back",
            'loan_queued_ussd' => 'Loan application received. AI analysis has been queued. Run queue worker for SMS.',
            'loan_status_ussd' => 'Loan status: :status. Score: :score. :recommendation',
            'loan_recommendation_approved' => 'Approved for :amount RWF. SMS confirmation is being sent.',
            'loan_recommendation_review' => 'Sent for officer review because the local score is :score.',
            'loan_recommendation_declined' => 'Declined now. Try a smaller amount or update income details.',
            'status_approved' => 'APPROVED',
            'status_review' => 'REVIEW',
            'status_declined' => 'DECLINED',
            'severity_critical' => 'critical',
            'severity_high' => 'high',
            'severity_medium' => 'medium',
            'severity_low' => 'low',
            'emergency_type_prompt' => "Emergency type?\n1. Fire\n2. Medical\n3. Flood\n4. Security",
            'emergency_describe_prompt' => 'Describe the emergency and location',
            'emergency_received' => 'Emergency alert #:id received. Priority: :severity. Stay near your phone.',
            'assistant_question_prompt' => 'Type your question for the offline AI assistant',
            'language_prompt' => "Choose language\n1. English\n2. Kinyarwanda\n3. French",
            'language_invalid' => "Invalid language.\n1. English\n2. Kinyarwanda\n3. French",
            'language_changed' => 'Language changed to :language.',
            'dashboard_summary' => 'Dashboard: :sessions active sessions, :fraud fraud attempts, :emergencies open emergencies.',
            'assistant_loan' => 'Use USSD option 1. The local AI checks income, dependents, usage history, account status, and fraud alerts.',
            'assistant_loan_profile' => 'Profile: income :income RWF, dependents :dependents, loan history :loans application(s), approval rate :rate%.',
            'assistant_loan_followup' => 'The loan menu will ask for monthly income, dependents, then amount.',
            'assistant_emergency' => 'Use USSD option 2. The system stores the alert offline, estimates severity, queues SMS, and shows it on the dashboard.',
            'assistant_emergency_history' => 'Current emergency history: :total alert(s), :open open, :critical critical.',
            'assistant_fraud' => 'If fraud rules trigger, the account is locked, an admin alert is queued, and the citizen gets an SMS.',
            'assistant_fraud_history' => 'Current fraud history: :total alert(s), :critical critical, :locks lock(s).',
            'assistant_language' => 'The language engine applies English, Kinyarwanda, or French across the USSD menus, prompts, SMS, and assistant responses.',
            'assistant_greeting' => 'Hello. I can help with loans, emergency reporting, fraud locks, dashboard info, and language settings.',
            'assistant_status' => 'Your current system summary is :summary.',
            'assistant_status_detail' => 'System summary: :summary. Assistant confidence :confidence.',
            'assistant_help' => 'Ask me about loans, emergencies, fraud, language, or dashboard updates.',
            'assistant_thanks' => 'You are welcome. If you need anything else, just ask.',
            'loan_console_title' => 'Offline micro-loan result',
            'loan_console_processed' => 'Offline micro-loan processed.',
            'loan_console_queued' => 'Loan application queued for local AI analysis.',
            'loan_console_run_queue' => 'Run: php artisan queue:work --stop-when-empty',
            'loan_console_field' => 'Field',
            'loan_console_value' => 'Value',
            'loan_console_citizen' => 'Citizen',
            'loan_console_amount' => 'Amount',
            'loan_console_score' => 'Score',
            'loan_console_status' => 'Status',
            'loan_console_risk_band' => 'Risk band',
            'loan_console_recommendation' => 'AI recommendation',
            'score_label' => 'Score',
            'priority_label' => 'Priority',
            'fraud_console_title' => 'Fraud simulation result',
            'fraud_console_normal' => 'Activity is normal. No account lock needed.',
            'fraud_console_suspicious' => 'Suspicious activity detected. Account action: :action',
            'fraud_console_run_queue' => 'Run: php artisan queue:work --stop-when-empty',
            'fraud_console_score' => 'Fraud score',
            'fraud_console_severity' => 'Severity',
            'fraud_console_reason' => 'Reason',
            'fraud_console_account_status' => 'Account status',
            'fraud_console_alert_id' => 'Alert ID',
            'fraud_console_sms_status' => 'SMS status',
            'assistant_console_title' => 'Internet-free AI assistant',
            'assistant_console_question' => 'Question',
            'assistant_console_answer' => 'Answer',
            'ussd_console_session' => 'USSD session',
            'ussd_console_loan_status' => 'Loan status',
            'ussd_console_emergency_status' => 'Emergency alert',
            'loan_approved' => 'Loan approved. Score: :score. Keep your phone active for SMS confirmation.',
            'loan_review' => 'Loan sent for officer review. Score: :score. You will receive an SMS update.',
            'loan_declined' => 'Loan declined by local rules. Score: :score. Try a smaller amount or update income details.',
            'fraud_locked' => 'Suspicious activity detected. Your account is locked while an officer reviews it.',
            'emergency_ack' => 'Emergency alert received. Priority: :severity. Stay reachable on this phone.',
            'assistant_fallback' => 'I can help with loans, emergency reporting, fraud locks, USSD menu, and language settings offline.',
        ],
        'rw' => [
            'menu' => "Serivisi za AI zidakeneye internet\n1. Inguzanyo nto\n2. Gutanga amakuru yihutirwa\n3. Baza umufasha",
            'ussd_menu' => "Murakaza neza kuri serivisi za AI zidakenera internet (:short_code)\n1. Saba inguzanyo nto\n2. Tanga amakuru yihutirwa\n3. Baza umufasha AI\n4. Hindura ururimi\n5. Reba imibare\n0. Sohoka",
            'invalid_code' => 'Kode ya USSD si yo. Hamagara :short_code utangire.',
            'invalid_option' => 'Ihitamo si ryo. Ongera ugerageze.',
            'exit' => 'Murakoze gukoresha :short_code.',
            'loan_income_prompt' => "Andika amafaranga winjiza buri kwezi muri RWF\n0. Subira inyuma",
            'loan_dependents_prompt' => "Andika umubare w abo utunze\n0. Subira inyuma",
            'loan_amount_prompt' => "Andika amafaranga y inguzanyo muri RWF\n0. Subira inyuma",
            'invalid_amount' => "Amafaranga si yo. Andika amafaranga y inguzanyo muri RWF\n0. Subira inyuma",
            'invalid_income' => "Amakuru y amafaranga si yo. Andika amafaranga winjiza buri kwezi muri RWF\n0. Subira inyuma",
            'invalid_dependents' => "Amakuru y abo utunze si yo. Andika umubare w abo utunze\n0. Subira inyuma",
            'loan_queued_ussd' => 'Ubusabe bw inguzanyo bwakiriwe. AI irabusuzuma mu murongo w akazi. Koresha queue worker wohereze SMS.',
            'loan_status_ussd' => 'Inguzanyo: :status. Amanota: :score. :recommendation',
            'loan_recommendation_approved' => 'Yemejwe kuri :amount RWF. SMS yemeza iri koherezwa.',
            'loan_recommendation_review' => 'Yoherejwe gusuzumwa n umukozi kubera amanota :score.',
            'loan_recommendation_declined' => 'Yanzwe ubu. Gerageza amafaranga make cyangwa uvugurure amakuru y inyungu.',
            'status_approved' => 'YEMEJWE',
            'status_review' => 'ISUZUMWA',
            'status_declined' => 'YANZWE',
            'severity_critical' => 'cyihutirwa cyane',
            'severity_high' => 'cyihutirwa',
            'severity_medium' => 'gisanzwe',
            'severity_low' => 'gito',
            'emergency_type_prompt' => "Hitamo ikibazo cyihutirwa\n1. Inkongi\n2. Ubuvuzi\n3. Umwuzure\n4. Umutekano",
            'emergency_describe_prompt' => 'Sobanura ikibazo n aho giherereye',
            'emergency_received' => 'Ubutabazi #:id bwakiriwe. Urwego: :severity. Guma hafi ya telefoni yawe.',
            'assistant_question_prompt' => 'Andika ikibazo cyawe ku mufasha AI udakenera internet',
            'language_prompt' => "Hitamo ururimi\n1. English\n2. Kinyarwanda\n3. French",
            'language_invalid' => "Ururimi si rwo.\n1. English\n2. Kinyarwanda\n3. French",
            'language_changed' => 'Ururimi rwahinduwe: :language.',
            'dashboard_summary' => 'Imibare: :sessions ibiganiro bya USSD bikora, :fraud ibigeragezo by uburiganya, :emergencies ubutabazi bufunguye.',
            'assistant_loan' => 'Koresha uburyo bwa 1. AI yo kuri telefoni ireba inyungu, abo utunze, amateka ya USSD, uko konti imeze, n ibimenyetso by uburiganya.',
            'assistant_loan_profile' => 'Umwirondoro: amafaranga winjiza :income RWF, abo utunze :dependents, amateka y inguzanyo :loans busabe, igipimo cyo kwemerwa :rate%.',
            'assistant_loan_followup' => 'Ubutaha menu y inguzanyo izasaba amafaranga winjiza buri kwezi, abo utunze, hanyuma amafaranga ushaka.',
            'assistant_emergency' => 'Koresha uburyo bwa 2. Sisitemu ibika ubutabazi nta internet, igena uburemere, ishyira SMS ku murongo, ikabigaragaza ku mibare.',
            'assistant_emergency_history' => 'Amateka y ubutabazi: :total ikibazo(s), :open afunguye, :critical byihutirwa cyane.',
            'assistant_fraud' => 'Iyo amategeko y uburiganya afashe ikibazo, konti irafungwa, admin akamenyeshwa, umuturage akabona SMS.',
            'assistant_fraud_history' => 'Amateka y uburiganya: :total ikibazo(s), :critical byihutirwa cyane, :locks gufunga konti.',
            'assistant_language' => 'Ururimi wahisemo rukoreshwa kuri menu za USSD, amabwiriza, SMS, n ibisubizo by umufasha AI.',
            'assistant_greeting' => 'Muraho. Nagufasha ku nguzanyo, ubutabazi, gufungura konti, amakuru ya dashboard, n indimi.',
            'assistant_status' => 'Imiterere ya sisitemu yawe ni :summary.',
            'assistant_status_detail' => 'Imiterere ya sisitemu: :summary. Icyizere cya AI :confidence.',
            'assistant_help' => 'Baza ku nguzanyo, ubutabazi, uburiganya, ururimi, cyangwa imibare ya dashboard.',
            'assistant_thanks' => 'Murakaza neza. Niba hari ikindi ushaka, mbaza.',
            'loan_console_title' => 'Igisubizo cy inguzanyo nto idakenera internet',
            'loan_console_processed' => 'Inguzanyo nto yatunganyijwe.',
            'loan_console_queued' => 'Ubusabe bw inguzanyo bwashyizwe ku murongo wo gusuzumwa na AI.',
            'loan_console_run_queue' => 'Koresha: php artisan queue:work --stop-when-empty',
            'loan_console_field' => 'Umwanya',
            'loan_console_value' => 'Agaciro',
            'loan_console_citizen' => 'Umuturage',
            'loan_console_amount' => 'Amafaranga',
            'loan_console_score' => 'Amanota',
            'loan_console_status' => 'Imiterere',
            'loan_console_risk_band' => 'Urwego rw ingaruka',
            'loan_console_recommendation' => 'Inama ya AI',
            'score_label' => 'Amanota',
            'priority_label' => 'Icyiciro',
            'fraud_console_title' => 'Igisubizo cy igerageza ry uburiganya',
            'fraud_console_normal' => 'Igikorwa gisanzwe. Nta gufunga konti bikenewe.',
            'fraud_console_suspicious' => 'Habonetse ibikorwa biteye amakenga. Igikorwa cya konti: :action',
            'fraud_console_run_queue' => 'Koresha: php artisan queue:work --stop-when-empty',
            'fraud_console_score' => 'Amanota y uburiganya',
            'fraud_console_severity' => 'Urwego',
            'fraud_console_reason' => 'Impamvu',
            'fraud_console_account_status' => 'Imiterere ya konti',
            'fraud_console_alert_id' => 'Nomero ya alerti',
            'fraud_console_sms_status' => 'Imiterere ya SMS',
            'assistant_console_title' => 'Umufasha AI udakeneye internet',
            'assistant_console_question' => 'Ikibazo',
            'assistant_console_answer' => 'Igisubizo',
            'ussd_console_session' => 'Icyiciro cya USSD',
            'ussd_console_loan_status' => 'Imiterere y inguzanyo',
            'ussd_console_emergency_status' => 'Ubutabazi bwihutirwa',
            'loan_approved' => 'Inguzanyo yemerewe. Amanota: :score. Tegereza ubutumwa bugufi.',
            'loan_review' => 'Inguzanyo igiye gusuzumwa n umukozi. Amanota: :score. Uzabona SMS.',
            'loan_declined' => 'Inguzanyo ntiyemewe n amategeko ya sisitemu. Amanota: :score. Gerageza make.',
            'fraud_locked' => 'Habonetse igikorwa giteye amakenga. Konti yawe ifunzwe by agateganyo.',
            'emergency_ack' => 'Ubutabazi bwakiriwe. Urwego: :severity. Guma kuri telefoni yawe.',
            'assistant_fallback' => 'Nagufasha ku nguzanyo, ubutabazi, gufungura konti, USSD, n indimi nta internet.',
        ],
        'fr' => [
            'menu' => "Services IA hors ligne\n1. Micro-credit\n2. Alerte urgence\n3. Assistant local",
            'ussd_menu' => "Bienvenue aux services IA hors ligne (:short_code)\n1. Demander un micro-credit\n2. Signaler une urgence\n3. Assistant IA\n4. Changer la langue\n5. Resume du tableau de bord\n0. Quitter",
            'invalid_code' => 'Code USSD invalide. Composez :short_code pour commencer.',
            'invalid_option' => 'Option invalide. Reessayez.',
            'exit' => 'Merci d utiliser :short_code.',
            'loan_income_prompt' => "Entrez votre revenu mensuel en RWF\n0. Retour",
            'loan_dependents_prompt' => "Entrez le nombre de personnes a charge\n0. Retour",
            'loan_amount_prompt' => "Entrez le montant du micro-credit en RWF\n0. Retour",
            'invalid_amount' => "Montant invalide. Entrez le montant en RWF\n0. Retour",
            'invalid_income' => "Revenu invalide. Entrez votre revenu mensuel en RWF\n0. Retour",
            'invalid_dependents' => "Nombre de personnes a charge invalide. Entrez le nombre de personnes a charge\n0. Retour",
            'loan_queued_ussd' => 'Demande de credit recue. Analyse IA placee en file. Lancez le queue worker pour le SMS.',
            'loan_status_ussd' => 'Statut du credit: :status. Score: :score. :recommendation',
            'loan_recommendation_approved' => 'Approuve pour :amount RWF. Le SMS de confirmation est en cours.',
            'loan_recommendation_review' => 'Envoye pour revue agent car le score local est :score.',
            'loan_recommendation_declined' => 'Refuse maintenant. Essayez un montant plus bas ou mettez a jour le revenu.',
            'status_approved' => 'APPROUVE',
            'status_review' => 'REVUE',
            'status_declined' => 'REFUSE',
            'severity_critical' => 'critique',
            'severity_high' => 'elevee',
            'severity_medium' => 'moyenne',
            'severity_low' => 'faible',
            'emergency_type_prompt' => "Type d urgence?\n1. Feu\n2. Medical\n3. Inondation\n4. Securite",
            'emergency_describe_prompt' => 'Decrivez l urgence et le lieu',
            'emergency_received' => 'Alerte urgence #:id recue. Priorite: :severity. Restez pres de votre telephone.',
            'assistant_question_prompt' => 'Tapez votre question pour l assistant IA hors ligne',
            'language_prompt' => "Choisissez la langue\n1. English\n2. Kinyarwanda\n3. French",
            'language_invalid' => "Langue invalide.\n1. English\n2. Kinyarwanda\n3. French",
            'language_changed' => 'Langue changee: :language.',
            'dashboard_summary' => 'Tableau de bord: :sessions sessions actives, :fraud tentatives de fraude, :emergencies urgences ouvertes.',
            'assistant_loan' => 'Utilisez l option 1. L IA locale verifie revenu, dependants, historique USSD, statut du compte et alertes fraude.',
            'assistant_loan_profile' => 'Profil: revenu :income RWF, personnes a charge :dependents, historique de credit :loans demande(s), taux d approbation :rate%.',
            'assistant_loan_followup' => 'Le menu de credit demandera d abord le revenu mensuel, puis les personnes a charge, puis le montant.',
            'assistant_emergency' => 'Utilisez l option 2. Le systeme enregistre l alerte hors ligne, estime la priorite, met le SMS en file et l affiche au tableau de bord.',
            'assistant_emergency_history' => 'Historique des urgences: :total alerte(s), :open ouvertes, :critical critiques.',
            'assistant_fraud' => 'Si les regles de fraude se declenchent, le compte est bloque, un admin est alerte et le citoyen recoit un SMS.',
            'assistant_fraud_history' => 'Historique de fraude: :total alerte(s), :critical critiques, :locks blocage(s).',
            'assistant_language' => 'La langue choisie s applique aux menus USSD, invites, SMS et reponses de l assistant IA.',
            'assistant_greeting' => 'Bonjour. Je peux aider avec les credits, les urgences, les blocages fraude, le tableau de bord et la langue.',
            'assistant_status' => 'Le resume actuel du systeme est :summary.',
            'assistant_status_detail' => 'Resume du systeme: :summary. Confiance de l assistant :confidence.',
            'assistant_help' => 'Demandez-moi des credits, urgences, fraude, langue ou mise a jour du tableau de bord.',
            'assistant_thanks' => 'De rien. Si vous avez besoin d autre chose, demandez.',
            'loan_console_title' => 'Resultat du micro-credit hors ligne',
            'loan_console_processed' => 'Micro-credit hors ligne traite.',
            'loan_console_queued' => 'Demande de credit mise en file pour analyse IA locale.',
            'loan_console_run_queue' => 'Lancez: php artisan queue:work --stop-when-empty',
            'loan_console_field' => 'Champ',
            'loan_console_value' => 'Valeur',
            'loan_console_citizen' => 'Citoyen',
            'loan_console_amount' => 'Montant',
            'loan_console_score' => 'Score',
            'loan_console_status' => 'Statut',
            'loan_console_risk_band' => 'Niveau de risque',
            'loan_console_recommendation' => 'Recommandation IA',
            'score_label' => 'Score',
            'priority_label' => 'Priorite',
            'fraud_console_title' => 'Resultat de la simulation de fraude',
            'fraud_console_normal' => 'Activite normale. Aucun blocage de compte requis.',
            'fraud_console_suspicious' => 'Activite suspecte detectee. Action du compte: :action',
            'fraud_console_run_queue' => 'Lancez: php artisan queue:work --stop-when-empty',
            'fraud_console_score' => 'Score de fraude',
            'fraud_console_severity' => 'Severite',
            'fraud_console_reason' => 'Raison',
            'fraud_console_account_status' => 'Statut du compte',
            'fraud_console_alert_id' => 'ID de l alerte',
            'fraud_console_sms_status' => 'Statut du SMS',
            'assistant_console_title' => 'Assistant IA hors ligne',
            'assistant_console_question' => 'Question',
            'assistant_console_answer' => 'Reponse',
            'ussd_console_session' => 'Session USSD',
            'ussd_console_loan_status' => 'Statut du credit',
            'ussd_console_emergency_status' => 'Alerte urgence',
            'loan_approved' => 'Micro-credit approuve. Score: :score. Gardez ce telephone actif pour le SMS.',
            'loan_review' => 'Micro-credit envoye pour revue. Score: :score. Vous recevrez un SMS.',
            'loan_declined' => 'Micro-credit refuse par les regles locales. Score: :score. Essayez un montant plus bas.',
            'fraud_locked' => 'Activite suspecte detectee. Votre compte est bloque pour verification.',
            'emergency_ack' => 'Alerte urgence recue. Priorite: :severity. Restez joignable sur ce telephone.',
            'assistant_fallback' => 'Je peux aider avec credit, urgence, fraude, menu USSD, et langues sans internet.',
        ],
    ];

    /**
     * Common aliases users may type for a language.
     *
     * @var array<string, string>
     */
    private array $languageAliases = [
        'english' => 'en',
        'en' => 'en',
        'rw' => 'rw',
        'kinyarwanda' => 'rw',
        'french' => 'fr',
        'fr' => 'fr',
        'français' => 'fr',
        'francais' => 'fr',
    ];

    /**
     * District-level language hints used when the user has not explicitly chosen a language.
     *
     * @var array<string, string>
     */
    private array $districtHints = [
        'kigali' => 'rw',
        'musanze' => 'rw',
        'rubavu' => 'rw',
        'huye' => 'rw',
        'nyanza' => 'rw',
        'kayonza' => 'rw',
        'rwamagana' => 'rw',
        'rusizi' => 'rw',
        'gicumbi' => 'rw',
        'nyagatare' => 'rw',
        'nyabihu' => 'rw',
        'nyamagabe' => 'rw',
        'rutsiro' => 'rw',
    ];

    /**
     * Synonym groups used by intent detection.
     *
     * @var array<string, list<string>>
     */
    private array $synonymGroups = [
        'assistant_loan' => ['loan', 'loans', 'credit', 'micro loan', 'microcredit', 'borrow', 'advance', 'inguzanyo'],
        'assistant_emergency' => ['emergency', 'urgent', 'help', 'fire', 'flood', 'medical', 'security', 'ubutabazi', 'ubufasha'],
        'assistant_fraud' => ['fraud', 'scam', 'scammed', 'locked', 'blocked', 'suspicious', 'uburiganya'],
        'assistant_language' => ['language', 'lang', 'english', 'kinyarwanda', 'french', 'francais', 'français', 'ururimi'],
        'assistant_status' => ['dashboard', 'summary', 'status', 'report', 'overview', 'mibare', 'imibare'],
        'assistant_help' => ['help', 'assist', 'support', 'what can you do', 'what do you do', 'nshobora iki'],
        'assistant_greeting' => ['hello', 'hi', 'hey', 'morning', 'afternoon', 'evening', 'muraho', 'bonjour', 'salut'],
        'assistant_thanks' => ['thanks', 'thank you', 'merci', 'murakoze', 'asante'],
    ];

    /**
     * Resolve the best language and explain why it was selected.
     *
     * @return array{language:string,source:string,confidence:float}
     */
    public function resolve(Citizen $citizen, ?string $requested = null, ?string $district = null, ?string $phone = null): array
    {
        $normalizedRequested = $this->normalizeLanguageCode($requested);

        if ($normalizedRequested !== null) {
            return [
                'language' => $normalizedRequested,
                'source' => 'explicit_request',
                'confidence' => 1.0,
            ];
        }

        $resolvedDistrict = $this->detectFromDistrict($district ?? $citizen->district);
        if ($resolvedDistrict !== null) {
            return [
                'language' => $resolvedDistrict,
                'source' => 'district_hint',
                'confidence' => 0.78,
            ];
        }

        $normalizedCitizenLanguage = $this->normalizeLanguageCode($citizen->language);
        if ($normalizedCitizenLanguage !== null && $normalizedCitizenLanguage !== 'en') {
            return [
                'language' => $normalizedCitizenLanguage,
                'source' => 'citizen_profile',
                'confidence' => 0.95,
            ];
        }

        $resolvedPhone = $this->detectFromPhone($phone ?? $citizen->phone);
        if ($resolvedPhone !== null) {
            return [
                'language' => $resolvedPhone,
                'source' => 'phone_hint',
                'confidence' => 0.6,
            ];
        }

        return [
            'language' => 'en',
            'source' => 'fallback_default',
            'confidence' => 0.4,
        ];
    }

    public function choose(Citizen $citizen, ?string $requested = null, ?string $district = null): string
    {
        return $this->resolve($citizen, $requested, $district)['language'];
    }

    /**
     * @param  array<string, string|int|float>  $replace
     */
    public function line(string $key, string $language, array $replace = []): string
    {
        $language = $this->normalizeLanguageCode($language) ?? 'en';
        $line = $this->lines[$language][$key] ?? $this->lines['en'][$key] ?? $key;

        foreach ($replace as $name => $value) {
            $line = str_replace(':'.$name, (string) $value, $line);
        }

        return $line;
    }

    /**
     * @return list<string>
     */
    public function availableLanguages(): array
    {
        return array_keys($this->lines);
    }

    /**
     * Detect the user's intent from free-form text and map it to a response key.
     *
     * @return array{key:string,topic:string,confidence:float,matched_keywords:list<string>,response:string}
     */
    public function respondToText(string $text, string $language, array $replace = []): array
    {
        $intent = $this->detectIntent($text);

        return [
            'key' => $intent['key'],
            'topic' => $intent['topic'],
            'confidence' => $intent['confidence'],
            'matched_keywords' => $intent['matched_keywords'],
            'response' => $this->line($intent['key'], $language, array_merge($replace, $intent['replace'])),
        ];
    }

    /**
     * Detect the most likely response key from a free-form question.
     *
     * @return array{key:string,topic:string,confidence:float,matched_keywords:list<string>,replace:array<string, string|int|float>}
     */
    public function detectIntent(string $text): array
    {
        $normalized = $this->normalizeText($text);

        $rules = [
            [
                'topic' => 'loan',
                'key' => 'assistant_loan',
                'keywords' => ['loan', 'credit', 'micro loan', 'inguzanyo', 'borrow'],
                'confidence' => 0.95,
            ],
            [
                'topic' => 'loan_amount',
                'key' => 'loan_amount_prompt',
                'keywords' => ['how much can i borrow', 'loan amount', 'need money', 'amount', 'borrow 50000', 'faranga zinguzanyo'],
                'confidence' => 0.91,
            ],
            [
                'topic' => 'emergency',
                'key' => 'assistant_emergency',
                'keywords' => ['emergency', 'help', 'fire', 'flood', 'medical', 'security', 'ubutabazi', 'ubufasha'],
                'confidence' => 0.95,
            ],
            [
                'topic' => 'fraud',
                'key' => 'assistant_fraud',
                'keywords' => ['fraud', 'locked', 'suspicious', 'scam', 'account blocked', 'account locked', 'uburiganya'],
                'confidence' => 0.95,
            ],
            [
                'topic' => 'language',
                'key' => 'assistant_language',
                'keywords' => ['language', 'english', 'kinyarwanda', 'french', 'français', 'francais', 'ururimi'],
                'confidence' => 0.94,
            ],
            [
                'topic' => 'dashboard',
                'key' => 'assistant_status',
                'keywords' => ['dashboard', 'summary', 'status', 'system status', 'mibare', 'imibare', 'report'],
                'confidence' => 0.9,
            ],
            [
                'topic' => 'help',
                'key' => 'assistant_help',
                'keywords' => ['help', 'what can you do', 'options', 'what do you know', 'nshobora iki', 'what do you support'],
                'confidence' => 0.88,
            ],
            [
                'topic' => 'greeting',
                'key' => 'assistant_greeting',
                'keywords' => ['hello', 'hi', 'hey', 'morning', 'good afternoon', 'good evening', 'muraho', 'bonjour'],
                'fuzzy' => false,
                'confidence' => 0.97,
            ],
            [
                'topic' => 'thanks',
                'key' => 'assistant_thanks',
                'keywords' => ['thanks', 'thank you', 'merci', 'murakoze', 'asante'],
                'fuzzy' => false,
                'confidence' => 0.96,
            ],
        ];

        foreach ($rules as $rule) {
            $matched = $this->matchedKeywords($normalized, $rule['keywords'], $rule['fuzzy'] ?? true);

            if ($matched !== []) {
                $replace = [];

                if ($rule['topic'] === 'dashboard') {
                    $replace['summary'] = 'loans, emergencies, fraud, USSD sessions, and AI history';
                }

                return [
                    'key' => $rule['key'],
                    'topic' => $rule['topic'],
                    'confidence' => $rule['confidence'],
                    'matched_keywords' => $matched,
                    'replace' => $replace,
                ];
            }
        }

        if (str_contains($normalized, 'loan') && str_contains($normalized, 'status')) {
            return [
                'key' => 'loan_review',
                'topic' => 'loan_status',
                'confidence' => 0.9,
                'matched_keywords' => ['loan', 'status'],
                'replace' => [],
            ];
        }

        return [
            'key' => 'assistant_fallback',
            'topic' => 'fallback',
            'confidence' => 0.5,
            'matched_keywords' => [],
            'replace' => [],
        ];
    }

    /**
     * Determine whether any of the configured keywords appear in the text.
     *
     * @param  list<string>  $keywords
     * @return list<string>
     */
    private function matchedKeywords(string $text, array $keywords, bool $allowFuzzy = true): array
    {
        $matches = [];

        foreach ($keywords as $keyword) {
            if ($this->keywordMatches($text, $keyword, $allowFuzzy)) {
                $matches[] = $keyword;
            }
        }

        return $matches;
    }

    private function keywordMatches(string $text, string $keyword, bool $allowFuzzy = true): bool
    {
        $normalizedKeyword = $this->normalizeText($keyword);

        if ($normalizedKeyword === '') {
            return false;
        }

        if (str_contains($text, $normalizedKeyword)) {
            return true;
        }

        if (! $allowFuzzy) {
            return false;
        }

        foreach ($this->keywordVariants($keyword) as $variant) {
            if ($variant !== '' && $this->fuzzyContains($text, $this->normalizeText($variant))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function keywordVariants(string $keyword): array
    {
        $normalizedKeyword = $this->normalizeText($keyword);

        foreach ($this->synonymGroups as $synonyms) {
            $normalizedSynonyms = array_map(fn (string $value): string => $this->normalizeText($value), $synonyms);

            if (in_array($normalizedKeyword, $normalizedSynonyms, true)) {
                return $synonyms;
            }
        }

        return [$keyword];
    }

    private function fuzzyContains(string $text, string $keyword): bool
    {
        if ($keyword === '') {
            return false;
        }

        $textWords = array_values(array_filter(explode(' ', $text), fn (string $word): bool => $word !== ''));

        if (count($textWords) === 0) {
            return false;
        }

        $keywordWords = array_values(array_filter(explode(' ', $keyword), fn (string $word): bool => $word !== ''));

        if (count($keywordWords) === 1) {
            $needle = $keywordWords[0];

            foreach ($textWords as $word) {
                if ($word === $needle) {
                    return true;
                }

                $maxDistance = strlen($needle) <= 4 ? 1 : (strlen($needle) <= 7 ? 2 : 3);

                if (levenshtein($word, $needle) <= $maxDistance) {
                    return true;
                }
            }

            return false;
        }

        if (str_contains($text, $keyword)) {
            return true;
        }

        $windowSize = count($keywordWords);

        for ($index = 0; $index <= count($textWords) - $windowSize; $index++) {
            $slice = implode(' ', array_slice($textWords, $index, $windowSize));

            if ($slice === $keyword) {
                return true;
            }

            $distance = levenshtein($slice, $keyword);
            $maxDistance = max(1, (int) ceil(strlen($keyword) * 0.25));

            if ($distance <= $maxDistance) {
                return true;
            }
        }

        return false;
    }

    private function normalizeText(string $text): string
    {
        return Str::of($text)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9\s]+/', ' ')
            ->replaceMatches('/\s+/', ' ')
            ->trim()
            ->toString();
    }

    public function languageName(string $language): string
    {
        return match ($this->normalizeLanguageCode($language) ?? 'en') {
            'rw' => 'Kinyarwanda',
            'fr' => 'French',
            default => 'English',
        };
    }

    public function supports(string $language): bool
    {
        return $this->normalizeLanguageCode($language) !== null;
    }

    private function normalizeLanguageCode(?string $language): ?string
    {
        if ($language === null) {
            return null;
        }

        $normalized = Str::of(trim($language))->lower()->ascii()->toString();

        return $this->languageAliases[$normalized] ?? (array_key_exists($normalized, $this->lines) ? $normalized : null);
    }

    private function detectFromDistrict(?string $district): ?string
    {
        if ($district === null || $district === '') {
            return null;
        }

        $normalized = Str::of($district)->lower()->ascii()->toString();

        foreach ($this->districtHints as $needle => $language) {
            if (str_contains($normalized, $needle)) {
                return $language;
            }
        }

        return null;
    }

    private function detectFromPhone(?string $phone): ?string
    {
        if ($phone === null || $phone === '') {
            return null;
        }

        $normalized = preg_replace('/\D+/', '', $phone);

        if ($normalized === null || $normalized === '') {
            return null;
        }

        if (str_starts_with($normalized, '250')) {
            return 'rw';
        }

        return null;
    }
}
