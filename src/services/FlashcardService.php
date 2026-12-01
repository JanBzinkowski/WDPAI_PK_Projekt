<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Translator;
use App\Core\Validator;
use App\Exception\ForbiddenException;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Model\Deck;
use App\Model\Flashcard;
use App\Model\User;
use App\Repository\DeckRepositoryInterface;
use App\Repository\FlashcardRepositoryInterface;
use App\Service\Policies\DeckPolicy;

final class FlashcardService implements ServiceInterface
{
    public const MAX_FRONT_LENGTH = 500;
    public const MAX_BACK_LENGTH = 1500;
    public const MAX_HINT_LENGTH = 200;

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
     * @param array<string, mixed> $data
     * @throws NotFoundException
     * @throws ForbiddenException
     * @throws ValidationException
     */
    public function addFlashcard(User $actor, int $deckId, array $data): Flashcard
    {
        $deck = $this->requireEditableDeck($actor, $deckId);
        $validated = $this->validateFlashcardData($data);

        $flashcard = new Flashcard(
            null,
            (int) $deck->getId(),
            $validated['front'],
            $validated['back'],
            $validated['hint']
        );

        return $this->flashcardRepository->create($flashcard);
    }

    /**
     * @param array<string, mixed> $data
     * @throws NotFoundException
     * @throws ForbiddenException
     * @throws ValidationException
     */
    public function updateFlashcard(User $actor, int $deckId, int $flashcardId, array $data): Flashcard
    {
        $this->requireEditableDeck($actor, $deckId);
        $existing = $this->requireDeckFlashcard($deckId, $flashcardId);
        $validated = $this->validateFlashcardData($data);

        $updated = new Flashcard(
            $existing->getId(),
            $existing->getDeckId(),
            $validated['front'],
            $validated['back'],
            $validated['hint'],
            $existing->getCreatedAt(),
            $existing->getUpdatedAt()
        );

        return $this->flashcardRepository->update($updated);
    }

    /**
     * @throws NotFoundException
     * @throws ForbiddenException
     */
    public function deleteFlashcard(User $actor, int $deckId, int $flashcardId): void
    {
        $this->requireEditableDeck($actor, $deckId);
        $existing = $this->requireDeckFlashcard($deckId, $flashcardId);

        $this->flashcardRepository->delete((int) $existing->getId());
    }

    private function requireEditableDeck(User $actor, int $deckId): Deck
    {
        $deck = $this->deckRepository->findById($deckId);
        if ($deck === null) {
            throw new NotFoundException($this->tr('decks.not_found', 'Zestaw nie został znaleziony.'));
        }

        if (!DeckPolicy::canEdit($actor, $deck)) {
            throw new ForbiddenException($this->tr('flashcards.forbidden', 'Możesz zarządzać fiszkami wyłącznie we własnych zestawach.'));
        }

        return $deck;
    }

    private function requireDeckFlashcard(int $deckId, int $flashcardId): Flashcard
    {
        $card = $this->flashcardRepository->findById($flashcardId);
        if ($card === null || $card->getDeckId() !== $deckId) {
            throw new NotFoundException($this->tr('flashcards.not_found', 'Fiszka nie została znaleziona w wybranym zestawie.'));
        }

        return $card;
    }

    /**
     * @param array<string, mixed> $data
     * @return array{front: string, back: string, hint: ?string}
     * @throws ValidationException
     */
    private function validateFlashcardData(array $data): array
    {
        $front = isset($data['front']) ? trim((string) $data['front']) : '';
        $back = isset($data['back']) ? trim((string) $data['back']) : '';
        $hint = isset($data['hint']) && trim((string) $data['hint']) !== ''
            ? trim((string) $data['hint'])
            : null;

        $validator = Validator::make([
            'front' => $front,
            'back' => $back,
            'hint' => $hint ?? '',
        ], [
            'front' => 'required|min:1|max:' . self::MAX_FRONT_LENGTH,
            'back' => 'required|min:1|max:' . self::MAX_BACK_LENGTH,
            'hint' => 'max:' . self::MAX_HINT_LENGTH,
        ], $this->translator);

        $validator->validate();

        return [
            'front' => $front,
            'back' => $back,
            'hint' => $hint,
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
