<?php

declare(strict_types=1);

namespace App\Http;

final class ErrorRenderer
{
    public static function render(int $status, string $message, ?string $loginUrl = null): never
    {
        http_response_code($status);

        if (self::wantsJson()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'error'   => self::errorCode($status),
                'message' => $message,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $view = dirname(__DIR__) . '/Views/errors/' . $status . '.php';
        if (is_readable($view)) {
            $errorMessage = $message;
            $homeUrl = $loginUrl ?? (class_exists('Auth', false) ? \Auth::url('login.php') : '/');
            require $view;
            exit;
        }

        echo htmlspecialchars($message);
        exit;
    }

    public static function wantsJson(): bool
    {
        if (class_exists(\App\Security\SecurityGate::class, false)) {
            return \App\Security\SecurityGate::wantsJsonResponse();
        }

        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        $xhr = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));

        return str_contains($accept, 'application/json') || $xhr === 'xmlhttprequest';
    }

    private static function errorCode(int $status): string
    {
        return match ($status) {
            401     => 'unauthorized',
            403     => 'forbidden',
            404     => 'not_found',
            419     => 'session_expired',
            429     => 'rate_limited',
            default => 'server_error',
        };
    }
}
