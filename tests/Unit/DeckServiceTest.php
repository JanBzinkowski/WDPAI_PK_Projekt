<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Config;
use App\Core\Database;
use App\Core\Translator;
use App\Exception\ForbiddenException;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Model\Deck;
use App\Model\Enums\Role;
use App\Model\Flashcard;
use App\Model\User;
use App\Repository\DeckRepositoryInterface;
use App\Repository\FlashcardRepositoryInterface;
use App\Repository\PgDeckRepository;
use App\Service\DeckService;
use PDO;
use PHPUnit\Framework\TestCase;

final class InMemoryDeckRepository implements DeckRepositoryInterface
{
    /** @var array<int, Deck> */
    public array $decks = [];
    public int $deletedInTxCount = 0;

    public function findById(int $id): ?Deck
    {
        return $this->decks[$id] ?? null;
    }

    public function findByUserId(int $userId, ?string $search = null): array
    {
        return array_values(array_filter(
            $this->decks,
            static fn (Deck $d): bool => $d->getUserId() === $userId
        ));
    }

    public function findUserDecksOverview(int $userId, ?string $search = null, string $filter = 'all'): array
    {
        $items = [];
        foreach ($this->findByUserId($userId, $search) as $deck) {
            $items[] = [
                'deck' => $deck,
                'author_username' => 'Owner',
                'is_owner' => true,
                'total_cards' => $deck->getFlashcardCount(),
                'due_today' => 0,
                'mastered_cards' => 0,
                'mastery_percent' => 0,
                'last_reviewed_at' => null,
            ];
        }
        return $items;
    }

    public function getDeckStatsForUser(int $deckId, int $userId): array
    {
        return [
            'boxes' => [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0],
            'due_today' => 0,
            'mastered_percent' => 0,
            'total_cards' => 0,
        ];
    }

    public function create(Deck $deck): Deck
    {
        $id = count($this->decks) + 1;
        $created = new Deck(
            $id,
            $deck->getUserId(),
            $deck->getTitle(),
            $deck->getDescription(),
            $deck->isPublic(),
            0,
            '2026-12-01 01:00:00',
            '2026-12-01 01:00:00'
        );
        $this->decks[$id] = $created;
        return $created;
    }

    public function update(Deck $deck): Deck
    {
        $id = (int) $deck->getId();
        $this->decks[$id] = $deck;
        return $deck;
    }

    public function deleteInTransaction(int $deckId): void
    {
        unset($this->decks[$deckId]);
        $this->deletedInTxCount++;
    }

    public function searchPublicDecks(?string $query = null, int $page = 1, int $perPage = 10, string $sort = 'newest'): array
    {
        $filtered = array_values(array_filter(
            $this->decks,
            static fn (Deck $d): bool => $d->isPublic()
        ));

        return [
            'items' => array_map(
                static fn (Deck $d): array => [
                    'deck' => $d,
                    'author_username' => 'Author',
                    'flashcard_count' => $d->getFlashcardCount(),
                ],
                $filtered
            ),
            'total' => count($filtered),
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => max(1, (int) ceil(count($filtered) / max(1, $perPage))),
        ];
    }

    public function initializeUserProgressForDeck(int $userId, int $deckId): int
    {
        return 0;
    }
}

final class InMemoryFlashcardRepository implements FlashcardRepositoryInterface
{
    /** @var array<int, Flashcard> */
    public array $cards = [];

    public function findById(int $id): ?Flashcard
    {
        return $this->cards[$id] ?? null;
    }

    public function findByDeckId(int $deckId): array
    {
        return array_values(array_filter(
            $this->cards,
            static fn (Flashcard $f): bool => $f->getDeckId() === $deckId
        ));
    }

    public function findByDeckIdWithProgress(int $deckId, int $userId): array
    {
        $result = [];
        foreach ($this->findByDeckId($deckId) as $card) {
            $result[] = [
                'flashcard' => $card,
                'box' => 1,
                'is_due' => true,
                'next_review_at' => null,
            ];
        }
        return $result;
    }

    public function create(Flashcard $flashcard): Flashcard
    {
        $id = count($this->cards) + 1;
        $created = new Flashcard(
            $id,
            $flashcard->getDeckId(),
            $flashcard->getFront(),
            $flashcard->getBack(),
            $flashcard->getHint()
        );
        $this->cards[$id] = $created;
        return $created;
    }

    public function update(Flashcard $flashcard): Flashcard
    {
        $id = (int) $flashcard->getId();
        $this->cards[$id] = $flashcard;
        return $flashcard;
    }

    public function delete(int $id): void
    {
        unset($this->cards[$id]);
    }
}

final class DeckServiceTest extends TestCase
{
    private InMemoryDeckRepository $deckRepo;
    private InMemoryFlashcardRepository $cardRepo;
    private DeckService $service;
    private User $owner;
    private User $stranger;
    private User $admin;

    protected function setUp(): void
    {
        $this->deckRepo = new InMemoryDeckRepository();
        $this->cardRepo = new InMemoryFlashcardRepository();
        $this->service = new DeckService($this->deckRepo, $this->cardRepo, new Translator('pl'));

        $this->owner = new User(10, 'owner@example.com', 'h', 'Owner', Role::USER);
        $this->stranger = new User(20, 'stranger@example.com', 'h', 'Stranger', Role::USER);
        $this->admin = new User(99, 'admin@example.com', 'h', 'Admin', Role::ADMIN);
    }

    public function testCreateAndUpdateDeckWithVisibility(): void
    {
        $deck = $this->service->createDeck($this->owner, [
            'title' => 'Angielski B2',
            'description' => 'Zaawansowane zwroty',
            'visibility' => 'PUBLIC',
        ]);

        $this->assertSame(1, $deck->getId());
        $this->assertTrue($deck->isPublic());
        $this->assertSame('Angielski B2', $deck->getTitle());

        $updated = $this->service->updateDeck($this->owner, 1, [
            'title' => 'Angielski C1',
            'description' => 'Poziom ekspercki',
            'visibility' => 'PRIVATE',
        ]);

        $this->assertFalse($updated->isPublic());
        $this->assertSame('Angielski C1', $updated->getTitle());
    }

    public function testCreateDeckValidatesTitleLength(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->createDeck($this->owner, [
            'title' => 'A',
            'visibility' => 'PRIVATE',
        ]);
    }

    public function testStrangerCannotEditOrDeleteOwnersDeckGets403(): void
    {
        $deck = $this->service->createDeck($this->owner, [
            'title' => 'Podstawy PHP',
            'visibility' => 'PUBLIC',
        ]);

        try {
            $this->service->updateDeck($this->stranger, (int) $deck->getId(), [
                'title' => 'Przejęty zestaw',
            ]);
            $this->fail('Expected ForbiddenException on updateDeck');
        } catch (ForbiddenException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(ForbiddenException::class);
        $this->service->deleteDeck($this->stranger, (int) $deck->getId());
    }

    public function testAdminCanDeleteAnyDeckInTransaction(): void
    {
        $deck = $this->service->createDeck($this->owner, [
            'title' => 'Talia do moderacji',
            'visibility' => 'PUBLIC',
        ]);

        $this->service->deleteDeck($this->admin, (int) $deck->getId());

        $this->assertNull($this->deckRepo->findById((int) $deck->getId()));
        $this->assertSame(1, $this->deckRepo->deletedInTxCount);
    }

    public function testStrangerViewingPrivateDeckGets404(): void
    {
        $deck = $this->service->createDeck($this->owner, [
            'title' => 'Prywatne notatki',
            'visibility' => 'PRIVATE',
        ]);

        $this->expectException(NotFoundException::class);
        $this->service->getDeckForViewer((int) $deck->getId(), $this->stranger);
    }

    public function testTransactionalDeleteCascadesFlashcardsAndProgressInDatabase(): void
    {
        $pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('
            CREATE TABLE decks (id INTEGER PRIMARY KEY, user_id INTEGER, title TEXT, description TEXT, is_public INTEGER, flashcard_count INTEGER);
            CREATE TABLE flashcards (id INTEGER PRIMARY KEY, deck_id INTEGER REFERENCES decks(id) ON DELETE CASCADE, front TEXT, back TEXT);
            CREATE TABLE user_flashcard_progress (id INTEGER PRIMARY KEY, user_id INTEGER, flashcard_id INTEGER REFERENCES flashcards(id) ON DELETE CASCADE, box INTEGER);
        ');
        $pdo->exec("INSERT INTO decks VALUES (5, 10, 'Test Cascade', 'Desc', 0, 1)");
        $pdo->exec("INSERT INTO flashcards VALUES (50, 5, 'Front', 'Back')");
        $pdo->exec("INSERT INTO user_flashcard_progress VALUES (500, 10, 50, 2)");

        $db = new Database(new Config('dev', true, 'http://localhost', 'UTC', 8080), $pdo);
        $pgDeckRepo = new PgDeckRepository($db);

        $pgDeckRepo->deleteInTransaction(5);

        $this->assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM decks')->fetchColumn());
        $this->assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM flashcards')->fetchColumn());
        $this->assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM user_flashcard_progress')->fetchColumn());
    }

    public function testMyDecksViewRendersCardsAndEmptyState(): void
    {
        $_SESSION = [];
        $session = new \App\Core\Session(new Config('dev', true, 'http://localhost', 'UTC', 8080));
        $session->set('user_id', 10);
        $session->set('user', $this->owner);

        $controller = new \App\Controller\DeckController(null, $session, $this->service);

        // 1. Stan pusty
        $emptyResponse = $controller->index(new \App\Core\Http\Request('GET', '/decks'));
        $this->assertSame(200, $emptyResponse->getStatusCode());
        $this->assertStringContainsString('decks-empty-state', $emptyResponse->getContent());

        // 2. Zestawy na liście z postępem (%) i powtórkami
        $this->service->createDeck($this->owner, [
            'title' => 'Angielski B2',
            'description' => 'Zaawansowane zwroty',
            'visibility' => 'PUBLIC',
        ]);

        $listResponse = $controller->index(new \App\Core\Http\Request('GET', '/decks'));
        $html = $listResponse->getContent();
        $this->assertSame(200, $listResponse->getStatusCode());
        $this->assertStringContainsString('Angielski B2', $html);
        $this->assertStringContainsString('Nowy zestaw', $html);
        $this->assertStringContainsString('Metoda Leitnera aktywna', $html);
        $this->assertStringNotContainsString('figma.com/api/mcp/asset', $html);
    }

    public function testDeckDetailsViewShowsOwnerControlsAndHidesThemForNonOwner(): void
    {
        $deck = $this->service->createDeck($this->owner, [
            'title' => 'Podstawy PHP',
            'description' => 'Kluczowe pojęcia i OOP w PHP 8+',
            'visibility' => 'PUBLIC',
        ]);
        $deckId = (int) $deck->getId();

        $this->cardRepo->create(new Flashcard(
            null,
            $deckId,
            'Czym jest operator Null Coalescing (??) w PHP?',
            'Zwraca pierwszy nie-nullowy operand.',
            'Składnia & Operatory'
        ));

        $_SESSION = [];
        $ownerSession = new \App\Core\Session(new Config('dev', true, 'http://localhost', 'UTC', 8080));
        $ownerSession->set('user_id', 10);
        $ownerSession->set('user', $this->owner);

        $ownerController = new \App\Controller\DeckController(null, $ownerSession, $this->service);
        $ownerHtml = $ownerController->show(new \App\Core\Http\Request('GET', "/decks/{$deckId}"), $deckId)->getContent();

        $this->assertStringContainsString('System Leitnera', $ownerHtml);
        $this->assertStringContainsString('Rozpocznij powtórkę', $ownerHtml);
        $this->assertStringContainsString('Null Coalescing', $ownerHtml);
        $this->assertStringContainsString('toggle-edit-deck-btn', $ownerHtml);
        $this->assertStringContainsString('toggle-add-card-btn', $ownerHtml);
        $this->assertStringContainsString('data-toggle-card-edit', $ownerHtml);
        $this->assertStringNotContainsString('figma.com/api/mcp/asset', $ownerHtml);

        // Dla innego zalogowanego użytkownika (nie-właściciela): tylko podgląd i nauka
        $_SESSION = [];
        $strangerSession = new \App\Core\Session(new Config('dev', true, 'http://localhost', 'UTC', 8080));
        $strangerSession->set('user_id', 20);
        $strangerSession->set('user', $this->stranger);

        $strangerController = new \App\Controller\DeckController(null, $strangerSession, $this->service);
        $strangerHtml = $strangerController->show(new \App\Core\Http\Request('GET', "/decks/{$deckId}"), $deckId)->getContent();

        $this->assertStringContainsString('System Leitnera', $strangerHtml);
        $this->assertStringContainsString('Rozpocznij powtórkę', $strangerHtml);
        $this->assertStringContainsString('Null Coalescing', $strangerHtml);
        $this->assertStringNotContainsString('toggle-edit-deck-btn', $strangerHtml);
        $this->assertStringNotContainsString('toggle-add-card-btn', $strangerHtml);
        $this->assertStringNotContainsString('data-toggle-card-edit', $strangerHtml);
    }
}
