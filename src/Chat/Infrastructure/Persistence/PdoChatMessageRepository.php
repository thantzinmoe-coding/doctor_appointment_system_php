<?php

declare(strict_types=1);

namespace App\Chat\Infrastructure\Persistence;

use App\Chat\Domain\Entity\ChatMessage;
use App\Chat\Domain\Repository\ChatMessageRepositoryInterface;
use PDO;

final class PdoChatMessageRepository implements ChatMessageRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function save(ChatMessage $message): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO messages (username, message) VALUES (:username, :message)');
        $stmt->execute([
            ':username' => $message->username(),
            ':message' => $message->message(),
        ]);
    }

    public function findAllOrderedByIdDesc(): array
    {
        $stmt = $this->pdo->query('SELECT id, username, message, created_at FROM messages ORDER BY id DESC');
        $messages = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $messages[] = new ChatMessage(
                isset($row['id']) ? (int) $row['id'] : null,
                (string) ($row['username'] ?? ''),
                (string) ($row['message'] ?? ''),
                isset($row['created_at']) ? (string) $row['created_at'] : null
            );
        }
        return $messages;
    }
}
