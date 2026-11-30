<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Config;
use App\Core\CsrfToken;
use App\Core\Http\Request;
use App\Core\Session;
use App\Core\Translator;
use App\Controller\SettingsController;
use App\Exception\ValidationException;
use App\Model\UserSettings;
use App\Repository\UserSettingsRepositoryInterface;
use App\Service\UserSettingsService;
use PHPUnit\Framework\TestCase;

final class InMemoryUserSettingsRepository implements UserSettingsRepositoryInterface
{
    /** @var array<int, UserSettings> */
    private array $items = [];

    public function findByUserId(int $userId): ?UserSettings
    {
        return $this->items[$userId] ?? null;
    }

    public function save(UserSettings $settings): UserSettings
    {
        $saved = new UserSettings(
            $settings->getId() ?? 1,
            $settings->getUserId(),
            $settings->getDailyGoal(),
            $settings->isSoundEnabled(),
            $settings->getTheme(),
            $settings->getTimezone(),
            '2026-11-30 20:00:00',
            $settings->isNotificationsEnabled()
        );
        $this->items[$settings->getUserId()] = $saved;
        return $saved;
    }
}

final class UserSettingsServiceTest extends TestCase
{
    private InMemoryUserSettingsRepository $repo;
    private UserSettingsService $service;

    protected function setUp(): void
    {
        $this->repo = new InMemoryUserSettingsRepository();
        $this->service = new UserSettingsService($this->repo, new Translator('pl'));
    }

    public function testDefaultSettingsAreInitializedWithWarsawTimezone(): void
    {
        $settings = $this->service->getSettingsForUser(7);

        $this->assertSame(7, $settings->getUserId());
        $this->assertSame('Europe/Warsaw', $settings->getTimezone());
        $this->assertTrue($settings->isNotificationsEnabled());
    }

    public function testPartialPatchUpdatesDailyGoalThemeNotificationsAndTimezone(): void
    {
        $updated = $this->service->updateSettings(7, [
            'daily_goal' => 40,
            'theme' => 'light',
            'notifications_enabled' => false,
            'timezone' => 'UTC',
        ]);

        $this->assertSame(40, $updated->getDailyGoal());
        $this->assertSame('light', $updated->getTheme());
        $this->assertFalse($updated->isNotificationsEnabled());
        $this->assertSame('UTC', $updated->getTimezone());
    }

    public function testDailyGoalOutOfRangeThrowsValidationException(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->updateSettings(7, [
            'daily_goal' => 501,
        ]);
    }

    public function testInvalidThemeThrowsValidationException(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->updateSettings(7, [
            'theme' => 'neon-pink',
        ]);
    }

    public function testInvalidTimezoneThrowsValidationException(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->updateSettings(7, [
            'timezone' => 'Mars/Olympus_Mons',
        ]);
    }

    public function testPatchEndpointReturnsUpdatedSettingsJson(): void
    {
        $_SESSION = [];
        $session = new Session(new Config('dev', true, 'http://localhost', 'UTC', 8080));
        $session->set('user_id', 7);
        $csrf = CsrfToken::generate($session);

        $controller = new SettingsController(null, $session, $this->service);
        $request = new Request(
            'PATCH',
            '/api/settings',
            [],
            ['daily_goal' => 30, 'theme' => 'system'],
            ['accept' => 'application/json', 'content-type' => 'application/json', 'x-csrf-token' => $csrf]
        );

        $response = $controller->update($request);
        $this->assertSame(200, $response->getStatusCode());

        $decoded = json_decode($response->getContent(), true);
        $this->assertTrue($decoded['success']);
        $this->assertSame(30, $decoded['settings']['daily_goal']);
        $this->assertSame('system', $decoded['settings']['theme']);
    }
}
