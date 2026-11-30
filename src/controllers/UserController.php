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
use App\Exception\ValidationException;
use App\Service\UserService;

final class UserController extends AppController
{
    private ?UserService $userService;

    public function __construct(
        ?View $view = null,
        ?Session $session = null,
        ?UserService $userService = null
    ) {
        parent::__construct($view, $session);
        $this->userService = $userService;
    }

    public function showEditProfile(Request $request): Response
    {
        $actorId = $this->requireAuthenticatedUserId();
        $user = $this->getUserService()->getUserById($actorId);

        $success = $this->session?->getFlash('success');
        $error = $this->session?->getFlash('error');

        return $this->render('profile/edit', [
            'pageTitle' => t('profile.security_title') . ' - MemoSwipe',
            'user' => $user,
            'success' => $success,
            'error' => $error,
            'errors' => [],
        ]);
    }

    public function updateProfile(Request $request): Response
    {
        $actorId = $this->requireAuthenticatedUserId();
        $this->verifyCsrf($request);

        $body = (array) $request->getBody();
        $targetUserId = isset($body['user_id']) && $body['user_id'] !== ''
            ? (int) $body['user_id']
            : $actorId;

        $actionType = (string) ($body['form_type'] ?? 'profile');

        try {
            if ($actionType === 'password') {
                $this->getUserService()->changePassword($actorId, $targetUserId, $body);
                $updatedUser = $this->getUserService()->getUserById($actorId);
                $message = t('profile.password_changed');
            } else {
                $updatedUser = $this->getUserService()->updateProfile($actorId, $targetUserId, $body);
                $message = t('profile.profile_updated');
            }

            $this->refreshSessionUser($updatedUser);

            if ($request->expectsJson() || $request->isJson()) {
                return $this->json([
                    'success' => true,
                    'message' => $message,
                    'user' => $updatedUser->toArray(),
                ]);
            }

            $this->session?->flash('success', $message);
            return $this->redirect('/profile/edit');
        } catch (ValidationException $e) {
            if ($request->expectsJson() || $request->isJson()) {
                throw $e;
            }

            $user = $this->getUserService()->getUserById($actorId);
            return $this->render('profile/edit', [
                'pageTitle' => t('profile.security_title') . ' - MemoSwipe',
                'user' => $user,
                'error' => $e->getMessage(),
                'errors' => $e->getErrors(),
                'oldUsername' => (string) ($body['username'] ?? $user->getUsername()),
                'oldEmail' => (string) ($body['email'] ?? $user->getEmail()),
            ], 'layout', 400);
        }
    }

    public function changePassword(Request $request): Response
    {
        $actorId = $this->requireAuthenticatedUserId();
        $this->verifyCsrf($request);

        $body = (array) $request->getBody();
        $targetUserId = isset($body['user_id']) && $body['user_id'] !== ''
            ? (int) $body['user_id']
            : $actorId;

        $this->getUserService()->changePassword($actorId, $targetUserId, $body);
        $updatedUser = $this->getUserService()->getUserById($actorId);
        $this->refreshSessionUser($updatedUser);

        $message = t('profile.password_changed');

        if ($request->expectsJson() || $request->isJson()) {
            return $this->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        $this->session?->flash('success', $message);
        return $this->redirect('/profile/edit');
    }

    public function uploadAvatar(Request $request): Response
    {
        $actorId = $this->requireAuthenticatedUserId();
        $this->verifyCsrf($request);

        $body = (array) $request->getBody();
        $targetUserId = isset($body['user_id']) && $body['user_id'] !== ''
            ? (int) $body['user_id']
            : $actorId;

        $file = $request->getFiles('avatar');
        if (!is_array($file)) {
            throw new ValidationException(
                ['avatar' => t('profile.avatar_required')],
                t('profile.avatar_required')
            );
        }

        $updatedUser = $this->getUserService()->updateAvatar($actorId, $targetUserId, $file);
        $this->refreshSessionUser($updatedUser);
        $message = t('profile.avatar_updated');

        if ($request->expectsJson() || $request->isJson()) {
            return $this->json([
                'success' => true,
                'message' => $message,
                'avatar_path' => $updatedUser->getAvatarPath(),
                'user' => $updatedUser->toArray(),
            ]);
        }

        $this->session?->flash('success', $message);
        return $this->redirect('/profile/edit');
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

    private function verifyCsrf(Request $request): void
    {
        $token = (string) ($request->getBody('csrf_token') ?? $request->getHeader('x-csrf-token') ?? '');
        if (!CsrfToken::validate($this->session, $token)) {
            throw new ForbiddenException(t('profile.invalid_csrf'));
        }
    }

    private function refreshSessionUser(\App\Model\User $user): void
    {
        if ($this->session !== null) {
            $this->session->set('user', $user);
        } elseif (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['user'] = $user;
        }
    }

    private function getUserService(): UserService
    {
        if ($this->userService === null) {
            $this->userService = new UserService(
                new \App\Repository\PgUserRepository(new \App\Core\Database(\App\Core\Config::fromEnv())),
                new \App\Core\Translator('pl')
            );
        }

        return $this->userService;
    }
}
