<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Flashcard;

interface FlashcardRepositoryInterface extends RepositoryInterface
{
    public function findById(int $id): ?Flashcard;

    /**
     * @return list<Flashcard>
     */
    public function findByDeckId(int $deckId): array;

    /**
     * @return list<array{flashcard: Flashcard, box: int, is_due: bool, next_review_at: ?string}>
     */
    public function findByDeckIdWithProgress(int $deckId, int $userId): array;

    public function create(Flashcard $flashcard): Flashcard;

    public function update(Flashcard $flashcard): Flashcard;

    public function delete(int $id): void;
}
