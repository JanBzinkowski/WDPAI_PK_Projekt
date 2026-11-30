<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\UserSettings;

final class PgUserSettingsRepository extends BaseRepository implements UserSettingsRepositoryInterface
{
    public function findByUserId(int $userId): ?UserSettings
    {
        $row = $this->fetchOne('SELECT * FROM user_settings WHERE user_id = :user_id', [
            'user_id' => $userId,
        ]);

        return $row !== null ? UserSettings::fromRow($row) : null;
    }

    public function save(UserSettings $settings): UserSettings
    {
        $this->execute('
            INSERT INTO user_settings (
                user_id, daily_goal, notifications_enabled, sound_enabled, theme, timezone, created_at, updated_at
            ) VALUES (
                :user_id, :daily_goal, :notifications_enabled, :sound_enabled, :theme, :timezone, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
            )
            ON CONFLICT (user_id) DO UPDATE SET
                daily_goal = EXCLUDED.daily_goal,
                notifications_enabled = EXCLUDED.notifications_enabled,
                sound_enabled = EXCLUDED.sound_enabled,
                theme = EXCLUDED.theme,
                timezone = EXCLUDED.timezone,
                updated_at = CURRENT_TIMESTAMP
        ', [
            'user_id' => $settings->getUserId(),
            'daily_goal' => $settings->getDailyGoal(),
            'notifications_enabled' => $settings->isNotificationsEnabled() ? 1 : 0,
            'sound_enabled' => $settings->isSoundEnabled() ? 1 : 0,
            'theme' => $settings->getTheme(),
            'timezone' => $settings->getTimezone(),
        ]);

        return $this->findByUserId($settings->getUserId()) ?? $settings;
    }
}
