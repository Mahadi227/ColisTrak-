<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Http\ErrorRenderer;
use App\Security\CsrfTokenManager;

final class CsrfMiddleware implements MiddlewareInterface
{
    /** @var list<string> */
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function handle(MiddlewareContext $context, callable $next): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        if (in_array($method, self::SAFE_METHODS, true)) {
            $next();

            return;
        }

        $token = $_POST['_csrf']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? null;

        if ($token === null && $context->isApi()) {
            $input = json_decode(file_get_contents('php://input') ?: '', true);
            if (is_array($input) && isset($input['_csrf'])) {
                $token = $input['_csrf'];
            }
        }

        if (!CsrfTokenManager::validate(is_string($token) ? $token : null)) {
            ErrorRenderer::render(419, 'Invalid or missing CSRF token.');
        }

        $next();
    }
}
