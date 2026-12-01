<?php

declare(strict_types=1);

namespace App\Repository;

use App\Exception\NotFoundException;
use App\Model\Deck;
use PDO;

final class PgDeckRepository extends BaseRepository implements DeckRepositoryInterface
{
    public function findById(int $id): ?Deck
    {
        $row = $this->fetchOne('SELECT * FROM decks WHERE id = :id', ['id' => $id]);
        return $row !== null ? Deck::fromRow($row) : null;
    }

    public function findByUserId(int $userId, ?string $search = null): array
    {
        $params = ['user_id' => $userId];
        $sql = 'SELECT * FROM decks WHERE user_id = :user_id';

        if ($search !== null && trim($search) !== '') {
            $sql .= ' AND (LOWER(title) LIKE LOWER(:q) OR LOWER(COALESCE(description, \'\')) LIKE LOWER(:q))';
            $params['q'] = '%' . trim($search) . '%';
        }

        $sql .= ' ORDER BY updated_at DESC, id DESC';
        $rows = $this->fetchAll($sql, $params);

        return array_map(static fn (array $r): Deck => Deck::fromRow($r), $rows);
    }

    public function findUserDecksOverview(int $userId, ?string $search = null, string $filter = 'all'): array
    {
        $params = ['user_id' => $userId];
        $whereFilter = match ($filter) {
            'mine' => 'd.user_id = :user_id',
            'saved' => '(d.user_id <> :user_id AND EXISTS (
                SELECT 1 FROM user_flashcard_progress ufp2
                INNER JOIN flashcards f2 ON f2.id = ufp2.flashcard_id
                WHERE f2.deck_id = d.id AND ufp2.user_id = :user_id
            ))',
            default => '(d.user_id = :user_id OR EXISTS (
                SELECT 1 FROM user_flashcard_progress ufp2
                INNER JOIN flashcards f2 ON f2.id = ufp2.flashcard_id
                WHERE f2.deck_id = d.id AND ufp2.user_id = :user_id
            ))',
        };

        if ($search !== null && trim($search) !== '') {
            $whereFilter .= ' AND (LOWER(d.title) LIKE LOWER(:q) OR LOWER(COALESCE(d.description, \'\')) LIKE LOWER(:q))';
            $params['q'] = '%' . trim($search) . '%';
        }

        $sql = "
            SELECT
                d.*,
                u.username AS author_username,
                COUNT(DISTINCT f.id) AS actual_card_count,
                COUNT(DISTINCT CASE
                    WHEN f.id IS NOT NULL AND (ufp.id IS NULL OR ufp.next_review_at <= CURRENT_TIMESTAMP)
                    THEN f.id
                END) AS due_today,
                COUNT(DISTINCT CASE
                    WHEN ufp.box >= 4 THEN f.id
                END) AS mastered_cards,
                MAX(ufp.last_reviewed_at) AS last_reviewed_at
            FROM decks d
            INNER JOIN users u ON u.id = d.user_id
            LEFT JOIN flashcards f ON f.deck_id = d.id
            LEFT JOIN user_flashcard_progress ufp ON ufp.flashcard_id = f.id AND ufp.user_id = :user_id
            WHERE {$whereFilter}
            GROUP BY d.id, u.username
            ORDER BY d.updated_at DESC, d.id DESC
        ";

        $rows = $this->fetchAll($sql, $params);
        $result = [];

        foreach ($rows as $row) {
            $deck = Deck::fromRow($row);
            $totalCards = max($deck->getFlashcardCount(), (int) ($row['actual_card_count'] ?? 0));
            $dueToday = (int) ($row['due_today'] ?? 0);
            $masteredCards = (int) ($row['mastered_cards'] ?? 0);
            $masteryPercent = $totalCards > 0
                ? (int) min(100, round(($masteredCards / $totalCards) * 100))
                : 0;

            $result[] = [
                'deck' => $deck,
                'author_username' => (string) ($row['author_username'] ?? ''),
                'is_owner' => $deck->getUserId() === $userId,
                'total_cards' => $totalCards,
                'due_today' => $dueToday,
                'mastered_cards' => $masteredCards,
                'mastery_percent' => $masteryPercent,
                'last_reviewed_at' => $row['last_reviewed_at'] ?? null,
            ];
        }

        return $result;
    }

    public function getDeckStatsForUser(int $deckId, int $userId): array
    {
        $rows = $this->fetchAll('
            SELECT
                f.id AS flashcard_id,
                COALESCE(ufp.box, 1) AS box,
                ufp.next_review_at
            FROM flashcards f
            LEFT JOIN user_flashcard_progress ufp
                ON ufp.flashcard_id = f.id AND ufp.user_id = :user_id
            WHERE f.deck_id = :deck_id
        ', [
            'deck_id' => $deckId,
            'user_id' => $userId,
        ]);

        $boxes = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
        $dueToday = 0;
        $nowTs = time();

        foreach ($rows as $r) {
            $box = max(1, min(5, (int) ($r['box'] ?? 1)));
            $boxes[$box]++;

            $nextReview = $r['next_review_at'] ?? null;
            if ($nextReview === null || strtotime((string) $nextReview) <= $nowTs) {
                $dueToday++;
            }
        }

        $totalCards = count($rows);
        $mastered = $boxes[4] + $boxes[5];
        $masteredPercent = $totalCards > 0
            ? (int) min(100, round(($mastered / $totalCards) * 100))
            : 0;

        return [
            'boxes' => $boxes,
            'due_today' => $dueToday,
            'mastered_percent' => $masteredPercent,
            'total_cards' => $totalCards,
        ];
    }

    public function create(Deck $deck): Deck
    {
        return $this->transactional(function (PDO $pdo) use ($deck): Deck {
            $stmt = $pdo->prepare('
                INSERT INTO decks (user_id, title, description, is_public, flashcard_count, created_at, updated_at)
                VALUES (:user_id, :title, :description, :is_public, 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                RETURNING *
            ');
            $stmt->execute([
                'user_id' => $deck->getUserId(),
                'title' => $deck->getTitle(),
                'description' => $deck->getDescription(),
                'is_public' => $deck->isPublic() ? 'true' : 'false',
            ]);

            $row = $stmt->fetch();
            return Deck::fromRow(is_array($row) ? $row : []);
        });
    }

    public function update(Deck $deck): Deck
    {
        $deckId = (int) $deck->getId();
        $this->execute('
            UPDATE decks
            SET title = :title,
                description = :description,
                is_public = :is_public,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ', [
            'id' => $deckId,
            'title' => $deck->getTitle(),
            'description' => $deck->getDescription(),
            'is_public' => $deck->isPublic() ? 'true' : 'false',
        ]);

        $reloaded = $this->findById($deckId);
        if ($reloaded === null) {
            throw new NotFoundException('Zestaw nie został znaleziony.');
        }

        return $reloaded;
    }

    public function deleteInTransaction(int $deckId): void
    {
        $this->transactional(function (PDO $pdo) use ($deckId): void {
            $stmt = $pdo->prepare('DELETE FROM decks WHERE id = :id');
            $stmt->execute(['id' => $deckId]);
        });
    }
}
