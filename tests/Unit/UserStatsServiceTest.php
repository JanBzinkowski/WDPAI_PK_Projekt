<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProfileController;
use App\Core\Config;
use App\Core\Http\Request;
use App\Core\Session;
use App\Exception\NotFoundException;
use App\Repository\UserStatsRepositoryInterface;
use App\Service\LevelService;
use App\Service\UserStatsService;
use PHPUnit\Framework\TestCase;

final class InMemoryUserStatsRepository implements UserStatsRepositoryInterface
{
    public ?array $statsRow = null;
    /** @var array{active_streak: int, best_streak: int, today_reviews: int} */
    public array $activitySummary = [
        'active_streak' => 7,
        'best_streak' => 24,
        'today_reviews' => 10,
    ];

    public function getStatsForUser(int $userId): ?array
    {
        return $this->statsRow;
    }

    public function getActivitySummaryForUser(int $userId, ?string $todayDate = null): array
    {
        return $this->activitySummary;
    }
}

final class UserStatsServiceTest extends TestCase
{
    public function testLevelProgressionAndStatsAggregation(): void
    {
        $repo = new InMemoryUserStatsRepository();
        $repo->statsRow = [
            'user_id' => 1,
            'username' => 'Kacper Uczeń',
            'email' => 'kacper@example.com',
            'role' => 'USER',
            'avatar_path' => null,
            'coins' => 2450,
            'gems' => 125,
            'total_decks' => 6,
            'total_cards_learned' => 50,
            'box_1_count' => 10,
            'box_2_count' => 10,
            'box_3_count' => 10,
            'box_4_count' => 10,
            'box_5_count' => 10,
            'current_streak' => 24,
            'total_reviews_done' => 200,
        ];

        $service = new UserStatsService($repo, new LevelService());
        $result = $service->getUserStats(1, '2026-11-30');

        $this->assertSame(200, $result['total_reviews_done']);
        $this->assertSame(7, $result['current_streak']);
        $this->assertSame(24, $result['best_streak']);
        $this->assertSame(6, $result['total_decks']);
        $this->assertSame(150, $result['today_xp']);
        $this->assertGreaterThanOrEqual(10, $result['progression']['level']);
        $this->assertSame('Mistrz Skupienia', $result['progression']['rank_title']);
    }

    public function testThrowsNotFoundWhenUserMissingInView(): void
    {
        $repo = new InMemoryUserStatsRepository();
        $service = new UserStatsService($repo, new LevelService());

        $this->expectException(NotFoundException::class);
        $service->getUserStats(999);
    }

    public function testMeStatsEndpointReturnsJsonPayload(): void
    {
        $_SESSION = [];
        $session = new Session(new Config('dev', true, 'http://localhost', 'UTC', 8080));
        $session->set('user_id', 1);

        $repo = new InMemoryUserStatsRepository();
        $repo->statsRow = [
            'user_id' => 1,
            'username' => 'Jan',
            'email' => 'jan@example.com',
            'role' => 'USER',
            'coins' => 100,
            'gems' => 10,
            'total_decks' => 3,
            'total_cards_learned' => 12,
            'box_1_count' => 4,
            'box_2_count' => 3,
            'box_3_count' => 2,
            'box_4_count' => 2,
            'box_5_count' => 1,
            'current_streak' => 5,
            'total_reviews_done' => 40,
        ];

        $statsService = new UserStatsService($repo, new LevelService());
        $controller = new ProfileController(null, $session, $statsService);

        $request = new Request('GET', '/api/me/stats', [], [], ['accept' => 'application/json']);
        $response = $controller->meStats($request);

        $this->assertSame(200, $response->getStatusCode());
        $payload = json_decode($response->getContent(), true);
        $this->assertTrue($payload['success']);
        $this->assertSame(40, $payload['stats']['total_reviews_done']);
        $this->assertSame(3, $payload['stats']['total_decks']);
        $this->assertArrayHasKey('progression', $payload['stats']);
    }

    public function testProfilePageRendersFigmaSectionsAndSettings(): void
    {
        $_SESSION = [];
        $session = new Session(new Config('dev', true, 'http://localhost', 'UTC', 8080));
        $session->set('user_id', 1);

        $statsRepo = new InMemoryUserStatsRepository();
        $statsRepo->statsRow = [
            'user_id' => 1,
            'username' => 'Kacper Uczeń',
            'email' => 'kacper_learn@example.com',
            'role' => 'USER',
            'coins' => 2450,
            'gems' => 125,
            'total_decks' => 6,
            'total_cards_learned' => 50,
            'box_1_count' => 10,
            'box_2_count' => 10,
            'box_3_count' => 10,
            'box_4_count' => 10,
            'box_5_count' => 10,
            'current_streak' => 24,
            'total_reviews_done' => 1420,
        ];

        $settingsRepo = new InMemoryUserSettingsRepository();
        $statsService = new UserStatsService($statsRepo, new LevelService());
        $settingsService = new \App\Service\UserSettingsService($settingsRepo);

        $controller = new ProfileController(null, $session, $statsService, $settingsService);
        $response = $controller->index(new Request('GET', '/profile'));

        $this->assertSame(200, $response->getStatusCode());
        $html = $response->getContent();
        $this->assertStringContainsString('Kacper Uczeń', $html);
        $this->assertStringContainsString('Powtórzonych fiszek', $html);
        $this->assertStringContainsString('Zmień cel', $html);
        $this->assertStringContainsString('Powiadomienia o powtórkach', $html);
        $this->assertStringContainsString('Bezpieczeństwo i konto', $html);
        $this->assertStringNotContainsString('figma.com/api/mcp/asset', $html);
    }
}
