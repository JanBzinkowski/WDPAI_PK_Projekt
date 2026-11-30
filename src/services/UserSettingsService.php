<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Translator;
use App\Core\Validator;
use App\Exception\ValidationException;
use App\Model\UserSettings;
use App\Repository\UserSettingsRepositoryInterface;
use DateTimeZone;

final class UserSettingsService implements ServiceInterface
{
    public const ALLOWED_THEMES = ['light', 'dark', 'system'];

    private UserSettingsRepositoryInterface $settingsRepository;
    private ?Translator $translator;

    public function __construct(
        UserSettingsRepositoryInterface $settingsRepository,
        ?Translator $translator = null
    ) {
        $this->settingsRepository = $settingsRepository;
        $this->translator = $translator;
    }

    public function getSettingsForUser(int $userId): UserSettings
    {
        $existing = $this->settingsRepository->findByUserId($userId);
        if ($existing !== null) {
            return $existing;
        }

        $defaults = new UserSettings(
            null,
            $userId,
            25,
            true,
            'system',
            'Europe/Warsaw',
            null,
            true
        );

        return $this->settingsRepository->save($defaults);
    }

    /**
     * Partial update (PATCH) preferencji użytkownika.
     *
     * @param array<string, mixed> $patch
     * @throws ValidationException
     */
    public function updateSettings(int $userId, array $patch): UserSettings
    {
        $current = $this->getSettingsForUser($userId);
        $errors = [];

        $dailyGoal = $current->getDailyGoal();
        if (array_key_exists('daily_goal', $patch)) {
            $validator = Validator::make(
                ['daily_goal' => $patch['daily_goal']],
                ['daily_goal' => 'required|between:1,500'],
                $this->translator
            );
            if ($validator->fails()) {
                $errors = array_merge($errors, $validator->getErrors());
            } else {
                $dailyGoal = (int) $patch['daily_goal'];
            }
        }

        $theme = $current->getTheme();
        if (array_key_exists('theme', $patch)) {
            $candidateTheme = strtolower(trim((string) $patch['theme']));
            if (!in_array($candidateTheme, self::ALLOWED_THEMES, true)) {
                $errors['theme'] = $this->tr('settings.invalid_theme', 'Wybrany motyw musi być jednym z: light, dark, system.');
            } else {
                $theme = $candidateTheme;
            }
        }

        $timezone = $current->getTimezone();
        if (array_key_exists('timezone', $patch)) {
            $candidateTz = trim((string) $patch['timezone']);
            if ($candidateTz === '' || !in_array($candidateTz, DateTimeZone::listIdentifiers(), true)) {
                $errors['timezone'] = $this->tr('settings.invalid_timezone', 'Wybrana strefa czasowa jest nieprawidłowa.');
            } else {
                $timezone = $candidateTz;
            }
        }

        $notificationsEnabled = $current->isNotificationsEnabled();
        if (array_key_exists('notifications_enabled', $patch)) {
            $parsed = $this->parseBoolean($patch['notifications_enabled']);
            if ($parsed === null) {
                $errors['notifications_enabled'] = $this->tr('settings.invalid_boolean', 'Nieprawidłowa wartość przełącznika powiadomień.');
            } else {
                $notificationsEnabled = $parsed;
            }
        }

        $soundEnabled = $current->isSoundEnabled();
        if (array_key_exists('sound_enabled', $patch)) {
            $parsed = $this->parseBoolean($patch['sound_enabled']);
            if ($parsed === null) {
                $errors['sound_enabled'] = $this->tr('settings.invalid_boolean', 'Nieprawidłowa wartość przełącznika dźwięku.');
            } else {
                $soundEnabled = $parsed;
            }
        }

        if (!empty($errors)) {
            throw new ValidationException($errors, $this->tr('settings.validation_failed', 'Błędne dane ustawień użytkownika.'));
        }

        $updated = new UserSettings(
            $current->getId(),
            $userId,
            $dailyGoal,
            $soundEnabled,
            $theme,
            $timezone,
            null,
            $notificationsEnabled
        );

        return $this->settingsRepository->save($updated);
    }

    private function parseBoolean(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if ($value === 1 || $value === '1' || $value === 'true' || $value === 'on') {
            return true;
        }
        if ($value === 0 || $value === '0' || $value === 'false' || $value === 'off') {
            return false;
        }

        return null;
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
