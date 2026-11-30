<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Translator;
use App\Core\Validator;
use App\Exception\ForbiddenException;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Model\User;
use App\Repository\UserRepositoryInterface;

final class UserService implements ServiceInterface
{
    private UserRepositoryInterface $userRepository;
    private ?Translator $translator;
    private ImageUploadService $imageUploadService;

    public function __construct(
        UserRepositoryInterface $userRepository,
        ?Translator $translator = null,
        ?ImageUploadService $imageUploadService = null
    ) {
        $this->userRepository = $userRepository;
        $this->translator = $translator;
        $this->imageUploadService = $imageUploadService ?? new ImageUploadService(null, '/uploads/avatars', ImageUploadService::MAX_FILE_SIZE, $translator);
    }

    public function getUserById(int $userId): User
    {
        $user = $this->userRepository->findById($userId);
        if ($user === null) {
            throw new NotFoundException($this->tr('profile.user_not_found', 'Użytkownik nie został znaleziony.'));
        }

        return $user;
    }

    /**
     * @param array<string, mixed> $data
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws ValidationException
     */
    public function updateProfile(int $actorId, int $targetUserId, array $data): User
    {
        if ($actorId !== $targetUserId) {
            throw new ForbiddenException($this->tr('profile.forbidden_edit', 'Możesz edytować wyłącznie własny profil.'));
        }

        $user = $this->getUserById($targetUserId);

        $normalized = [
            'username' => isset($data['username']) ? trim((string) $data['username']) : '',
            'email' => isset($data['email']) ? trim((string) $data['email']) : '',
        ];

        $validator = Validator::make($normalized, [
            'username' => 'required|min:3|max:50',
            'email' => 'required|email|max:255',
        ], $this->translator);

        $validated = $validator->validate();
        $newUsername = (string) $validated['username'];
        $newEmail = (string) $validated['email'];

        $existingByEmail = $this->userRepository->findByEmail($newEmail);
        if ($existingByEmail !== null && $existingByEmail->getId() !== $user->getId()) {
            $msg = $this->tr('auth.email_exists', 'Użytkownik o podanym adresie e-mail już istnieje.');
            throw new ValidationException(['email' => $msg], $msg);
        }

        $hasPasswordInput = (!empty($data['new_password']) || !empty($data['current_password']) || !empty($data['new_password_confirmation']));
        if ($hasPasswordInput) {
            $this->changePassword($actorId, $targetUserId, $data);
        }

        return $this->userRepository->updateProfile($targetUserId, $newUsername, $newEmail);
    }

    /**
     * @param array<string, mixed> $data
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws ValidationException
     */
    public function changePassword(int $actorId, int $targetUserId, array $data): void
    {
        if ($actorId !== $targetUserId) {
            throw new ForbiddenException($this->tr('profile.forbidden_edit', 'Możesz zmienić hasło wyłącznie dla własnego konta.'));
        }

        $user = $this->getUserById($targetUserId);

        $validator = Validator::make($data, [
            'current_password' => 'required',
            'new_password' => 'required|min:8|max:64',
            'new_password_confirmation' => 'required|same:new_password',
        ], $this->translator);

        $validated = $validator->validate();
        $currentPassword = (string) $validated['current_password'];
        $newPassword = (string) $validated['new_password'];

        if (!password_verify($currentPassword, $user->getPasswordHash())) {
            $msg = $this->tr('profile.invalid_current_password', 'Obecne hasło jest nieprawidłowe.');
            throw new ValidationException(['current_password' => $msg], $msg);
        }

        $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
        $this->userRepository->updatePassword($targetUserId, $newHash);
    }

    /**
     * @param array<string, mixed> $file
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws ValidationException
     */
    public function updateAvatar(int $actorId, int $targetUserId, array $file): User
    {
        if ($actorId !== $targetUserId) {
            throw new ForbiddenException($this->tr('profile.forbidden_edit', 'Możesz zmienić zdjęcie wyłącznie własnego profilu.'));
        }

        $user = $this->getUserById($targetUserId);
        $oldAvatarPath = $user->getAvatarPath();

        $newAvatarPath = $this->imageUploadService->uploadAvatar($file);
        $updatedUser = $this->userRepository->updateAvatarPath($targetUserId, $newAvatarPath);

        if ($oldAvatarPath !== null && $oldAvatarPath !== '' && $oldAvatarPath !== $newAvatarPath) {
            $this->imageUploadService->deleteOldAvatar($oldAvatarPath);
        }

        return $updatedUser;
    }

    private function tr(string $key, string $fallback): string
    {
        if ($this->translator === null) {
            return $fallback;
        }

        $translated = $this->translator->translate($key);
        return $translated === $key ? $fallback : $translated;
    }
}
