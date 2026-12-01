<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Deck;

interface DeckRepositoryInterface extends RepositoryInterface
{
    public function findById(int $id): ?Deck;

    /**
     * @return list<Deck>
     */
    public function findByUserId(int $userId, ?string $search = null): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function findUserDecksOverview(int $userId, ?string $search = null, string $filter = 'all'): array;

    /**
     * @return array{boxes: array<int, int>, due_today: int, mastered_percent: int, total_cards: int}
     */
    public function getDeckStatsForUser(int $deckId, int $userId): array;

    public function create(Deck $deck): Deck;

    public function update(Deck $deck): Deck;

    public function deleteInTransaction(int $deckId): void;
}
