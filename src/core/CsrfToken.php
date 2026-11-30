<?php

declare(strict_types=1);

namespace App\Core;

final class CsrfToken
{
    public static function generate(?Session $session = null): string
    {
        if ($session !== null) {
            $token = $session->get('_csrf_token');
            if (!is_string($token) || $token === '') {
                $token = bin2hex(random_bytes(32));
                $session->set('_csrf_token', $token);
            }
            return $token;
        }

        $token = $_SESSION['_csrf_token'] ?? null;
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $_SESSION['_csrf_token'] = $token;
        }

        return $token;
    }

    public static function field(?Session $session = null): string
    {
        $token = htmlspecialchars(self::generate($session), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }

    public static function validate(?Session $session, ?string $token): bool
    {
        $expected = $session !== null
            ? $session->get('_csrf_token')
            : ($_SESSION['_csrf_token'] ?? null);

        if (!is_string($expected) || $expected === '' || !is_string($token) || $token === '') {
            return false;
        }

        return hash_equals($expected, $token);
    }
}
