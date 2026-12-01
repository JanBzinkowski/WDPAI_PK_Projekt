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
use App\Service\DeckService;

final class DiscoverController extends AppController
{
    private ?DeckService $deckService;
    private ?UserRepositoryInterface $userRepository;

    public function __construct(
        ?View $view = null,
        ?Session $session = null,
        ?DeckService $deckService = null,
        ?UserRepositoryInterface $userRepository = null
    ) {
        parent::__construct($view, $session);
        $this->deckService = $deckService;
        $this->userRepository = $userRepository;
    }

    public function index(Request $request): Response
    {
        $queryRaw = $request->getQuery('q', '');
        $query = is_string($queryRaw) ? trim($queryRaw) : '';
        $page = max(1, (int) $request->getQuery('page', 1));
        $sort = (string) $request->getQuery('sort', 'newest');

        $result = $this->getDeckService()->discoverPublicDecks($query !== '' ? $query : null, $page, 10, $sort);

        return $this->render('decks/discover', [
            'pageTitle' => t('discover.title') . ' - MemoSwipe',
            'result' => $result,
            'searchQuery' => $query,
            'sort' => $sort,
            'activeNav' => 'study',
        ]);
    }

    public function publicDecksJson(Request $request): Response
    {
        $queryRaw = $request->getQuery('q', '');
        $query = is_string($queryRaw) ? trim($queryRaw) : '';
        $page = max(1, (int) $request->getQuery('page', 1));
        $sort = (string) $request->getQuery('sort', 'newest');

        $result = $this->getDeckService()->discoverPublicDecks($query !== '' ? $query : null, $page, 10, $sort);

        return $this->json([
            'success' => true,
            'query' => $query,
            'page' => $result['page'],
            'per_page' => $result['per_page'],
            'total' => $result['total'],
            'total_pages' => $result['total_pages'],
            'decks' => array_map(
                static fn (array $entry): array => array_merge(
                    $entry['deck']->toArray(),
                    [
                        'author_username' => $entry['author_username'],
                        'flashcard_count' => $entry['flashcard_count'],
                    ]
                ),
                $result['items']
            ),
        ]);
    }

    public function startStudy(Request $request, int $id): Response
    {
        $actor = $this->requireAuthenticatedUser();

        $token = (string) ($request->getBody('csrf_token') ?? $request->getHeader('x-csrf-token') ?? '');
        if (!CsrfToken::validate($this->session, $token)) {
            throw new ForbiddenException(t('profile.invalid_csrf'));
        }

        $started = $this->getDeckService()->startLearningDeck($actor, $id);
        $message = t('discover.study_started');

        if ($request->expectsJson() || $request->isJson() || str_starts_with($request->getPath(), '/api/')) {
            return $this->json([
                'success' => true,
                'message' => $message,
                'deck_id' => $started['deck']->getId(),
                'initialized_cards' => $started['initialized_cards'],
            ]);
        }

        $this->session?->flash('success', $message);
        return $this->redirect('/decks/' . $id);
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

    private function getDeckService(): DeckService
    {
        if ($this->deckService === null) {
            $db = new \App\Core\Database(\App\Core\Config::fromEnv());
            $this->deckService = new DeckService(
                new \App\Repository\PgDeckRepository($db),
                new \App\Repository\PgFlashcardRepository($db),
                new \App\Core\Translator('pl')
            );
        }

        return $this->deckService;
    }
}
