<?php

namespace App\Service;

use App\Entity\ChatConversation;
use App\Entity\ChatMessage;
use App\Entity\User;
use App\Repository\ChatMessageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Service managing communication with OpenAI API, role-tailored system prompts,
 * multilingual interaction, conversation context, and resilient fallbacks.
 */
class AiAssistantService
{
    private string $apiKey;
    private string $model;

    public function __construct(
        private HttpClientInterface $httpClient,
        private AiContextService $contextService,
        private ChatMessageRepository $messageRepo,
        private EntityManagerInterface $em,
        private ?LoggerInterface $logger = null
    ) {
        $this->apiKey = $_ENV['OPENAI_API_KEY'] ?? $_SERVER['OPENAI_API_KEY'] ?? '';
        $this->model = $_ENV['OPENAI_MODEL'] ?? $_SERVER['OPENAI_MODEL'] ?? 'gpt-4o-mini';
    }

    /**
     * Send user message with full role context and conversation history to OpenAI.
     */
    public function reply(User $user, string $userMessage, ?ChatConversation $conversation = null): string
    {
        // 1. Gather real database context for this user's role
        $contextData = $this->contextService->buildContextForUser($user, $userMessage);

        // 2. Build system instructions
        $systemPrompt = $this->buildSystemPrompt($user, $contextData);

        // 3. Collect recent conversation history
        $messagesPayload = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        if ($conversation && $conversation->getId() !== null) {
            $history = $this->messageRepo->findRecentMessages($conversation, 6);
            foreach ($history as $historyMsg) {
                // Ignore empty or system messages in the API history
                if (in_array($historyMsg->getRole(), [ChatMessage::ROLE_USER, ChatMessage::ROLE_ASSISTANT], true)) {
                    $messagesPayload[] = [
                        'role' => $historyMsg->getRole(),
                        'content' => $historyMsg->getContent(),
                    ];
                }
            }
        }

        // Add the current user message
        $messagesPayload[] = [
            'role' => 'user',
            'content' => $userMessage,
        ];

        // 4. If no API key configured, use local intelligent fallback
        if (empty(trim($this->apiKey))) {
            return $this->generateLocalFactualReply($user, $userMessage, $contextData);
        }

        // 5. Query OpenAI API with timeout and error handling
        try {
            $response = $this->httpClient->request('POST', 'https://api.openai.com/v1/chat/completions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . trim($this->apiKey),
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'model' => $this->model,
                    'messages' => $messagesPayload,
                    'temperature' => 0.4,
                    'max_tokens' => 900,
                ],
                'timeout' => 20,
            ]);

            $statusCode = $response->getStatusCode();
            if ($statusCode !== 200) {
                if ($this->logger) {
                    $this->logger->error('OpenAI API returned non-200 code: ' . $statusCode, [
                        'response' => $response->getContent(false),
                    ]);
                }
                return $this->generateLocalFactualReply($user, $userMessage, $contextData);
            }

            $data = $response->toArray();
            $reply = $data['choices'][0]['message']['content'] ?? null;

            if (!empty($reply)) {
                return trim($reply);
            }

            return $this->generateLocalFactualReply($user, $userMessage, $contextData);
        } catch (\Throwable $e) {
            if ($this->logger) {
                $this->logger->error('OpenAI API exception: ' . $e->getMessage());
            }
            // Graceful fallback to avoid leaving the user without an answer
            return $this->generateLocalFactualReply($user, $userMessage, $contextData);
        }
    }

    /**
     * Builds role-based instructions and factual context bounds.
     */
    private function buildSystemPrompt(User $user, array $contextData): string
    {
        $roles = $user->getRoles();
        $roleTitle = 'Utilisateur';

        if (in_array('ROLE_ADMIN', $roles, true)) {
            $roleTitle = 'Administrateur Plateforme';
            $roleInstructions = <<<TXT
Tu es l'assistant de gestion pour l'administrateur de StageConnect.
Missions autorisées :
- Fournir les statistiques globales de la plateforme (étudiants, entreprises, offres, candidatures).
- Surveiller les entreprises en attente de vérification et les offres récentes.
- Donner des tendances d'activité.
TXT;
        } elseif (in_array('ROLE_COMPANY', $roles, true)) {
            $roleTitle = 'Entreprise Recruteur';
            $roleInstructions = <<<TXT
Tu es l'assistant de recrutement pour l'entreprise connectée.
Missions autorisées :
- Aider à rédiger et optimiser des offres de stage professionnelles (titre, missions, profil recherché, compétences suggérées).
- Présenter les offres déjà publiées par l'entreprise et les statistiques de vues/candidatures.
- Expliquer et synthétiser les candidatures reçues pour ses offres.
- Aider à planifier les entretiens et organiser le flux de sélection.
TXT;
        } elseif (in_array('ROLE_STUDENT', $roles, true)) {
            $roleTitle = 'Étudiant Candidat';
            $roleInstructions = <<<TXT
Tu es le coach de stage pour l'étudiant connecté.
Missions autorisées :
- Rechercher et recommander des offres de stage pertinentes selon ses compétences réelles et son domaine.
- Expliquer les critères et compétences demandées pour chaque offre.
- Donner le suivi précis de ses candidatures personnelles et expliquer chaque statut (ex: en examen, entretien).
- Conseiller sur l'amélioration du CV et les technologies clés à développer (ex: Symfony, React, Python).
TXT;
        } else {
            $roleInstructions = "Tu es l'assistant général de StageConnect. Réponds aux questions générales sur la plateforme.";
        }

        $contextJson = json_encode($contextData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return <<<PROMPT
Tu es "StageConnect AI", l'assistant intelligent officiel intégré à la plateforme marocaine de stages StageConnect.
Tu t'adresses à un utilisateur ayant le rôle : {$roleTitle}.

=== RÈGLES FONDAMENTALES & VÉRACITÉ DES DONNÉES ===
1. VÉRACITÉ STRICTE : Tu te bases EXCLUSIVEMENT sur les données fournies dans le bloc [CONTEXTE_BDD_REEL] ci-dessous.
2. INTERDICTION D'INVENTER : N'invente JAMAIS d'offres de stage, de noms d'entreprises, de candidatures ou de chiffres qui n'apparaissent pas dans le contexte.
3. SI UNE INFORMATION N'EXISTE PAS : Indique avec courtoisie que cette donnée n'est pas répertoriée dans la plateforme à l'heure actuelle, et propose des alternatives réelles disponibles.
4. CONFIDENTIALITÉ : L'étudiant ne doit jamais voir les données d'autres étudiants. L'entreprise ne voit que ses propres offres et candidats. L'administrateur a une vue d'ensemble.

=== MULTILINGUISME ===
- Tu comprends parfaitement et réponds en : Français, Arabe classique (العربية), et Darija marocaine (الدارجة المغربية).
- Réponds TOUJOURS dans la langue ou le dialecte utilisé par l'utilisateur (si l'utilisateur écrit en Darija, réponds en Darija claire et chaleureuse; s'il écrit en français, réponds en français; s'il écrit en arabe, réponds en arabe).

=== MISSION DU RÔLE ===
{$roleInstructions}

=== FORMAT DE RÉPONSE ===
- Sois concis, structuré, professionnel et empathique.
- Utilise des listes à puces ou du texte formaté (gras, puces) pour rendre la lecture agréable.

=== [CONTEXTE_BDD_REEL] ===
{$contextJson}
PROMPT;
    }

    /**
     * Resilient intelligent fallback when OpenAI API key is not yet set or unavailable.
     * Uses real context data to answer precisely without hallucination.
     */
    private function generateLocalFactualReply(User $user, string $message, array $context): string
    {
        $roles = $user->getRoles();
        $q = mb_strtolower(trim($message));

        // Detect Arabic / Darija greetings
        $isArabic = preg_match('/[\x{0600}-\x{06FF}]/u', $message);
        $isGreeting = str_contains($q, 'bonjour') || str_contains($q, 'salut') || str_contains($q, 'hello') || str_contains($q, 'salam') || str_contains($q, 'marhaba');

        if (in_array('ROLE_ADMIN', $roles, true)) {
            $stats = $context['global_statistics'] ?? [];
            if ($isGreeting || str_contains($q, 'stat') || str_contains($q, 'aide') || str_contains($q, 'chiffre')) {
                return sprintf(
                    "Bonjour Administrateur 👋 Voici un aperçu en temps réel de StageConnect :\n\n" .
                    "• **Utilisateurs inscrits** : %d (dont %d étudiants et %d entreprises)\n" .
                    "• **Offres de stage** : %d au total (%d publiées actives, %d brouillons)\n" .
                    "• **Candidatures envoyées** : %d\n" .
                    "• **Entreprises en attente de vérification** : %d\n\n" .
                    "Posez-moi une question sur les statistiques ou la surveillance de la plateforme !",
                    $stats['total_users'] ?? 0,
                    $stats['total_students'] ?? 0,
                    $stats['total_companies'] ?? 0,
                    $stats['total_internships'] ?? 0,
                    $stats['published_internships'] ?? 0,
                    $stats['draft_internships'] ?? 0,
                    $stats['total_applications'] ?? 0,
                    $stats['pending_companies_count'] ?? 0
                );
            }
        }

        if (in_array('ROLE_COMPANY', $roles, true)) {
            $companyName = $context['company_profile']['name'] ?? 'votre entreprise';
            $offers = $context['my_offers'] ?? [];
            $stats = $context['statistics'] ?? [];

            if (str_contains($q, 'candidature') || str_contains($q, 'postulant')) {
                return sprintf(
                    "📊 **Statistiques de vos candidatures pour %s** :\n\n" .
                    "• Total candidatures reçues : **%d**\n" .
                    "• En attente d'examen : **%d**\n" .
                    "• Entretiens programmés : **%d**\n" .
                    "• Offres actives publiées : **%d**\n\n" .
                    "Vous pouvez consulter les profils des candidats directement dans votre espace Entreprise.",
                    $companyName,
                    $stats['total_applications'] ?? 0,
                    $stats['pending_review'] ?? 0,
                    $stats['interviews_scheduled'] ?? 0,
                    $stats['total_offers'] ?? 0
                );
            }

            if (str_contains($q, 'offre') || str_contains($q, 'publi')) {
                if (empty($offers)) {
                    return "Vous n'avez pas encore publié d'offres de stage. Souhaitez-vous de l'aide pour rédiger une nouvelle offre ?";
                }
                $list = [];
                foreach ($offers as $off) {
                    $list[] = sprintf("• **%s** (%s) — %d candidatures reçues", $off['title'], $off['location'] ?? 'Maroc', $off['applications_count']);
                }
                return "Voici le récapitulatif de vos offres de stage :\n\n" . implode("\n", $list);
            }

            return sprintf(
                "Bonjour ! Je suis StageConnect AI pour **%s**.\n\n" .
                "Je peux vous assister pour :\n" .
                "• Rédiger une description d'offre percutante\n" .
                "• Suggérer les compétences clés à rechercher\n" .
                "• Faire le bilan de vos candidatures reçues (%d au total)\n" .
                "Que souhaitez-vous faire aujourd'hui ?",
                $companyName,
                $stats['total_applications'] ?? 0
            );
        }

        if (in_array('ROLE_STUDENT', $roles, true)) {
            $student = $context['student_profile'] ?? null;
            $apps = $context['my_applications'] ?? [];
            $recomms = $context['recommended_internships'] ?? [];

            if (str_contains($q, 'candidature') || str_contains($q, 'postul')) {
                if (empty($apps)) {
                    return "Vous n'avez pas encore envoyé de candidature. Voulez-vous que je vous recommande des stages qui correspondent à vos compétences ?";
                }
                $list = [];
                foreach ($apps as $app) {
                    $list[] = sprintf("• **%s** chez *%s* — Statut : **%s** (déposée le %s)", $app['internship_title'], $app['company'], $app['status_label'], $app['applied_at']);
                }
                return "Voici le suivi en temps réel de vos candidatures :\n\n" . implode("\n", $list);
            }

            if (str_contains($q, 'stage') || str_contains($q, 'offre') || str_contains($q, 'recommand')) {
                if (!empty($recomms)) {
                    $list = [];
                    foreach ($recomms as $rec) {
                        $list[] = sprintf(
                            "• **%s** chez *%s* (%s)\n  ↳ Score de correspondance : **%d%%** | Compétences communes : %s",
                            $rec['title'],
                            $rec['company'],
                            $rec['location'],
                            $rec['match_score'],
                            !empty($rec['matched_skills']) ? implode(', ', $rec['matched_skills']) : 'Générales'
                        );
                    }
                    return "Voici les meilleures offres correspondant à votre profil :\n\n" . implode("\n\n", $list) . "\n\n💡 Rendez-vous sur la page des stages pour postuler !";
                }

                $available = $context['available_internships'] ?? [];
                if (!empty($available)) {
                    $list = [];
                    foreach (array_slice($available, 0, 4) as $av) {
                        $list[] = sprintf("• **%s** chez *%s* (%s)", $av['title'], $av['company'], $av['location']);
                    }
                    return "Voici des offres actuellement ouvertes sur la plateforme :\n\n" . implode("\n", $list);
                }

                return "Aucune offre de stage active ne correspond actuellement à vos critères. De nouvelles opportunités sont publiées régulièrement !";
            }

            if (str_contains($q, 'cv') || str_contains($q, 'conseil') || str_contains($q, 'compétence')) {
                $skills = array_column($student['skills'] ?? [], 'name');
                $skillsStr = !empty($skills) ? implode(', ', $skills) : 'aucune pour le moment';
                return "💡 **Conseils personnalisés pour votre profil** :\n\n" .
                    "• Compétences actuelles déclarées : *" . $skillsStr . "*\n" .
                    "• Pensez à compléter la section **Expériences** et ajouter votre lien GitHub/LinkedIn.\n" .
                    "• Mettez en avant vos projets pratiques récents réalisés à l'université ou en autodidacte.\n" .
                    "• Utilisez notre outil de **Générateur de CV** dans votre tableau de bord.";
            }

            $firstName = $student['first_name'] ?? 'Étudiant';
            if ($isArabic) {
                return "مرحباً بك {$firstName} في مساعد StageConnect الذكي! 👋\nيمكنني مساعدتك في:\n• البحث عن عروض تدريب تناسب مهاراتك\n• متابعة طلبات الترشيح الخاصة بك\n• تحسين سيرتك الذاتية وتطوير مهاراتك البرمجية\nكيف أستطيع مساعدتك اليوم؟";
            }

            return sprintf(
                "Bonjour %s 👋 Je suis votre assistant StageConnect AI !\n\n" .
                "Je peux vous accompagner pour :\n" .
                "• 🔍 **Rechercher des stages** adaptés à vos compétences\n" .
                "• 📋 **Suivre vos candidatures** en direct\n" .
                "• 💡 **Améliorer votre CV** et vos compétences techniques\n\n" .
                "Que souhaitez-vous savoir ?",
                $firstName
            );
        }

        return "Bonjour ! Je suis StageConnect AI, votre assistant dédié pour la recherche et la gestion de stages. Connectez-vous à votre compte étudiant ou entreprise pour profiter d'une assistance sur mesure.";
    }
}
