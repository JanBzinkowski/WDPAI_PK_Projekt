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

final class DeckController extends AppController
{
    private ?DeckService $deckService;
    private ?UserRepositoryInterface $userRepository;
    private ?\App\Service\UserStatsService $statsService;

    public function __construct(
        ?View $view = null,
        ?Session $session = null,
        ?DeckService $deckService = null,
        ?UserRepositoryInterface $userRepository = null,
        ?\App\Service\UserStatsService $statsService = null
    ) {
        parent::__construct($view, $session);
        $this->deckService = $deckService;
        $this->userRepository = $userRepository;
        $this->statsService = $statsService;
    }

    public function index(Request $request): Response
    {
        $actor = $this->requireAuthenticatedUser();
        $actorId = (int) $actor->getId();
        $search = $request->getQuery('q');
        $searchStr = is_string($search) ? trim($search) : null;
        $filter = (string) $request->getQuery('filter', 'all');

        $overview = $this->getDeckService()->getUserDecksOverview($actorId, $searchStr, $filter);
        $allItems = ($filter === 'all' && ($searchStr === null || $searchStr === ''))
            ? $overview
            : $this->getDeckService()->getUserDecksOverview($actorId, null, 'all');

        $mineCount = count(array_filter($allItems, static fn (array $i): bool => !empty($i['is_owner'])));
        $savedCount = count($allItems) - $mineCount;

        if ($request->expectsJson()) {
            return $this->json([
                'success' => true,
                'decks' => array_map(
                    static fn (array $item): array => array_merge(
                        $item['deck']->toArray(),
                        [
                            'author_username' => $item['author_username'],
                            'is_owner' => $item['is_owner'],
                            'total_cards' => $item['total_cards'],
                            'due_today' => $item['due_today'],
                            'mastery_percent' => $item['mastery_percent'],
                        ]
                    ),
                    $overview
                ),
            ]);
        }

        return $this->render('decks/index', [
            'pageTitle' => t('decks.my_decks_title') . ' - MemoSwipe',
            'items' => $overview,
            'counts' => [
                'all' => count($allItems),
                'mine' => $mineCount,
                'saved' => $savedCount,
            ],
            'searchQuery' => $searchStr ?? '',
            'activeFilter' => $filter,
            'activeNav' => 'decks',
            'success' => $this->session?->getFlash('success'),
            'error' => $this->session?->getFlash('error'),
        ]);
    }

    public function show(Request $request, int $id): Response
    {
        $actor = $this->requireAuthenticatedUser();
        $details = $this->getDeckService()->getDeckDetails($id, $actor);

        if ($request->expectsJson()) {
            return $this->json([
                'success' => true,
                'deck' => $details['deck']->toArray(),
                'can_manage' => $details['can_manage'],
                'stats' => $details['stats'],
                'flashcards' => array_map(
                    static fn (array $item): array => array_merge(
                        $item['flashcard']->toArray(),
                        [
                            'box' => $item['box'],
                            'is_due' => $item['is_due'],
                        ]
                    ),
                    $details['flashcards']
                ),
            ]);
        }

        $gamification = [
            'streak' => 0,
            'coins' => $actor->getCoins(),
            'gems' => $actor->getGems(),
            'level' => 1,
        ];

        if ($this->statsService !== null && $actor->getId() !== null) {
            try {
                $uStats = $this->statsService->getUserStats((int) $actor->getId());
                $gamification = [
                    'streak' => (int) ($uStats['current_streak'] ?? 0),
                    'coins' => (int) ($uStats['coins'] ?? $actor->getCoins()),
                    'gems' => (int) ($uStats['gems'] ?? $actor->getGems()),
                    'level' => (int) ($uStats['progression']['level'] ?? 1),
                ];
            } catch (\Throwable) {
            }
        }

        return $this->render('decks/show', [
            'pageTitle' => $details['deck']->getTitle() . ' - MemoSwipe',
            'deck' => $details['deck'],
            'canManage' => $details['can_manage'],
            'flashcardItems' => $details['flashcards'],
            'deckStats' => $details['stats'],
            'gamification' => $gamification,
            'activeNav' => 'decks',
            'success' => $this->session?->getFlash('success'),
            'error' => $this->session?->getFlash('error'),
        ]);
    }

    public function store(Request $request): Response
    {
        $actor = $this->requireAuthenticatedUser();
        $this->verifyCsrf($request);

        $deck = $this->getDeckService()->createDeck($actor, (array) $request->getBody());
        $message = t('decks.created_success');

        if ($request->expectsJson() || $request->isJson()) {
            return $this->json([
                'success' => true,
                'message' => $message,
                'deck' => $deck->toArray(),
            ], 201);
        }

        $this->session?->flash('success', $message);
        return $this->redirect('/decks/' . (int) $deck->getId());
    }

    public function update(Request $request, int $id): Response
    {
        $actor = $this->requireAuthenticatedUser();
        $this->verifyCsrf($request);

        $deck = $this->getDeckService()->updateDeck($actor, $id, (array) $request->getBody());
        $message = t('decks.updated_success');

        if ($request->expectsJson() || $request->isJson()) {
            return $this->json([
                'success' => true,
                'message' => $message,
                'deck' => $deck->toArray(),
            ]);
        }

        $this->session?->flash('success', $message);
        return $this->redirect('/decks/' . $id);
    }

    public function delete(Request $request, int $id): Response
    {
        $actor = $this->requireAuthenticatedUser();
        $this->verifyCsrf($request);

        $this->getDeckService()->deleteDeck($actor, $id);
        $message = t('decks.deleted_success');

        if ($request->expectsJson() || $request->isJson()) {
            return $this->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        $this->session?->flash('success', $message);
        return $this->redirect('/decks');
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
