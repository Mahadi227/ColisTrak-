<?php

declare(strict_types=1);

use App\Security\CsrfTokenManager;

function colistrak_csrf_meta(): void
{
    echo '<meta name="csrf-token" content="'
        . htmlspecialchars(CsrfTokenManager::token(), ENT_QUOTES, 'UTF-8')
        . '">' . "\n";
}

function colistrak_csrf_field(): string
{
    return CsrfTokenManager::field();
}

function colistrak_csrf_script(string $assetsPrefix): void
{
    $src = rtrim($assetsPrefix, '/') . '/js/csrf.js';
    echo '<script src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"></script>' . "\n";
}
