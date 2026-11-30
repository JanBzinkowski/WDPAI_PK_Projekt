<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Session;
use App\Core\View;
use App\Exception\UnauthorizedException;
use App\Service\UserSettingsService;
use App\Service\UserStatsService;

final class ProfileController extends AppController
{
    private ?UserStatsService $statsService;
    private ?UserSettingsService $settingsService;

    public function __construct(
        ?View $view = null,
        ?Session $session = null,
        ?UserStatsService $statsService = null,
        ?UserSettingsService $settingsService = null
    ) {
        parent::__construct($view, $session);
        $this->statsService = $statsService;
        $this->settingsService = $settingsService;
    }

    public function index(Request $request): Response
    {
        $userId = $this->requireAuthenticatedUserId();
        $stats = $this->getStatsService()->getUserStats($userId);
        $settings = $this->getSettingsService()->getSettingsForUser($userId);

        $commonTimezones = [
            'Europe/Warsaw',
            'UTC',
            'Europe/London',
            'Europe/Berlin',
            'America/New_York',
            'America/Chicago',
            'America/Los_Angeles',
            'Asia/Tokyo',
        ];
        if (!in_array($settings->getTimezone(), $commonTimezones, true)) {
            array_unshift($commonTimezones, $settings->getTimezone());
        }

        return $this->render('profile/index', [
            'pageTitle' => t('profile.title') . ' - MemoSwipe',
            'stats' => $stats,
            'settings' => $settings,
            'timezones' => $commonTimezones,
            'activeNav' => 'profile',
        ]);
    }

    public function meStats(Request $request): Response
    {
        $userId = $this->requireAuthenticatedUserId();
        $stats = $this->getStatsService()->getUserStats($userId);

        return $this->json([
            'success' => true,
            'stats' => $stats,
        ]);
    }

    private function requireAuthenticatedUserId(): int
    {
        $userId = $this->session !== null
            ? $this->session->get('user_id')
            : ($_SESSION['user_id'] ?? null);

        if ($userId === null || (int) $userId <= 0) {
            throw new UnauthorizedException(t('auth.unauthorized'));
        }

        return (int) $userId;
    }

    private function getStatsService(): UserStatsService
    {
        if ($this->statsService === null) {
            $db = new \App\Core\Database(\App\Core\Config::fromEnv());
            $this->statsService = new UserStatsService(
                new \App\Repository\PgUserStatsRepository($db),
                new \App\Service\LevelService()
            );
        }

        return $this->statsService;
    }

    protected function getSettingsService(): UserSettingsService
    {
        if ($this->settingsService === null) {
            $db = new \App\Core\Database(\App\Core\Config::fromEnv());
            $this->settingsService = new UserSettingsService(
                new \App\Repository\PgUserSettingsRepository($db),
                new \App\Core\Translator('pl')
            );
        }

        return $this->settingsService;
    }
}
