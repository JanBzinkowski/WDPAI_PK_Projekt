<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Translator;
use App\Exception\ForbiddenException;
use App\Exception\ValidationException;
use App\Model\Enums\Role;
use App\Model\User;
use App\Model\UserSettings;
use App\Repository\UserRepositoryInterface;
use App\Service\UserService;
use PHPUnit\Framework\TestCase;

final class InMemoryUserProfileRepo implements UserRepositoryInterface
{
    /** @var array<int, User> */
    private array $users = [];

    public function seed(User $user): void
    {
        $this->users[(int) $user->getId()] = $user;
    }

    public function findByEmail(string $email): ?User
    {
        foreach ($this->users as $user) {
            if (strtolower($user->getEmail()) === strtolower($email)) {
                return $user;
            }
        }

        return null;
    }

    public function findById(int $id): ?User
    {
        return $this->users[$id] ?? null;
    }

    public function create(User $user): User
    {
        $id = count($this->users) + 1;
        $created = new User($id, $user->getEmail(), $user->getPasswordHash(), $user->getUsername(), $user->getRole());
        $this->users[$id] = $created;
        return $created;
    }

    public function createUserSettings(UserSettings $settings): UserSettings
    {
        return $settings;
    }

    public function updateProfile(int $userId, string $username, string $email): User
    {
        $existing = $this->users[$userId];
        $updated = new User(
            $existing->getId(),
            $email,
            $existing->getPasswordHash(),
            $username,
            $existing->getRole(),
            $existing->getCoins(),
            $existing->getGems()
        );
        $this->users[$userId] = $updated;
        return $updated;
    }

    public function updatePassword(int $userId, string $passwordHash): void
    {
        $existing = $this->users[$userId];
        $this->users[$userId] = new User(
            $existing->getId(),
            $existing->getEmail(),
            $passwordHash,
            $existing->getUsername(),
            $existing->getRole(),
            $existing->getCoins(),
            $existing->getGems(),
            $existing->getCreatedAt(),
            $existing->getUpdatedAt(),
            $existing->getAvatarPath()
        );
    }

    public function updateAvatarPath(int $userId, ?string $avatarPath): User
    {
        $existing = $this->users[$userId];
        $updated = new User(
            $existing->getId(),
            $existing->getEmail(),
            $existing->getPasswordHash(),
            $existing->getUsername(),
            $existing->getRole(),
            $existing->getCoins(),
            $existing->getGems(),
            $existing->getCreatedAt(),
            $existing->getUpdatedAt(),
            $avatarPath
        );
        $this->users[$userId] = $updated;
        return $updated;
    }
}

final class UserServiceTest extends TestCase
{
    private InMemoryUserProfileRepo $repo;
    private UserService $service;

    protected function setUp(): void
    {
        $this->repo = new InMemoryUserProfileRepo();
        $this->repo->seed(new User(
            1,
            'kacper@example.com',
            password_hash('OldPass123!', PASSWORD_BCRYPT),
            'Kacper Uczeń',
            Role::USER
        ));
        $this->repo->seed(new User(
            2,
            'taken@example.com',
            password_hash('OtherPass123!', PASSWORD_BCRYPT),
            'Inny User',
            Role::USER
        ));

        $this->service = new UserService($this->repo, new Translator('pl'));
    }

    public function testUpdateProfileUpdatesUsernameAndEmail(): void
    {
        $updated = $this->service->updateProfile(1, 1, [
            'username' => 'Kacper Mistrz',
            'email' => 'nowy@example.com',
        ]);

        $this->assertSame('Kacper Mistrz', $updated->getUsername());
        $this->assertSame('nowy@example.com', $updated->getEmail());
    }

    public function testUpdateProfileAllowsKeepingSameEmail(): void
    {
        $updated = $this->service->updateProfile(1, 1, [
            'username' => 'Kacper Zmiana',
            'email' => 'kacper@example.com',
        ]);

        $this->assertSame('Kacper Zmiana', $updated->getUsername());
        $this->assertSame('kacper@example.com', $updated->getEmail());
    }

    public function testUpdateProfileRejectsDuplicateEmailFromAnotherUser(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->updateProfile(1, 1, [
            'username' => 'Kacper',
            'email' => 'taken@example.com',
        ]);
    }

    public function testUpdateProfileBlocksEditingAnotherUserWith403(): void
    {
        $this->expectException(ForbiddenException::class);

        $this->service->updateProfile(1, 2, [
            'username' => 'Hacked',
            'email' => 'hacked@example.com',
        ]);
    }

    public function testChangePasswordRequiresValidCurrentPassword(): void
    {
        $this->service->changePassword(1, 1, [
            'current_password' => 'OldPass123!',
            'new_password' => 'NewSecurePass99!',
            'new_password_confirmation' => 'NewSecurePass99!',
        ]);

        $reloaded = $this->repo->findById(1);
        $this->assertNotNull($reloaded);
        $this->assertTrue(password_verify('NewSecurePass99!', $reloaded->getPasswordHash()));
    }

    public function testChangePasswordFailsOnWrongCurrentPassword(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->changePassword(1, 1, [
            'current_password' => 'WrongPass!',
            'new_password' => 'NewSecurePass99!',
            'new_password_confirmation' => 'NewSecurePass99!',
        ]);
    }

    public function testChangePasswordBlocksAnotherUserAccount(): void
    {
        $this->expectException(ForbiddenException::class);

        $this->service->changePassword(1, 2, [
            'current_password' => 'OtherPass123!',
            'new_password' => 'NewSecurePass99!',
            'new_password_confirmation' => 'NewSecurePass99!',
        ]);
    }
}
