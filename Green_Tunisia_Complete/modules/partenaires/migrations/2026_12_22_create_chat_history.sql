CREATE TABLE chat_conversations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT NULL,
    session_id_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    title VARCHAR(160) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_chat_conversations_user_updated (user_id, updated_at),
    KEY idx_chat_conversations_session_updated (session_id_hash, updated_at),
    CONSTRAINT chk_chat_conversations_owner CHECK (
        (user_id IS NOT NULL AND session_id_hash IS NULL)
        OR (user_id IS NULL AND session_id_hash IS NOT NULL)
    ),
    CONSTRAINT fk_chat_conversations_user
        FOREIGN KEY (user_id) REFERENCES utilisateur (id_user)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE chat_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conversation_id BIGINT UNSIGNED NOT NULL,
    sender_role ENUM('user', 'assistant') NOT NULL,
    content MEDIUMTEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_chat_messages_conversation_created (conversation_id, created_at, id),
    CONSTRAINT fk_chat_messages_conversation
        FOREIGN KEY (conversation_id) REFERENCES chat_conversations (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
