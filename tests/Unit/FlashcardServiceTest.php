<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\FlashcardController;
use App\Core\Config;
use App\Core\CsrfToken;
use App\Core\Http\Request;
use App\Core\Session;
use App\Core\Translator;
use App\Exception\ForbiddenException;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Model\Deck;
use App\Model\Enums\Role;
use App\Model\User;
use App\Service\FlashcardService;
use PHPUnit\Framework\TestCase;

final class FlashcardServiceTest extends TestCase
{
    private InMemoryDeckRepository $deckRepo;
    private InMemoryFlashcardRepository $cardRepo;
    private FlashcardService $service;
    private User $owner;
    private User $stranger;

    protected function setUp(): void
    {
        $this->deckRepo = new InMemoryDeckRepository();
        $this->cardRepo = new InMemoryFlashcardRepository();
        $this->service = new FlashcardService($this->deckRepo, $this->cardRepo, new Translator('pl'));

        $this->owner = new User(10, 'owner@example.com', 'h', 'Owner', Role::USER);
        $this->stranger = new User(20, 'stranger@example.com', 'h', 'Stranger', Role::USER);

        $this->deckRepo->decks[1] = new Deck(1, 10, 'Podstawy PHP', 'Składnia i OOP', true, 0);
    }

    public function testOwnerCanAddEditAndDeleteFlashcard(): void
    {
        $card = $this->service->addFlashcard($this->owner, 1, [
            'front' => 'Czym jest operator ?? w PHP?',
            'back' => 'Operator Null Coalescing zwracający pierwszy nie-nullowy operand.',
            'hint' => 'Składnia & Operatory',
        ]);

        $this->assertSame(1, $card->getId());
        $this->assertSame(1, $card->getDeckId());
        $this->assertSame('Składnia & Operatory', $card->getHint());

        $updated = $this->service->updateFlashcard($this->owner, 1, 1, [
            'front' => 'Czym różni się match od switch?',
            'back' => 'match używa ścisłego porównania === i zwraca wartość.',
            'hint' => 'PHP 8+',
        ]);

        $this->assertSame('Czym różni się match od switch?', $updated->getFront());
        $this->assertSame('PHP 8+', $updated->getHint());

        $this->service->deleteFlashcard($this->owner, 1, 1);
        $this->assertNull($this->cardRepo->findById(1));
    }

    public function testValidatesFrontAndBackLengthLimits(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->addFlashcard($this->owner, 1, [
            'front' => str_repeat('X', FlashcardService::MAX_FRONT_LENGTH + 10),
            'back' => 'Odpowiedź',
        ]);
    }

    public function testStrangerCannotModifyFlashcardsInSomeoneElsesDeck(): void
    {
        $this->expectException(ForbiddenException::class);

        $this->service->addFlashcard($this->stranger, 1, [
            'front' => 'Nieautoryzowane pytanie',
            'back' => 'Odpowiedź',
        ]);
    }

    public function testCrossDeckCardIdThrowsNotFound(): void
    {
        $this->deckRepo->decks[2] = new Deck(2, 10, 'Drugi zestaw', null, false, 0);
        $card = $this->service->addFlashcard($this->owner, 2, [
            'front' => 'Pytanie z talii 2',
            'back' => 'Odp',
        ]);

        $this->expectException(NotFoundException::class);
        $this->service->deleteFlashcard($this->owner, 1, (int) $card->getId());
    }

    public function testJsonApiEndpointCreatesFlashcardWithoutReload(): void
    {
        $_SESSION = [];
        $session = new Session(new Config('dev', true, 'http://localhost', 'UTC', 8080));
        $session->set('user_id', 10);
        $session->set('user', $this->owner);
        $csrf = CsrfToken::generate($session);

        $controller = new FlashcardController(null, $session, $this->service);
        $request = new Request(
            'POST',
            '/api/decks/1/flashcards',
            [],
            [
                'front' => 'Do czego służy $_SERVER[\'REQUEST_METHOD\']?',
                'back' => 'Zwraca metodę żądania HTTP (GET, POST, PUT, DELETE).',
                'hint' => 'Superglobals',
            ],
            [
                'accept' => 'application/json',
                'content-type' => 'application/json',
                'x-csrf-token' => $csrf,
            ]
        );

        $response = $controller->store($request, 1);

        $this->assertSame(201, $response->getStatusCode());
        $payload = json_decode($response->getContent(), true);
        $this->assertTrue($payload['success']);
        $this->assertSame('Superglobals', $payload['flashcard']['hint']);
    }
}
