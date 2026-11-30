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
use App\Service\UserSettingsService;

final class SettingsController extends AppController
{
    private ?UserSettingsService $settingsService;

    public function __construct(
        ?View $view = null,
        ?Session $session = null,
        ?UserSettingsService $settingsService = null
    ) {
        parent::__construct($view, $session);
        $this->settingsService = $settingsService;
    }

    public function show(Request $request): Response
    {
        $userId = $this->requireAuthenticatedUserId();
        $settings = $this->getSettingsService()->getSettingsForUser($userId);

        return $this->json([
            'success' => true,
            'settings' => $settings->toArray(),
        ]);
    }

    public function update(Request $request): Response
    {
        $userId = $this->requireAuthenticatedUserId();

        $token = (string) ($request->getBody('csrf_token') ?? $request->getHeader('x-csrf-token') ?? '');
        if (!CsrfToken::validate($this->session, $token)) {
            throw new ForbiddenException(t('profile.invalid_csrf'));
        }

        $payload = (array) $request->getBody();
        unset($payload['csrf_token']);

        $updated = $this->getSettingsService()->updateSettings($userId, $payload);

        return $this->json([
            'success' => true,
            'message' => t('settings.saved_success'),
            'settings' => $updated->toArray(),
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

    private function getSettingsService(): UserSettingsService
    {
        if ($this->settingsService === null) {
            $this->settingsService = new UserSettingsService(
                new \App\Repository\PgUserSettingsRepository(new \App\Core\Database(\App\Core\Config::fromEnv())),
                new \App\Core\Translator('pl')
            );
        }

        return $this->settingsService;
    }
}
