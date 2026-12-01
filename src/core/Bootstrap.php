<?php

declare(strict_types=1);

namespace App\Core;

use App\Controller\DefaultController;
use App\Controller\ProjectController;
use App\Core\Http\Request;
use App\Core\Http\Response;

final class Bootstrap
{
    private Container $container;
    private Router $router;

    public function __construct(Container $container, Router $router)
    {
        $this->container = $container;
        $this->router = $router;
    }

    public static function boot(): self
    {
        $container = new Container();

        // Rejestracja konfiguracji i podstawowych usług
        $config = Config::fromEnv();
        $container->instance(Config::class, $config);
        $container->instance(Container::class, $container);

        $session = new Session($config);
        $container->instance(Session::class, $session);
        $session->start();

        $database = new Database($config);
        $container->instance(Database::class, $database);

        $translator = new Translator('pl');
        $container->instance(Translator::class, $translator);

        $userRepository = new \App\Repository\PgUserRepository($database);
        $container->instance(\App\Repository\UserRepositoryInterface::class, $userRepository);
        $container->instance(\App\Repository\PgUserRepository::class, $userRepository);

        $authService = new \App\Service\AuthService($userRepository, $translator);
        $container->instance(\App\Service\AuthService::class, $authService);

        $imageUploadService = new \App\Service\ImageUploadService(null, '/uploads/avatars', \App\Service\ImageUploadService::MAX_FILE_SIZE, $translator);
        $container->instance(\App\Service\ImageUploadService::class, $imageUploadService);

        $userService = new \App\Service\UserService($userRepository, $translator, $imageUploadService);
        $container->instance(\App\Service\UserService::class, $userService);

        $settingsRepository = new \App\Repository\PgUserSettingsRepository($database);
        $container->instance(\App\Repository\UserSettingsRepositoryInterface::class, $settingsRepository);
        $container->instance(\App\Repository\PgUserSettingsRepository::class, $settingsRepository);

        $settingsService = new \App\Service\UserSettingsService($settingsRepository, $translator);
        $container->instance(\App\Service\UserSettingsService::class, $settingsService);

        $statsRepository = new \App\Repository\PgUserStatsRepository($database);
        $container->instance(\App\Repository\UserStatsRepositoryInterface::class, $statsRepository);
        $container->instance(\App\Repository\PgUserStatsRepository::class, $statsRepository);

        $levelService = new \App\Service\LevelService();
        $container->instance(\App\Service\LevelService::class, $levelService);

        $statsService = new \App\Service\UserStatsService($statsRepository, $levelService);
        $container->instance(\App\Service\UserStatsService::class, $statsService);

        $deckRepository = new \App\Repository\PgDeckRepository($database);
        $container->instance(\App\Repository\DeckRepositoryInterface::class, $deckRepository);
        $container->instance(\App\Repository\PgDeckRepository::class, $deckRepository);

        $flashcardRepository = new \App\Repository\PgFlashcardRepository($database);
        $container->instance(\App\Repository\FlashcardRepositoryInterface::class, $flashcardRepository);
        $container->instance(\App\Repository\PgFlashcardRepository::class, $flashcardRepository);

        $deckService = new \App\Service\DeckService($deckRepository, $flashcardRepository, $translator);
        $container->instance(\App\Service\DeckService::class, $deckService);

        $flashcardService = new \App\Service\FlashcardService($deckRepository, $flashcardRepository, $translator);
        $container->instance(\App\Service\FlashcardService::class, $flashcardService);

        $view = new View();
        $container->instance(View::class, $view);

        $container->instance(
            \App\Core\Middleware\AuthMiddleware::class,
            new \App\Core\Middleware\AuthMiddleware($session)
        );
        $container->instance(
            \App\Controller\UserController::class,
            new \App\Controller\UserController($view, $session, $userService)
        );
        $container->instance(
            \App\Controller\SettingsController::class,
            new \App\Controller\SettingsController($view, $session, $settingsService)
        );
        $container->instance(
            \App\Controller\ProfileController::class,
            new \App\Controller\ProfileController($view, $session, $statsService, $settingsService)
        );
        $container->instance(
            \App\Controller\DeckController::class,
            new \App\Controller\DeckController($view, $session, $deckService, $userRepository, $statsService)
        );
        $container->instance(
            \App\Controller\FlashcardController::class,
            new \App\Controller\FlashcardController($view, $session, $flashcardService, $userRepository)
        );
        $container->instance(
            \App\Controller\DiscoverController::class,
            new \App\Controller\DiscoverController($view, $session, $deckService, $userRepository)
        );

        $errorHandler = new ErrorHandler($config);
        $errorHandler->register();
        $container->instance(ErrorHandler::class, $errorHandler);

        $router = new Router($container);
        $container->instance(Router::class, $router);

        $app = new self($container, $router);
        $app->registerRoutes();

        return $app;
    }

    public function registerRoutes(): void
    {
        $this->router->get('/', DefaultController::class, 'index');
        $this->router->get('/projects', ProjectController::class, 'index');
        $this->router->get('/projects/{id}', ProjectController::class, 'show');

        // Autentykacja
        $this->router->get('/login', \App\Controller\AuthController::class, 'showLogin');
        $this->router->post('/login', \App\Controller\AuthController::class, 'login');
        $this->router->post('/logout', \App\Controller\AuthController::class, 'logout');
        $this->router->get('/logout', \App\Controller\AuthController::class, 'logout');
        $this->router->get('/register', \App\Controller\AuthController::class, 'showRegister');
        $this->router->post('/register', \App\Controller\AuthController::class, 'register');

        // Profil i bezpieczeństwo konta
        $this->router->get(
            '/profile/edit',
            \App\Controller\UserController::class,
            'showEditProfile',
            [\App\Core\Middleware\AuthMiddleware::class]
        );
        $this->router->post(
            '/profile/edit',
            \App\Controller\UserController::class,
            'updateProfile',
            [\App\Core\Middleware\AuthMiddleware::class]
        );
        $this->router->post(
            '/profile/password',
            \App\Controller\UserController::class,
            'changePassword',
            [\App\Core\Middleware\AuthMiddleware::class]
        );
        $this->router->post(
            '/profile/avatar',
            \App\Controller\UserController::class,
            'uploadAvatar',
            [\App\Core\Middleware\AuthMiddleware::class]
        );
        $this->router->post(
            '/api/profile/avatar',
            \App\Controller\UserController::class,
            'uploadAvatar',
            [\App\Core\Middleware\AuthMiddleware::class]
        );

        // Ustawienia preferencji użytkownika (Fetch JSON)
        $this->router->get(
            '/api/settings',
            \App\Controller\SettingsController::class,
            'show',
            [\App\Core\Middleware\AuthMiddleware::class]
        );
        $this->router->patch(
            '/api/settings',
            \App\Controller\SettingsController::class,
            'update',
            [\App\Core\Middleware\AuthMiddleware::class]
        );

        // Statystyki i widok profilu zalogowanego użytkownika
        $this->router->get(
            '/profile',
            \App\Controller\ProfileController::class,
            'index',
            [\App\Core\Middleware\AuthMiddleware::class]
        );
        $this->router->get(
            '/api/me/stats',
            \App\Controller\ProfileController::class,
            'meStats',
            [\App\Core\Middleware\AuthMiddleware::class]
        );

        // Zestawy fiszek (CRUD - KAN-49)
        $this->router->get(
            '/decks',
            \App\Controller\DeckController::class,
            'index',
            [\App\Core\Middleware\AuthMiddleware::class]
        );
        $this->router->post(
            '/decks',
            \App\Controller\DeckController::class,
            'store',
            [\App\Core\Middleware\AuthMiddleware::class]
        );
        $this->router->get(
            '/decks/{id:\d+}',
            \App\Controller\DeckController::class,
            'show',
            [\App\Core\Middleware\AuthMiddleware::class]
        );
        $this->router->post(
            '/decks/{id:\d+}/edit',
            \App\Controller\DeckController::class,
            'update',
            [\App\Core\Middleware\AuthMiddleware::class]
        );
        $this->router->post(
            '/decks/{id:\d+}/delete',
            \App\Controller\DeckController::class,
            'delete',
            [\App\Core\Middleware\AuthMiddleware::class]
        );

        // Zarządzanie fiszkami w zestawie (KAN-50 - API JSON i formularze)
        $this->router->post(
            '/api/decks/{id:\d+}/flashcards',
            \App\Controller\FlashcardController::class,
            'store',
            [\App\Core\Middleware\AuthMiddleware::class]
        );
        $this->router->patch(
            '/api/decks/{deckId:\d+}/flashcards/{cardId:\d+}',
            \App\Controller\FlashcardController::class,
            'update',
            [\App\Core\Middleware\AuthMiddleware::class]
        );
        $this->router->delete(
            '/api/decks/{deckId:\d+}/flashcards/{cardId:\d+}',
            \App\Controller\FlashcardController::class,
            'delete',
            [\App\Core\Middleware\AuthMiddleware::class]
        );
        $this->router->post(
            '/decks/{id:\d+}/flashcards',
            \App\Controller\FlashcardController::class,
            'store',
            [\App\Core\Middleware\AuthMiddleware::class]
        );
        $this->router->post(
            '/decks/{deckId:\d+}/flashcards/{cardId:\d+}/edit',
            \App\Controller\FlashcardController::class,
            'update',
            [\App\Core\Middleware\AuthMiddleware::class]
        );
        $this->router->post(
            '/decks/{deckId:\d+}/flashcards/{cardId:\d+}/delete',
            \App\Controller\FlashcardController::class,
            'delete',
            [\App\Core\Middleware\AuthMiddleware::class]
        );

        // Odkrywanie publicznych zestawów (KAN-51)
        $this->router->get('/discover', \App\Controller\DiscoverController::class, 'index');
        $this->router->get('/api/decks/public', \App\Controller\DiscoverController::class, 'publicDecksJson');
        $this->router->post(
            '/decks/{id:\d+}/study/start',
            \App\Controller\DiscoverController::class,
            'startStudy',
            [\App\Core\Middleware\AuthMiddleware::class]
        );
        $this->router->post(
            '/api/decks/{id:\d+}/study/start',
            \App\Controller\DiscoverController::class,
            'startStudy',
            [\App\Core\Middleware\AuthMiddleware::class]
        );
    }

    public function handle(Request $request): Response
    {
        try {
            return $this->router->dispatch($request);
        } catch (\Throwable $e) {
            /** @var ErrorHandler $errorHandler */
            $errorHandler = $this->container->get(ErrorHandler::class);
            return $errorHandler->handle($e, $request);
        }
    }

    public function getContainer(): Container
    {
        return $this->container;
    }

    public function getRouter(): Router
    {
        return $this->router;
    }
}
