<?php

declare(strict_types=1);

class ChatConversation
{
    public function __construct(private PDO $pdo) {}

    public function createWithFirstMessage(
        ?int $userId,
        ?string $sessionIdHash,
        string $title,
        string $firstMessage
    ): int {
        $this->ownerCriteria($userId, $sessionIdHash);
        $title = trim($title);
        $firstMessage = trim($firstMessage);
        if ($title === '' || $this->characterLength($title) > 160 || $firstMessage === '') {
            throw new InvalidArgumentException('Conversation title or first message is invalid.');
        }

        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO chat_conversations (user_id, session_id_hash, title)
                 VALUES (:user_id, :session_id_hash, :title)'
            );
            $statement->execute([
                'user_id' => $userId,
                'session_id_hash' => $sessionIdHash,
                'title' => $title,
            ]);
            $conversationId = (int) $this->pdo->lastInsertId();

            $this->insertMessage($conversationId, 'user', $firstMessage);
            $this->pdo->commit();
            return $conversationId;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function addMessage(
        int $conversationId,
        ?int $userId,
        ?string $sessionIdHash,
        string $senderRole,
        string $content
    ): bool {
        if ($conversationId <= 0 || !in_array($senderRole, ['user', 'assistant'], true) || trim($content) === '') {
            throw new InvalidArgumentException('Conversation message is invalid.');
        }

        $owner = $this->ownerCriteria($userId, $sessionIdHash);
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO chat_messages (conversation_id, sender_role, content)
                 SELECT c.id, :sender_role, :content
                 FROM chat_conversations c
                 WHERE c.id = :conversation_id AND ' . $owner['where']
            );
            $statement->execute([
                'conversation_id' => $conversationId,
                'sender_role' => $senderRole,
                'content' => $content,
            ] + $owner['parameters']);

            if ($statement->rowCount() !== 1) {
                $this->pdo->rollBack();
                return false;
            }

            $statement = $this->pdo->prepare(
                'UPDATE chat_conversations
                 SET updated_at = CURRENT_TIMESTAMP
                 WHERE id = :conversation_id AND ' . $owner['where']
            );
            $statement->execute(['conversation_id' => $conversationId] + $owner['parameters']);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /** @return array<int, array{id: int|string, title: string, created_at: string, updated_at: string}> */
    public function listForOwner(?int $userId, ?string $sessionIdHash): array
    {
        $owner = $this->ownerCriteria($userId, $sessionIdHash);
        $statement = $this->pdo->prepare(
            'SELECT id, title, created_at, updated_at
             FROM chat_conversations
             WHERE ' . $owner['where'] . '
             ORDER BY updated_at DESC, id DESC'
        );
        $statement->execute($owner['parameters']);
        return $statement->fetchAll();
    }

    public function findForOwner(
        int $conversationId,
        ?int $userId,
        ?string $sessionIdHash
    ): ?array {
        if ($conversationId <= 0) {
            return null;
        }
        $owner = $this->ownerCriteria($userId, $sessionIdHash);
        $statement = $this->pdo->prepare(
            'SELECT id, title, created_at, updated_at
             FROM chat_conversations
             WHERE id = :conversation_id AND ' . $owner['where']
        );
        $statement->execute([
            'conversation_id' => $conversationId,
        ] + $owner['parameters']);
        return $statement->fetch() ?: null;
    }

    /** @return array<int, array{id: int|string, sender_role: string, content: string, created_at: string}> */
    public function messagesForOwner(
        int $conversationId,
        ?int $userId,
        ?string $sessionIdHash
    ): array {
        if ($conversationId <= 0) {
            return [];
        }
        $owner = $this->ownerCriteria($userId, $sessionIdHash);
        $statement = $this->pdo->prepare(
            'SELECT m.id, m.sender_role, m.content, m.created_at
             FROM chat_messages m
             JOIN chat_conversations c ON c.id = m.conversation_id
             WHERE c.id = :conversation_id AND ' . $owner['where'] . '
             ORDER BY m.id ASC'
        );
        $statement->execute([
            'conversation_id' => $conversationId,
        ] + $owner['parameters']);
        return $statement->fetchAll();
    }

    public function deleteForOwner(
        int $conversationId,
        ?int $userId,
        ?string $sessionIdHash
    ): bool {
        if ($conversationId <= 0) {
            return false;
        }
        $owner = $this->ownerCriteria($userId, $sessionIdHash);
        $statement = $this->pdo->prepare(
            'DELETE FROM chat_conversations
             WHERE id = :conversation_id AND ' . $owner['where']
        );
        $statement->execute([
            'conversation_id' => $conversationId,
        ] + $owner['parameters']);
        return $statement->rowCount() === 1;
    }

    private function insertMessage(int $conversationId, string $senderRole, string $content): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO chat_messages (conversation_id, sender_role, content)
             VALUES (:conversation_id, :sender_role, :content)'
        );
        $statement->execute([
            'conversation_id' => $conversationId,
            'sender_role' => $senderRole,
            'content' => $content,
        ]);
    }

    /**
     * @return array{where: string, parameters: array<string, int|string>}
     */
    private function ownerCriteria(?int $userId, ?string $sessionIdHash): array
    {
        if (($userId === null) === ($sessionIdHash === null)) {
            throw new InvalidArgumentException('Exactly one conversation owner identity is required.');
        }
        if ($userId !== null) {
            if ($userId <= 0) {
                throw new InvalidArgumentException('The user ID is invalid.');
            }
            return [
                'where' => 'user_id = :owner_user_id AND session_id_hash IS NULL',
                'parameters' => ['owner_user_id' => $userId],
            ];
        }
        if (!is_string($sessionIdHash) || preg_match('/\A[a-f0-9]{64}\z/', $sessionIdHash) !== 1) {
            throw new InvalidArgumentException('The anonymous session identifier is invalid.');
        }
        return [
            'where' => 'user_id IS NULL AND session_id_hash = :owner_session_hash',
            'parameters' => ['owner_session_hash' => $sessionIdHash],
        ];
    }

    private function characterLength(string $value): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }
        $length = preg_match_all('/./us', $value);
        if ($length === false) {
            throw new InvalidArgumentException('The text is not valid UTF-8.');
        }
        return $length;
    }
}
