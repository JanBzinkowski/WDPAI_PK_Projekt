<?php

declare(strict_types=1);

namespace App\Model;

final class UserSettings implements ModelInterface
{
    private ?int $id;
    private int $userId;
    private int $dailyGoal;
    private bool $soundEnabled;
    private string $theme;
    private string $timezone;
    private ?string $updatedAt;
    private bool $notificationsEnabled;

    public function __construct(
        ?int $id,
        int $userId,
        int $dailyGoal = 10,
        bool $soundEnabled = true,
        string $theme = 'dark',
        string $timezone = 'Europe/Warsaw',
        ?string $updatedAt = null,
        bool $notificationsEnabled = true
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->dailyGoal = $dailyGoal;
        $this->soundEnabled = $soundEnabled;
        $this->theme = $theme;
        $this->timezone = $timezone;
        $this->updatedAt = $updatedAt;
        $this->notificationsEnabled = $notificationsEnabled;
    }

    public static function fromRow(array $row): self
    {
        $notifications = array_key_exists('notifications_enabled', $row)
            ? (bool) $row['notifications_enabled']
            : true;
        $sound = array_key_exists('sound_enabled', $row)
            ? (bool) $row['sound_enabled']
            : true;

        return new self(
            isset($row['id']) ? (int) $row['id'] : null,
            (int) ($row['user_id'] ?? 0),
            isset($row['daily_goal']) ? (int) $row['daily_goal'] : 10,
            $sound,
            (string) ($row['theme'] ?? 'dark'),
            (string) ($row['timezone'] ?? 'Europe/Warsaw'),
            isset($row['updated_at']) ? (string) $row['updated_at'] : null,
            $notifications
        );
    }

    public function getId(): ?int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getDailyGoal(): int { return $this->dailyGoal; }
    public function isSoundEnabled(): bool { return $this->soundEnabled; }
    public function isNotificationsEnabled(): bool { return $this->notificationsEnabled; }
    public function getTheme(): string { return $this->theme; }
    public function getTimezone(): string { return $this->timezone; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'daily_goal' => $this->dailyGoal,
            'notifications_enabled' => $this->notificationsEnabled,
            'sound_enabled' => $this->soundEnabled,
            'theme' => $this->theme,
            'timezone' => $this->timezone,
            'updated_at' => $this->updatedAt,
        ];
    }
}
