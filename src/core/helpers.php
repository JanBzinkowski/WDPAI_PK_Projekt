<?php

declare(strict_types=1);

use App\Core\Translator;

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('t')) {
    function t(string $key, array $replace = [], ?string $locale = null): string
    {
        static $translators = [];

        $resolvedLocale = $locale
            ?? ($_SESSION['locale'] ?? null)
            ?? 'pl';

        if (!is_string($resolvedLocale) || !in_array($resolvedLocale, ['pl', 'en'], true)) {
            $resolvedLocale = 'pl';
        }

        if (!isset($translators[$resolvedLocale])) {
            $translators[$resolvedLocale] = new Translator($resolvedLocale);
        }

        return $translators[$resolvedLocale]->translate($key, $replace);
    }
}
