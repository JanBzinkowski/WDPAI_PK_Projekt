<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Translator;
use App\Core\Validator;
use App\Exception\ForbiddenException;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Model\Deck;
use App\Model\Enums\Visibility;
use App\Model\User;
use App\Repository\DeckRepositoryInterface;
use App\Repository\FlashcardRepositoryInterface;
use App\Service\Policies\DeckPolicy;

final class DeckService implements ServiceInterface
{
    private DeckRepositoryInterface $deckRepository;
    private FlashcardRepositoryInterface $flashcardRepository;
    private ?Translator $translator;

    public function __construct(
        DeckRepositoryInterface $deckRepository,
        FlashcardRepositoryInterface $flashcardRepository,
        ?Translator $translator = null
    ) {
        $this->deckRepository = $deckRepository;
        $this->flashcardRepository = $flashcardRepository;
        $this->translator = $translator;
    }

    /**
     * @return list<Deck>
     */
    public function getUserDecks(int $userId, ?string $search = null): array
    {
        return $this->deckRepository->findByUserId($userId, $search);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getUserDecksOverview(int $userId, ?string $search = null, string $filter = 'all'): array
    {
        $allowedFilters = ['all', 'mine', 'saved'];
        $safeFilter = in_array($filter, $allowedFilters, true) ? $filter : 'all';

        return $this->deckRepository->findUserDecksOverview($userId, $search, $safeFilter);
    }

    public function getDeckForViewer(int $deckId, User $viewer): Deck
    {
        $deck = $this->deckRepository->findById($deckId);
        if ($deck === null) {
            throw new NotFoundException($this->tr('decks.not_found', 'Zestaw nie został znaleziony.'));
        }

        if (!DeckPolicy::canView($viewer, $deck)) {
            throw new NotFoundException($this->tr('decks.not_found', 'Zestaw nie został znaleziony.'));
        }

        return $deck;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDeckDetails(int $deckId, User $viewer): array
    {
        $deck = $this->getDeckForViewer($deckId, $viewer);
        $viewerId = (int) $viewer->getId();

        $cardsWithProgress = $this->flashcardRepository->findByDeckIdWithProgress($deckId, $viewerId);
        $stats = $this->deckRepository->getDeckStatsForUser($deckId, $viewerId);

        return [
            'deck' => $deck,
            'can_manage' => DeckPolicy::canEdit($viewer, $deck),
            'flashcards' => $cardsWithProgress,
            'stats' => $stats,
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @throws ValidationException
     */
    public function createDeck(User $actor, array $data): Deck
    {
        $validated = $this->validateDeckData($data);

        $deck = new Deck(
            null,
            (int) $actor->getId(),
            $validated['title'],
            $validated['description'],
            $validated['is_public'],
            0
        );

        return $this->deckRepository->create($deck);
    }

    /**
     * @param array<string, mixed> $data
     * @throws NotFoundException
     * @throws ForbiddenException
     * @throws ValidationException
     */
    public function updateDeck(User $actor, int $deckId, array $data): Deck
    {
        $existing = $this->deckRepository->findById($deckId);
        if ($existing === null) {
            throw new NotFoundException($this->tr('decks.not_found', 'Zestaw nie został znaleziony.'));
        }

        if (!DeckPolicy::canEdit($actor, $existing)) {
            throw new ForbiddenException($this->tr('decks.forbidden', 'Brak uprawnień do edycji tego zestawu.'));
        }

        $validated = $this->validateDeckData($data);

        $updated = new Deck(
            $existing->getId(),
            $existing->getUserId(),
            $validated['title'],
            $validated['description'],
            $validated['is_public'],
            $existing->getFlashcardCount(),
            $existing->getCreatedAt(),
            $existing->getUpdatedAt()
        );

        return $this->deckRepository->update($updated);
    }

    /**
     * @throws NotFoundException
     * @throws ForbiddenException
     */
    public function deleteDeck(User $actor, int $deckId): void
    {
        $existing = $this->deckRepository->findById($deckId);
        if ($existing === null) {
            throw new NotFoundException($this->tr('decks.not_found', 'Zestaw nie został znaleziony.'));
        }

        if (!DeckPolicy::canDelete($actor, $existing)) {
            throw new ForbiddenException($this->tr('decks.forbidden', 'Brak uprawnień do usunięcia tego zestawu.'));
        }

        $this->deckRepository->deleteInTransaction($deckId);
    }

    /**
     * Wyszukiwanie i paginacja wyłącznie publicznych zestawów z informacją o autorze.
     *
     * @return array{
     *     items: list<array{deck: Deck, author_username: string, flashcard_count: int}>,
     *     total: int,
     *     page: int,
     *     per_page: int,
     *     total_pages: int
     * }
     */
    public function discoverPublicDecks(?string $query = null, int $page = 1, int $perPage = 10, string $sort = 'newest'): array
    {
        $allowedSorts = ['newest', 'cards_desc', 'title_asc'];
        $safeSort = in_array($sort, $allowedSorts, true) ? $sort : 'newest';

        return $this->deckRepository->searchPublicDecks($query, max(1, $page), max(1, min(50, $perPage)), $safeSort);
    }

    /**
     * Rozpoczęcie nauki zestawu (publicznego lub własnego) – tworzy własny postęp Leitnera użytkownika.
     * Próba rozpoczęcia nauki prywatnego zestawu innego użytkownika skutkuje 404 NotFoundException.
     *
     * @return array{deck: Deck, initialized_cards: int}
     * @throws NotFoundException
     */
    public function startLearningDeck(User $actor, int $deckId): array
    {
        $deck = $this->getDeckForViewer($deckId, $actor);
        $initialized = $this->deckRepository->initializeUserProgressForDeck((int) $actor->getId(), (int) $deck->getId());

        return [
            'deck' => $deck,
            'initialized_cards' => $initialized,
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return array{title: string, description: ?string, is_public: bool}
     * @throws ValidationException
     */
    private function validateDeckData(array $data): array
    {
        $title = isset($data['title']) ? trim((string) $data['title']) : '';
        $description = isset($data['description']) && trim((string) $data['description']) !== ''
            ? trim((string) $data['description'])
            : null;

        $normalized = [
            'title' => $title,
            'description' => $description ?? '',
        ];

        $validator = Validator::make($normalized, [
            'title' => 'required|min:2|max:200',
            'description' => 'max:1000',
        ], $this->translator);
        $validator->validate();

        $isPublic = false;
        if (isset($data['visibility']) && $data['visibility'] !== '') {
            $visStr = strtoupper(trim((string) $data['visibility']));
            $visEnum = Visibility::tryFrom($visStr);
            if ($visEnum === null) {
                throw new ValidationException(
                    ['visibility' => $this->tr('decks.invalid_visibility', 'Widoczność zestawu musi być PRIVATE lub PUBLIC.')],
                    $this->tr('decks.invalid_visibility', 'Widoczność zestawu musi być PRIVATE lub PUBLIC.')
                );
            }
            $isPublic = $visEnum === Visibility::PUBLIC;
        } elseif (array_key_exists('is_public', $data)) {
            $raw = $data['is_public'];
            $isPublic = $raw === true || $raw === 1 || $raw === '1' || $raw === 'true' || $raw === 'on';
        }

        return [
            'title' => $title,
            'description' => $description,
            'is_public' => $isPublic,
        ];
    }

    private function tr(string $key, string $fallback): string
    {
        if ($this->translator === null) {
            return $fallback;
        }

        $translated = $this->translator->translate($key);
        return $translated === $key ? $fallback : $translated;
    }
}
