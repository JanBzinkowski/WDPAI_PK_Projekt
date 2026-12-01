<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\DiscoverController;
use App\Core\Config;
use App\Core\Database;
use App\Core\Http\Request;
use App\Core\Session;
use App\Exception\NotFoundException;
use App\Model\Enums\Role;
use App\Model\User;
use App\Repository\PgDeckRepository;
use App\Repository\PgFlashcardRepository;
use App\Service\DeckService;
use PDO;
use PHPUnit\Framework\TestCase;

final class DiscoverDecksTest extends TestCase
{
    private PDO $pdo;
    private DeckService $deckService;
    private DiscoverController $controller;
    private Session $session;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $this->pdo->exec("
            CREATE TABLE users (
                id INTEGER PRIMARY KEY,
                username TEXT NOT NULL
            );
            CREATE TABLE decks (
                id INTEGER PRIMARY KEY,
                user_id INTEGER NOT NULL,
                title TEXT NOT NULL,
                description TEXT NULL,
                is_public INTEGER NOT NULL DEFAULT 0,
                flashcard_count INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL
            );
            CREATE TABLE flashcards (
                id INTEGER PRIMARY KEY,
                deck_id INTEGER NOT NULL,
                front TEXT NOT NULL,
                back TEXT NOT NULL,
                hint TEXT NULL
            );
            CREATE TABLE user_flashcard_progress (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                flashcard_id INTEGER NOT NULL,
                box INTEGER NOT NULL DEFAULT 1,
                next_review_at TEXT NOT NULL,
                consecutive_correct INTEGER NOT NULL DEFAULT 0,
                UNIQUE(user_id, flashcard_id)
            );
        ");

        $this->pdo->exec("
            INSERT INTO users VALUES (1, 'Anna Autor'), (2, 'Piotr Uczestnik');
            INSERT INTO decks VALUES
                (10, 1, 'Angielski B2 Biznes', 'Idiomy i negocjacje', 1, 2, '2026-12-01 01:00:00'),
                (11, 1, 'Podstawy PHP 8.3', 'Programowanie obiektowe i PDO', 1, 1, '2026-12-01 02:00:00'),
                (12, 1, 'Sekretne Notatki', 'Prywatny zestaw Anny', 0, 1, '2026-12-01 03:00:00');
            INSERT INTO flashcards VALUES
                (100, 10, 'Bottom line', 'Wynik końcowy', 'Biznes'),
                (101, 10, 'Touch base', 'Skontaktować się', 'E-mail'),
                (102, 11, 'PDO', 'PHP Data Objects', 'DB'),
                (103, 12, 'Sekret', 'Tajne', NULL);
        ");

        $config = new Config('dev', true, 'http://localhost', 'UTC', 8080);
        $db = new Database($config, $this->pdo);
        $this->deckService = new DeckService(
            new PgDeckRepository($db),
            new PgFlashcardRepository($db)
        );

        $_SESSION = [];
        $this->session = new Session($config);
        $this->controller = new DiscoverController(null, $this->session, $this->deckService);
    }

    public function testSearchPublicDecksExcludesPrivateAndJoinsAuthor(): void
    {
        $allPublic = $this->deckService->discoverPublicDecks(null, 1, 10);
        $this->assertSame(2, $allPublic['total']);
        $this->assertSame('Anna Autor', $allPublic['items'][0]['author_username']);

        $phpFiltered = $this->deckService->discoverPublicDecks('obiektowe', 1, 10);
        $this->assertSame(1, $phpFiltered['total']);
        $this->assertSame('Podstawy PHP 8.3', $phpFiltered['items'][0]['deck']->getTitle());

        // Wyszukiwanie frazy z prywatnego zestawu nie może go ujawnić
        $secretSearch = $this->deckService->discoverPublicDecks('Sekretne', 1, 10);
        $this->assertSame(0, $secretSearch['total']);
    }

    public function testPaginationSplitsPublicDecksCorrectly(): void
    {
        $page1 = $this->deckService->discoverPublicDecks(null, 1, 1);
        $page2 = $this->deckService->discoverPublicDecks(null, 2, 1);

        $this->assertSame(2, $page1['total']);
        $this->assertSame(2, $page1['total_pages']);
        $this->assertCount(1, $page1['items']);
        $this->assertCount(1, $page2['items']);
        $this->assertNotSame(
            $page1['items'][0]['deck']->getId(),
            $page2['items'][0]['deck']->getId()
        );
    }

    public function testPublicDecksJsonApiEndpoint(): void
    {
        $request = new Request('GET', '/api/decks/public?q=Biznes', ['q' => 'Biznes']);
        $response = $this->controller->publicDecksJson($request);

        $this->assertSame(200, $response->getStatusCode());
        $payload = json_decode($response->getContent(), true);
        $this->assertTrue($payload['success']);
        $this->assertSame(1, $payload['total']);
        $this->assertSame('Angielski B2 Biznes', $payload['decks'][0]['title']);
        $this->assertSame('Anna Autor', $payload['decks'][0]['author_username']);
    }

    public function testStartingStudyOnPublicDeckCreatesPersonalProgressWithoutAffectingAuthor(): void
    {
        $learner = new User(2, 'piotr@example.com', 'h', 'Piotr Uczestnik', Role::USER);
        $started = $this->deckService->startLearningDeck($learner, 10);

        $this->assertSame(2, $started['initialized_cards']);

        $learnerRows = (int) $this->pdo->query('SELECT COUNT(*) FROM user_flashcard_progress WHERE user_id = 2')->fetchColumn();
        $authorRows = (int) $this->pdo->query('SELECT COUNT(*) FROM user_flashcard_progress WHERE user_id = 1')->fetchColumn();

        $this->assertSame(2, $learnerRows);
        $this->assertSame(0, $authorRows);

        // Ponowne wywołanie jest idempotentne (ON CONFLICT DO NOTHING)
        $startedAgain = $this->deckService->startLearningDeck($learner, 10);
        $this->assertSame(0, $startedAgain['initialized_cards']);
    }

    public function testStartingStudyOnAnotherUsersPrivateDeckReturns404(): void
    {
        $learner = new User(2, 'piotr@example.com', 'h', 'Piotr Uczestnik', Role::USER);

        $this->expectException(NotFoundException::class);
        $this->deckService->startLearningDeck($learner, 12);
    }
}
