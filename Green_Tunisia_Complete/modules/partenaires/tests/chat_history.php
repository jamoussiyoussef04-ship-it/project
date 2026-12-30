<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/bootstrap.php';

function assertChatHistorySame(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

$repository = new ChatConversation($pdo);
$registeredUserQuery = $pdo->prepare('SELECT id_user FROM utilisateur ORDER BY id_user LIMIT 1');
$registeredUserQuery->execute();
$registeredUserId = $registeredUserQuery->fetchColumn();
if ($registeredUserId === false) {
    throw new RuntimeException('Chat history integration tests require at least one registered account.');
}

$registeredUserId = (int) $registeredUserId;
$otherUserId = $registeredUserId + 1_000_000;
$anonymousSessionA = hash('sha256', random_bytes(32));
$anonymousSessionB = hash('sha256', random_bytes(32));
$realSessionHash = hash('sha256', session_id());
$createdConversations = [];

try {
    $registeredId = $repository->createWithFirstMessage(
        $registeredUserId,
        null,
        'Conservation de l’eau',
        'How can I save water at home?'
    );
    $createdConversations[] = [$registeredId, $registeredUserId, null];
    assertChatHistorySame(
        true,
        $repository->addMessage($registeredId, $registeredUserId, null, 'assistant', 'Fix leaks and use water carefully.'),
        'The registered-user assistant message was not saved.'
    );

    $registeredHistory = $repository->findForOwner($registeredId, $registeredUserId, null);
    assertChatHistorySame($registeredId, (int) $registeredHistory['id'], 'The owner could not load their conversation.');
    assertChatHistorySame(
        ['user', 'assistant'],
        array_column($repository->messagesForOwner($registeredId, $registeredUserId, null), 'sender_role'),
        'Registered conversation messages were not returned in order.'
    );
    $registeredIds = array_map(
        static fn(array $conversation): int => (int) $conversation['id'],
        $repository->listForOwner($registeredUserId, null)
    );
    assertChatHistorySame(true, in_array($registeredId, $registeredIds, true), 'The registered conversation was missing from its owner history.');

    assertChatHistorySame(null, $repository->findForOwner($registeredId, $otherUserId, null), 'A different user loaded this conversation.');
    assertChatHistorySame([], $repository->messagesForOwner($registeredId, $otherUserId, null), 'A different user loaded its messages.');
    assertChatHistorySame(false, $repository->addMessage($registeredId, $otherUserId, null, 'user', 'Unauthorized write.'), 'A different user added a message.');
    assertChatHistorySame(false, $repository->deleteForOwner($registeredId, $otherUserId, null), 'A different user deleted the conversation.');
    assertChatHistorySame([], $repository->listForOwner(null, $anonymousSessionA), 'An anonymous session listed a registered conversation.');

    $anonymousId = $repository->createWithFirstMessage(
        null,
        $anonymousSessionA,
        'Réduire les déchets',
        'How do I reduce household waste?'
    );
    $createdConversations[] = [$anonymousId, null, $anonymousSessionA];
    assertChatHistorySame(
        true,
        $repository->addMessage($anonymousId, null, $anonymousSessionA, 'assistant', 'Reuse containers and separate recyclable materials.'),
        'The anonymous assistant message was not saved.'
    );
    assertChatHistorySame(
        $anonymousId,
        (int) $repository->findForOwner($anonymousId, null, $anonymousSessionA)['id'],
        'The original anonymous session could not load its conversation.'
    );
    assertChatHistorySame([], $repository->listForOwner(null, $anonymousSessionB), 'A different anonymous session listed this conversation.');
    assertChatHistorySame(null, $repository->findForOwner($anonymousId, null, $anonymousSessionB), 'A different anonymous session loaded this conversation.');
    assertChatHistorySame(false, $repository->deleteForOwner($anonymousId, null, $anonymousSessionB), 'A different anonymous session deleted this conversation.');
    $registeredIds = array_map(
        static fn(array $conversation): int => (int) $conversation['id'],
        $repository->listForOwner($registeredUserId, null)
    );
    assertChatHistorySame(
        false,
        in_array($anonymousId, $registeredIds, true),
        'A registered user listed an anonymous conversation.'
    );

    $sessionIdConversation = $repository->createWithFirstMessage(
        null,
        $realSessionHash,
        'Secure session identifier',
        'Test the active PHP session owner.'
    );
    $createdConversations[] = [$sessionIdConversation, null, $realSessionHash];
    assertChatHistorySame(false, $realSessionHash === session_id(), 'The session identifier was stored without hashing.');
    $sessionConversationIds = array_map(
        static fn(array $conversation): int => (int) $conversation['id'],
        $repository->listForOwner(null, $realSessionHash)
    );
    assertChatHistorySame(
        true,
        in_array($sessionIdConversation, $sessionConversationIds, true),
        'The active PHP session does not isolate its anonymous conversation.'
    );

    assertChatHistorySame(true, $repository->deleteForOwner($registeredId, $registeredUserId, null), 'The owner could not delete their conversation.');
    $createdConversations = array_values(array_filter(
        $createdConversations,
        static fn(array $conversation): bool => $conversation[0] !== $registeredId
    ));
    $messageCount = $pdo->prepare('SELECT COUNT(*) FROM chat_messages WHERE conversation_id = :conversation_id');
    $messageCount->execute(['conversation_id' => $registeredId]);
    assertChatHistorySame(0, (int) $messageCount->fetchColumn(), 'Deleting a conversation did not cascade to its messages.');

    assertChatHistorySame(true, $repository->deleteForOwner($anonymousId, null, $anonymousSessionA), 'The anonymous owner could not delete their conversation.');
    $createdConversations = array_values(array_filter(
        $createdConversations,
        static fn(array $conversation): bool => $conversation[0] !== $anonymousId
    ));

    echo "Chat history database tests passed for registered owners, isolated anonymous sessions, CRUD, and cascade deletion.\n";
} finally {
    foreach ($createdConversations as [$conversationId, $userId, $sessionHash]) {
        $repository->deleteForOwner($conversationId, $userId, $sessionHash);
    }
}
