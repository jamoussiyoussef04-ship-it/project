<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/bootstrap.php';

function assertChatbotControllerSame(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

function chatbotControllerRequest(array $payload, string $csrfToken = 'chatbot-test-csrf'): array
{
    $body = json_encode($payload, JSON_THROW_ON_ERROR);
    return [
        'POST',
        $csrfToken,
        'chatbot-test-csrf',
        'application/json; charset=utf-8',
        strlen($body),
        $body,
    ];
}

$originalApiKey = getenv('GEMINI_API_KEY');
$originalUserId = $_SESSION['user_id'] ?? null;
$testSessionHash = hash('sha256', session_id());
$testConversationId = null;
$testUnavailableConversationId = null;
$testRegisteredConversationId = null;
unset($_SESSION['user_id']);
putenv('GEMINI_API_KEY=controller-test-only');

try {
    $aiCalls = [];
    $aiService = new AIService(
        static function (
            string $model,
            string $input,
            string $apiKey,
            string $systemInstruction
        ) use (&$aiCalls): array {
            $aiCalls[] = $input;
            assertChatbotControllerSame(
                'controller-test-only',
                $apiKey,
                'The test key was not passed to the AI service.'
            );
            return [
                'httpStatus' => 200,
                'responseBody' => json_encode([
                    'steps' => [[
                        'type' => 'model_output',
                        'content' => [['type' => 'text', 'text' => 'Réponse de test']],
                    ]],
                ], JSON_THROW_ON_ERROR),
                'curlErrorNumber' => 0,
                'curlErrorMessage' => '',
            ];
        },
        static function (int $delayMicroseconds): void {}
    );
    $repository = new ChatConversation($pdo);
    $controller = new ChatbotController($repository, $aiService);

    $result = $controller->handleRequest(...chatbotControllerRequest([
        'action' => 'send',
        'message' => 'كيف نحافظ على الماء؟',
    ]));
    assertChatbotControllerSame(200, $result['status'], 'A valid anonymous chat message was rejected.');
    assertChatbotControllerSame('Réponse de test', $result['payload']['reply'], 'The mocked reply was not returned.');
    assertChatbotControllerSame(1, count($aiCalls), 'The valid request did not call the mocked AI service once.');
    $testConversationId = (int) $result['payload']['conversation_id'];

    $historyResult = $controller->handleRequest(...chatbotControllerRequest(['action' => 'list']));
    assertChatbotControllerSame(200, $historyResult['status'], 'The anonymous conversation list failed.');
    assertChatbotControllerSame(1, count($historyResult['payload']['conversations']), 'The new conversation was not listed.');

    $result = $controller->handleRequest(...chatbotControllerRequest(
        ['action' => 'send', 'message' => 'another message'],
        'invalid-csrf'
    ));
    assertChatbotControllerSame(403, $result['status'], 'An invalid CSRF token was accepted.');
    assertChatbotControllerSame(1, count($aiCalls), 'An invalid CSRF token triggered an AI call.');

    $result = $controller->handleRequest(
        'POST',
        'chatbot-test-csrf',
        'chatbot-test-csrf',
        'application/json',
        1,
        '{'
    );
    assertChatbotControllerSame(400, $result['status'], 'Malformed JSON was not rejected.');
    assertChatbotControllerSame(1, count($aiCalls), 'Malformed JSON triggered an AI call.');

    $result = $controller->handleRequest(
        'POST',
        'chatbot-test-csrf',
        'chatbot-test-csrf',
        'text/plain',
        2,
        '{}'
    );
    assertChatbotControllerSame(415, $result['status'], 'A non-JSON request was accepted.');

    $result = $controller->handleRequest(
        'POST',
        'chatbot-test-csrf',
        'chatbot-test-csrf',
        'application/json',
        16_385,
        str_repeat('x', 16_385)
    );
    assertChatbotControllerSame(413, $result['status'], 'An oversized request was accepted.');

    $result = $controller->handleRequest(
        ...chatbotControllerRequest(['action' => 'send', 'message' => str_repeat('x', 2001)])
    );
    assertChatbotControllerSame(400, $result['status'], 'An over-limit message was accepted.');
    assertChatbotControllerSame(1, count($aiCalls), 'Invalid requests triggered an AI call.');

    $result = $controller->handleRequest(...chatbotControllerRequest([
        'action' => 'load',
        'conversation_id' => $testConversationId,
    ]));
    assertChatbotControllerSame(200, $result['status'], 'The new conversation could not be loaded.');
    assertChatbotControllerSame(
        ['user', 'assistant'],
        array_column($result['payload']['messages'], 'sender_role'),
        'The conversation did not include both user and mocked assistant messages.'
    );

    $unavailableController = new ChatbotController(
        $repository,
        new AIService(
            static function (
                string $model,
                string $input,
                string $apiKey,
                string $systemInstruction
            ): array {
                throw new RuntimeException('Mock Gemini outage.');
            },
            static function (int $delayMicroseconds): void {}
        )
    );
    $result = $unavailableController->handleRequest(...chatbotControllerRequest([
        'action' => 'send',
        'message' => 'Save my question while Gemini is unavailable.',
    ]));
    assertChatbotControllerSame(503, $result['status'], 'A mocked Gemini outage was not surfaced as unavailable.');
    $testUnavailableConversationId = (int) $result['payload']['conversation_id'];
    assertChatbotControllerSame(
        ['user'],
        array_column(
            $repository->messagesForOwner($testUnavailableConversationId, null, $testSessionHash),
            'sender_role'
        ),
        'The user message was not retained when the mocked AI service was unavailable.'
    );

    $registeredUserQuery = $pdo->prepare('SELECT id_user FROM utilisateur ORDER BY id_user LIMIT 1');
    $registeredUserQuery->execute();
    $registeredUserId = (int) $registeredUserQuery->fetchColumn();
    if ($registeredUserId <= 0) {
        throw new RuntimeException('Controller integration tests require a registered user.');
    }
    $_SESSION['user_id'] = $registeredUserId;
    $result = $controller->handleRequest(...chatbotControllerRequest([
        'action' => 'send',
        'message' => 'Registered user history test.',
    ]));
    assertChatbotControllerSame(200, $result['status'], 'A registered user could not create a conversation.');
    $testRegisteredConversationId = (int) $result['payload']['conversation_id'];
    assertChatbotControllerSame(
        ['user', 'assistant'],
        array_column(
            $repository->messagesForOwner($testRegisteredConversationId, $registeredUserId, null),
            'sender_role'
        ),
        'The registered owner could not load their messages.'
    );
    $otherUserController = new ChatbotController($repository, $aiService);
    $_SESSION['user_id'] = $registeredUserId + 1_000_000;
    $result = $otherUserController->handleRequest(...chatbotControllerRequest([
        'action' => 'load',
        'conversation_id' => $testRegisteredConversationId,
    ]));
    assertChatbotControllerSame(404, $result['status'], 'A different user loaded a registered conversation.');

    echo "Chatbot controller/database tests passed; AI responses were mocked.\n";
} finally {
    if ($testConversationId !== null) {
        $repository->deleteForOwner($testConversationId, null, $testSessionHash);
    }
    if ($testUnavailableConversationId !== null) {
        $repository->deleteForOwner($testUnavailableConversationId, null, $testSessionHash);
    }
    if ($testRegisteredConversationId !== null) {
        $registeredUserQuery = $pdo->prepare('SELECT id_user FROM utilisateur ORDER BY id_user LIMIT 1');
        $registeredUserQuery->execute();
        $registeredUserId = (int) $registeredUserQuery->fetchColumn();
        if ($registeredUserId > 0) {
            $repository->deleteForOwner($testRegisteredConversationId, $registeredUserId, null);
        }
    }
    if ($originalUserId === null) {
        unset($_SESSION['user_id']);
    } else {
        $_SESSION['user_id'] = $originalUserId;
    }
    if ($originalApiKey === false) {
        putenv('GEMINI_API_KEY');
    } else {
        putenv('GEMINI_API_KEY=' . $originalApiKey);
    }
}
