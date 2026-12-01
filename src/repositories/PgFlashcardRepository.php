<?php

declare(strict_types=1);

namespace App\Repository;

use App\Exception\NotFoundException;
use App\Model\Flashcard;
use PDO;

final class PgFlashcardRepository extends BaseRepository implements FlashcardRepositoryInterface
{
    public function findById(int $id): ?Flashcard
    {
        $row = $this->fetchOne('SELECT * FROM flashcards WHERE id = :id', ['id' => $id]);
        return $row !== null ? Flashcard::fromRow($row) : null;
    }

    public function findByDeckId(int $deckId): array
    {
        $rows = $this->fetchAll(
            'SELECT * FROM flashcards WHERE deck_id = :deck_id ORDER BY id ASC',
            ['deck_id' => $deckId]
        );

        return array_map(static fn (array $r): Flashcard => Flashcard::fromRow($r), $rows);
    }

    public function findByDeckIdWithProgress(int $deckId, int $userId): array
    {
        $rows = $this->fetchAll('
            SELECT
                f.*,
                COALESCE(ufp.box, 1) AS user_box,
                ufp.next_review_at AS user_next_review_at
            FROM flashcards f
            LEFT JOIN user_flashcard_progress ufp
                ON ufp.flashcard_id = f.id AND ufp.user_id = :user_id
            WHERE f.deck_id = :deck_id
            ORDER BY f.id ASC
        ', [
            'deck_id' => $deckId,
            'user_id' => $userId,
        ]);

        $now = time();
        $items = [];

        foreach ($rows as $row) {
            $nextReview = isset($row['user_next_review_at']) ? (string) $row['user_next_review_at'] : null;
            $isDue = $nextReview === null || strtotime($nextReview) <= $now;

            $items[] = [
                'flashcard' => Flashcard::fromRow($row),
                'box' => max(1, min(5, (int) ($row['user_box'] ?? 1))),
                'is_due' => $isDue,
                'next_review_at' => $nextReview,
            ];
        }

        return $items;
    }

    public function create(Flashcard $flashcard): Flashcard
    {
        return $this->transactional(function (PDO $pdo) use ($flashcard): Flashcard {
            $stmt = $pdo->prepare('
                INSERT INTO flashcards (deck_id, front, back, hint, created_at, updated_at)
                VALUES (:deck_id, :front, :back, :hint, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                RETURNING *
            ');
            $stmt->execute([
                'deck_id' => $flashcard->getDeckId(),
                'front' => $flashcard->getFront(),
                'back' => $flashcard->getBack(),
                'hint' => $flashcard->getHint(),
            ]);

            $row = $stmt->fetch();
            return Flashcard::fromRow(is_array($row) ? $row : []);
        });
    }

    public function update(Flashcard $flashcard): Flashcard
    {
        $cardId = (int) $flashcard->getId();
        $this->execute('
            UPDATE flashcards
            SET front = :front,
                back = :back,
                hint = :hint,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ', [
            'id' => $cardId,
            'front' => $flashcard->getFront(),
            'back' => $flashcard->getBack(),
            'hint' => $flashcard->getHint(),
        ]);

        $reloaded = $this->findById($cardId);
        if ($reloaded === null) {
            throw new NotFoundException('Fiszka nie została znaleziona.');
        }

        return $reloaded;
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM flashcards WHERE id = :id', ['id' => $id]);
    }
}
