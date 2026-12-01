<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\CsrfToken;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Session;
use App\Core\View;
use App\Exception\ForbiddenException;
use App\Exception\UnauthorizedException;
use App\Model\Enums\Role;
use App\Model\User;
use App\Repository\UserRepositoryInterface;
use App\Service\FlashcardService;

final class FlashcardController extends AppController
{
    private ?FlashcardService $flashcardService;
    private ?UserRepositoryInterface $userRepository;

    public function __construct(
        ?View $view = null,
        ?Session $session = null,
        ?FlashcardService $flashcardService = null,
        ?UserRepositoryInterface $userRepository = null
    ) {
        parent::__construct($view, $session);
        $this->flashcardService = $flashcardService;
        $this->userRepository = $userRepository;
    }

    public function store(Request $request, int $id): Response
    {
        $actor = $this->requireAuthenticatedUser();
        $this->verifyCsrf($request);

        $card = $this->getFlashcardService()->addFlashcard($actor, $id, (array) $request->getBody());
        $message = t('flashcards.created_success');

        if ($request->expectsJson() || $request->isJson() || str_starts_with($request->getPath(), '/api/')) {
            return $this->json([
                'success' => true,
                'message' => $message,
                'flashcard' => $card->toArray(),
            ], 201);
        }

        $this->session?->flash('success', $message);
        return $this->redirect('/decks/' . $id);
    }

    public function update(Request $request, int $deckId, int $cardId): Response
    {
        $actor = $this->requireAuthenticatedUser();
        $this->verifyCsrf($request);

        $card = $this->getFlashcardService()->updateFlashcard($actor, $deckId, $cardId, (array) $request->getBody());
        $message = t('flashcards.updated_success');

        if ($request->expectsJson() || $request->isJson() || str_starts_with($request->getPath(), '/api/')) {
            return $this->json([
                'success' => true,
                'message' => $message,
                'flashcard' => $card->toArray(),
            ]);
        }

        $this->session?->flash('success', $message);
        return $this->redirect('/decks/' . $deckId);
    }

    public function delete(Request $request, int $deckId, int $cardId): Response
    {
        $actor = $this->requireAuthenticatedUser();
        $this->verifyCsrf($request);

        $this->getFlashcardService()->deleteFlashcard($actor, $deckId, $cardId);
        $message = t('flashcards.deleted_success');

        if ($request->expectsJson() || $request->isJson() || str_starts_with($request->getPath(), '/api/')) {
            return $this->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        $this->session?->flash('success', $message);
        return $this->redirect('/decks/' . $deckId);
    }

    private function requireAuthenticatedUser(): User
    {
        $sessionUser = $this->currentUser();
        if ($sessionUser instanceof User && $sessionUser->getId() !== null) {
            return $sessionUser;
        }

        $userId = $this->session !== null
            ? $this->session->get('user_id')
            : ($_SESSION['user_id'] ?? null);

        if ($userId === null || (int) $userId <= 0) {
            throw new UnauthorizedException(t('auth.unauthorized'));
        }

        $roleStr = $this->session !== null
            ? (string) ($this->session->get('role') ?? 'USER')
            : (string) ($_SESSION['role'] ?? 'USER');

        if ($this->userRepository !== null) {
            $found = $this->userRepository->findById((int) $userId);
            if ($found !== null) {
                return $found;
            }
        }

        return new User(
            (int) $userId,
            'user@local',
            '',
            'User',
            Role::tryFrom($roleStr) ?? Role::USER
        );
    }

    private function verifyCsrf(Request $request): void
    {
        $token = (string) ($request->getBody('csrf_token') ?? $request->getHeader('x-csrf-token') ?? '');
        if (!CsrfToken::validate($this->session, $token)) {
            throw new ForbiddenException(t('profile.invalid_csrf'));
        }
    }

    private function getFlashcardService(): FlashcardService
    {
        if ($this->flashcardService === null) {
            $db = new \App\Core\Database(\App\Core\Config::fromEnv());
            $this->flashcardService = new FlashcardService(
                new \App\Repository\PgDeckRepository($db),
                new \App\Repository\PgFlashcardRepository($db),
                new \App\Core\Translator('pl')
            );
        }

        return $this->flashcardService;
    }
}
