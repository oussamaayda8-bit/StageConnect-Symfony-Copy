<?php

namespace App\Controller;

use App\Entity\ChatConversation;
use App\Entity\ChatMessage;
use App\Entity\User;
use App\Repository\ChatConversationRepository;
use App\Repository\ChatMessageRepository;
use App\Service\AiAssistantService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/ai')]
#[IsGranted('ROLE_USER')]
class AiChatController extends AbstractController
{
    private const MAX_MESSAGE_LENGTH = 1500;
    private const MIN_REQUEST_INTERVAL_SECONDS = 1;

    public function __construct(
        private AiAssistantService $aiAssistant,
        private ChatConversationRepository $conversationRepo,
        private ChatMessageRepository $messageRepo,
        private EntityManagerInterface $em,
        private LoggerInterface $logger
    ) {
    }

    /**
     * Main chat interaction endpoint.
     */
    #[Route('/chat', name: 'app_ai_chat', methods: ['POST'])]
    public function chat(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if (!$user) {
            return new JsonResponse(['success' => false, 'error' => 'Non authentifié.'], Response::HTTP_UNAUTHORIZED);
        }

        // 1. Parse JSON or Form payload
        $content = $request->getContent();
        $data = [];
        if (!empty($content)) {
            $data = json_decode($content, true) ?? [];
        }
        if (empty($data)) {
            $data = $request->request->all();
        }

        // 2. Validate CSRF token
        $csrfToken = $data['_token'] ?? $request->headers->get('X-CSRF-TOKEN') ?? '';
        if (!$this->isCsrfTokenValid('ai_chat', $csrfToken)) {
            return new JsonResponse(['success' => false, 'error' => 'Jeton de sécurité CSRF invalide.'], Response::HTTP_FORBIDDEN);
        }

        // 3. Validate user message
        $userMessage = trim((string) ($data['message'] ?? ''));
        if (empty($userMessage)) {
            return new JsonResponse(['success' => false, 'error' => 'Le message ne peut pas être vide.'], Response::HTTP_BAD_REQUEST);
        }

        if (mb_strlen($userMessage) > self::MAX_MESSAGE_LENGTH) {
            return new JsonResponse([
                'success' => false,
                'error' => sprintf('Le message est trop long (maximum %d caractères).', self::MAX_MESSAGE_LENGTH),
            ], Response::HTTP_BAD_REQUEST);
        }

        // 4. Rate-limiting check in session
        $session = $request->getSession();
        $lastRequestTime = $session->get('ai_last_chat_ts', 0);
        $currentTime = microtime(true);
        if (($currentTime - $lastRequestTime) < self::MIN_REQUEST_INTERVAL_SECONDS) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Veuillez patienter un instant avant d\'envoyer un nouveau message.',
            ], Response::HTTP_TOO_MANY_REQUESTS);
        }
        $session->set('ai_last_chat_ts', $currentTime);

        // 5. Retrieve or initialize conversation with strict isolation
        $conversationId = isset($data['conversationId']) ? (int) $data['conversationId'] : null;
        $conversation = null;

        if ($conversationId) {
            $conversation = $this->conversationRepo->find($conversationId);
            if ($conversation && $conversation->getUser() !== $user) {
                // Strict isolation: user cannot access other people's conversations
                return new JsonResponse(['success' => false, 'error' => 'Accès refusé à cette conversation.'], Response::HTTP_FORBIDDEN);
            }
        }

        try {
            if (!$conversation) {
                $conversation = new ChatConversation();
                $conversation->setUser($user);
                // Generate clean initial title based on message snippet
                $titleSnippet = mb_substr($userMessage, 0, 45);
                $conversation->setTitle($titleSnippet . (mb_strlen($userMessage) > 45 ? '...' : ''));
                $this->em->persist($conversation);
                $this->em->flush();
            }

            // 6. Record user message
            $chatUserMessage = new ChatMessage();
            $chatUserMessage->setConversation($conversation);
            $chatUserMessage->setRole(ChatMessage::ROLE_USER);
            $chatUserMessage->setContent($userMessage);
            $this->em->persist($chatUserMessage);
            $this->em->flush();

            // 7. Get AI Assistant response
            $assistantReply = $this->aiAssistant->reply($user, $userMessage, $conversation);

            // 8. Record assistant message
            $chatAssistantMessage = new ChatMessage();
            $chatAssistantMessage->setConversation($conversation);
            $chatAssistantMessage->setRole(ChatMessage::ROLE_ASSISTANT);
            $chatAssistantMessage->setContent($assistantReply);
            $this->em->persist($chatAssistantMessage);

            // 9. Update conversation timestamp
            $conversation->setUpdatedAt(new \DateTimeImmutable());
            $this->em->flush();

            return new JsonResponse([
                'success' => true,
                'conversationId' => $conversation->getId(),
                'title' => $conversation->getTitle(),
                'reply' => $assistantReply,
                'time' => (new \DateTimeImmutable())->format('H:i'),
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('[AiChat] Exception caught: ' . $e->getMessage(), [
                'exception_class' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            return new JsonResponse([
                'success' => false,
                'error' => 'Une erreur est survenue lors du traitement de votre demande. Veuillez réessayer.',
                'debug' => $_ENV['APP_ENV'] === 'dev' ? $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine() : null,
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Returns list of user's active conversations.
     */
    #[Route('/conversations', name: 'app_ai_conversations', methods: ['GET'])]
    public function listConversations(): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();
        $conversations = $this->conversationRepo->findByUser($user, 15);

        $data = [];
        foreach ($conversations as $c) {
            $data[] = [
                'id' => $c->getId(),
                'title' => $c->getTitle(),
                'updatedAt' => $c->getUpdatedAt()->format('d/m/Y H:i'),
                'messagesCount' => $c->getMessages()->count(),
            ];
        }

        return new JsonResponse(['success' => true, 'conversations' => $data]);
    }

    /**
     * Loads messages from a specific conversation with strict ownership check.
     */
    #[Route('/conversation/{id}', name: 'app_ai_conversation_detail', methods: ['GET'])]
    public function loadConversation(int $id): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();
        $conversation = $this->conversationRepo->find($id);

        if (!$conversation || $conversation->getUser() !== $user) {
            return new JsonResponse(['success' => false, 'error' => 'Conversation introuvable ou non autorisée.'], Response::HTTP_NOT_FOUND);
        }

        $messages = [];
        foreach ($conversation->getMessages() as $m) {
            $messages[] = [
                'id' => $m->getId(),
                'role' => $m->getRole(),
                'content' => $m->getContent(),
                'time' => $m->getCreatedAt()->format('H:i'),
            ];
        }

        return new JsonResponse([
            'success' => true,
            'conversation' => [
                'id' => $conversation->getId(),
                'title' => $conversation->getTitle(),
                'messages' => $messages,
            ],
        ]);
    }

    /**
     * Start a new fresh conversation session.
     */
    #[Route('/conversation/new', name: 'app_ai_conversation_new', methods: ['POST'])]
    public function newConversation(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();
        $csrfToken = $request->headers->get('X-CSRF-TOKEN') ?? '';

        if (!$this->isCsrfTokenValid('ai_chat', $csrfToken)) {
            return new JsonResponse(['success' => false, 'error' => 'Jeton CSRF invalide.'], Response::HTTP_FORBIDDEN);
        }

        $conversation = new ChatConversation();
        $conversation->setUser($user);
        $conversation->setTitle('Nouvelle discussion');
        $this->em->persist($conversation);
        $this->em->flush();

        return new JsonResponse([
            'success' => true,
            'conversation' => [
                'id' => $conversation->getId(),
                'title' => $conversation->getTitle(),
            ],
        ]);
    }
}
