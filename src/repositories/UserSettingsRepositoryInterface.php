<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\UserSettings;

interface UserSettingsRepositoryInterface extends RepositoryInterface
{
    public function findByUserId(int $userId): ?UserSettings;

    public function save(UserSettings $settings): UserSettings;
}
