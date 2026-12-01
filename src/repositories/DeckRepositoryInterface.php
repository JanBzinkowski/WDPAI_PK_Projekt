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

    /**
     * Wyszukuje publiczne zestawy z JOIN do autora (users) oraz paginacją.
     *
     * @return array{
     *     items: list<array{deck: Deck, author_username: string, flashcard_count: int}>,
     *     total: int,
     *     page: int,
     *     per_page: int,
     *     total_pages: int
     * }
     */
    public function searchPublicDecks(?string $query = null, int $page = 1, int $perPage = 10, string $sort = 'newest'): array;

    /**
     * Inicjalizuje indywidualny postęp Leitnera użytkownika dla wszystkich fiszek w zestawie (ON CONFLICT DO NOTHING).
     * Zwraca liczbę nowo dodanych rekordów postępu.
     */
    public function initializeUserProgressForDeck(int $userId, int $deckId): int;
}
