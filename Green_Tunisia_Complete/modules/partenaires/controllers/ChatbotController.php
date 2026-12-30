<?php

declare(strict_types=1);

class ChatbotController
{
    private const MAX_MESSAGE_LENGTH = 2000;
    private const MAX_REQUEST_BYTES = 16_384;

    public function __construct(
        private ChatConversation $conversations,
        private ?AIService $aiService = null
    ) {}

    public function index(): void
    {
        $pageTitle = 'GREEN AI · Assistant écologique';
        $activePage = 'chatbot';
        $csrfToken = csrf_token();
        require __DIR__ . '/../views/chatbot/index.php';
    }

    public function respond(): never
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        $requestBody = file_get_contents('php://input', false, null, 0, self::MAX_REQUEST_BYTES + 1);
        $result = $this->handleRequest(
            (string) ($_SERVER['REQUEST_METHOD'] ?? ''),
            (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''),
            (string) ($_SESSION['csrf_token'] ?? ''),
            (string) ($_SERVER['CONTENT_TYPE'] ?? ''),
            (int) ($_SERVER['CONTENT_LENGTH'] ?? 0),
            $requestBody === false ? '' : $requestBody
        );
        $this->sendJson($result['status'], $result['payload']);
    }

    /**
     * @return array{status: int, payload: array<string, mixed>}
     */
    public function handleRequest(
        string $method,
        string $csrfHeader,
        string $sessionToken,
        string $contentTypeHeader,
        int $contentLength,
        string $requestBody
    ): array {
        if ($method !== 'POST') {
            return ['status' => 405, 'payload' => ['error' => 'Méthode non autorisée.']];
        }

        if ($csrfHeader === '' || $sessionToken === '' || !hash_equals($sessionToken, $csrfHeader)) {
            return ['status' => 403, 'payload' => ['error' => 'Votre session a expiré. Actualisez la page puis réessayez.']];
        }

        $contentType = strtolower(trim(explode(';', $contentTypeHeader)[0]));
        if ($contentType !== 'application/json') {
            return ['status' => 415, 'payload' => ['error' => 'Le format de la requête doit être JSON.']];
        }

        if ($contentLength > self::MAX_REQUEST_BYTES || strlen($requestBody) > self::MAX_REQUEST_BYTES) {
            return ['status' => 413, 'payload' => ['error' => 'Le message est trop volumineux.']];
        }

        try {
            $request = json_decode($requestBody, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            return ['status' => 400, 'payload' => ['error' => 'La requête est invalide.']];
        }
        if (!is_array($request)) {
            return ['status' => 400, 'payload' => ['error' => 'La requête est invalide.']];
        }

        $action = $request['action'] ?? 'send';
        if (!is_string($action) || !in_array($action, ['send', 'list', 'load', 'delete'], true)) {
            return ['status' => 400, 'payload' => ['error' => 'Action de conversation invalide.']];
        }

        [$userId, $sessionIdHash] = $this->currentOwner();

        try {
            if ($action === 'list') {
                return [
                    'status' => 200,
                    'payload' => ['conversations' => $this->conversations->listForOwner($userId, $sessionIdHash)],
                ];
            }

            if ($action === 'load' || $action === 'delete') {
                $conversationId = $this->conversationId($request['conversation_id'] ?? null);
                if ($conversationId === null) {
                    return ['status' => 400, 'payload' => ['error' => 'Identifiant de conversation invalide.']];
                }

                if ($action === 'delete') {
                    if (!$this->conversations->deleteForOwner($conversationId, $userId, $sessionIdHash)) {
                        return ['status' => 404, 'payload' => ['error' => 'Conversation introuvable.']];
                    }
                    return ['status' => 200, 'payload' => ['deleted' => true, 'conversation_id' => $conversationId]];
                }

                $conversation = $this->conversations->findForOwner($conversationId, $userId, $sessionIdHash);
                if ($conversation === null) {
                    return ['status' => 404, 'payload' => ['error' => 'Conversation introuvable.']];
                }
                return [
                    'status' => 200,
                    'payload' => [
                        'conversation' => $conversation,
                        'messages' => $this->conversations->messagesForOwner(
                            $conversationId,
                            $userId,
                            $sessionIdHash
                        ),
                    ],
                ];
            }

            return $this->sendMessage($request, $userId, $sessionIdHash);
        } catch (PDOException $exception) {
            $sqlState = preg_replace('/[^A-Z0-9]/i', '', (string) $exception->getCode()) ?? 'unknown';
            error_log('[GREEN AI history] Database operation failed; sqlstate=' . $sqlState);
            return ['status' => 500, 'payload' => ['error' => 'L’historique GREEN AI est momentanément indisponible.']];
        }
    }

    /**
     * @param array<string, mixed> $request
     * @return array{status: int, payload: array<string, mixed>}
     */
    private function sendMessage(array $request, ?int $userId, ?string $sessionIdHash): array
    {
        $message = is_string($request['message'] ?? null) ? trim($request['message']) : '';
        if ($message === '' || preg_match('//u', $message) !== 1) {
            return ['status' => 400, 'payload' => ['error' => 'Saisissez un message valide.']];
        }

        $messageLength = function_exists('mb_strlen')
            ? mb_strlen($message, 'UTF-8')
            : preg_match_all('/./us', $message);
        if ($messageLength === false || $messageLength > self::MAX_MESSAGE_LENGTH) {
            return ['status' => 400, 'payload' => ['error' => 'Votre message ne peut pas dépasser 2000 caractères.']];
        }

        $conversationId = null;
        if (array_key_exists('conversation_id', $request) && $request['conversation_id'] !== null) {
            $conversationId = $this->conversationId($request['conversation_id']);
            if ($conversationId === null) {
                return ['status' => 400, 'payload' => ['error' => 'Identifiant de conversation invalide.']];
            }
            if ($this->conversations->findForOwner($conversationId, $userId, $sessionIdHash) === null) {
                return ['status' => 404, 'payload' => ['error' => 'Conversation introuvable.']];
            }
            if (!$this->conversations->addMessage($conversationId, $userId, $sessionIdHash, 'user', $message)) {
                return ['status' => 404, 'payload' => ['error' => 'Conversation introuvable.']];
            }
        } else {
            $conversationId = $this->conversations->createWithFirstMessage(
                $userId,
                $sessionIdHash,
                $this->conversationTitle($message),
                $message
            );
        }

        try {
            $aiService = $this->aiService ?? new AIService();
            $reply = $aiService->generate($message);
        } catch (GeminiHttpException $exception) {
            if ($exception->httpStatus === 429 || str_contains(strtolower($exception->getMessage()), 'quota')) {
                return [
                    'status' => 429,
                    'payload' => [
                        'error' => 'Le quota de GREEN AI est temporairement épuisé. Réessayez plus tard.',
                        'conversation_id' => $conversationId,
                    ],
                ];
            }
            return [
                'status' => 503,
                'payload' => [
                    'error' => 'GREEN AI est momentanément indisponible. Réessayez dans quelques instants.',
                    'conversation_id' => $conversationId,
                ],
            ];
        } catch (RuntimeException $exception) {
            return [
                'status' => 503,
                'payload' => [
                    'error' => 'GREEN AI est momentanément indisponible. Réessayez dans quelques instants.',
                    'conversation_id' => $conversationId,
                ],
            ];
        }

        if (!$this->conversations->addMessage($conversationId, $userId, $sessionIdHash, 'assistant', $reply)) {
            return ['status' => 404, 'payload' => ['error' => 'Conversation introuvable.']];
        }

        return [
            'status' => 200,
            'payload' => [
                'conversation_id' => $conversationId,
                'reply' => $reply,
            ],
        ];
    }

    /** @return array{0: int|null, 1: string|null} */
    private function currentOwner(): array
    {
        $rawUserId = $_SESSION['user_id'] ?? null;
        if ($rawUserId !== null && $rawUserId !== '') {
            $userId = filter_var($rawUserId, FILTER_VALIDATE_INT);
            if ($userId === false || $userId <= 0) {
                throw new RuntimeException('The authenticated session has an invalid user ID.');
            }
            return [$userId, null];
        }

        $sessionId = session_id();
        if ($sessionId === '') {
            throw new RuntimeException('An active session is required for anonymous chat history.');
        }
        return [null, hash('sha256', $sessionId)];
    }

    private function conversationId(mixed $value): ?int
    {
        if (!is_int($value) && (!is_string($value) || preg_match('/\A[1-9][0-9]*\z/', $value) !== 1)) {
            return null;
        }
        $conversationId = filter_var($value, FILTER_VALIDATE_INT);
        return $conversationId !== false && $conversationId > 0 ? $conversationId : null;
    }

    private function conversationTitle(string $message): string
    {
        $title = preg_replace('/\s+/u', ' ', trim($message));
        if ($title === null) {
            throw new InvalidArgumentException('The conversation title could not be generated.');
        }
        $length = function_exists('mb_strlen')
            ? mb_strlen($title, 'UTF-8')
            : preg_match_all('/./us', $title);
        if ($length === false) {
            throw new InvalidArgumentException('The conversation title is not valid UTF-8.');
        }
        if ($length <= 160) {
            return $title;
        }
        if (function_exists('mb_substr')) {
            return mb_substr($title, 0, 159, 'UTF-8') . '…';
        }
        $characters = preg_split('//u', $title, -1, PREG_SPLIT_NO_EMPTY);
        if ($characters === false) {
            throw new InvalidArgumentException('The conversation title is not valid UTF-8.');
        }
        return implode('', array_slice($characters, 0, 159)) . '…';
    }

    /** @param array<string, mixed> $payload */
    private function sendJson(int $status, array $payload): never
    {
        http_response_code($status);
        try {
            echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        } catch (JsonException $exception) {
            http_response_code(500);
            echo '{"error":"Une erreur inattendue est survenue."}';
        }
        exit;
    }
}
