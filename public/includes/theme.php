<?php

declare(strict_types=1);

/**
 * ColisTrak theme helpers — include on any public page.
 */

function colistrak_theme_inline_script(): void
{
    ?>
    <script>
    (function () {
        var key = 'colistrak-theme';
        var mode = 'system';
        try { mode = localStorage.getItem(key) || 'system'; } catch (e) {}
        var resolved = mode === 'system'
            ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
            : mode;
        document.documentElement.setAttribute('data-theme', resolved);
        document.documentElement.setAttribute('data-theme-mode', mode);
    })();
    </script>
    <?php
}

function colistrak_theme_switcher(string $locale = 'fr'): void
{
    $labels = [
        'fr' => ['light' => 'Clair', 'dark' => 'Sombre', 'system' => 'Auto', 'aria' => 'Thème d\'affichage'],
        'en' => ['light' => 'Light', 'dark' => 'Dark', 'system' => 'Auto', 'aria' => 'Display theme'],
    ];
    $l = $labels[$locale] ?? $labels['fr'];
    ?>
    <div class="theme-switcher" data-theme-switcher role="group" aria-label="<?= htmlspecialchars($l['aria']) ?>">
        <button type="button" class="theme-switcher-btn" data-theme-set="light" title="<?= htmlspecialchars($l['light']) ?>">
            <i class="fa-solid fa-sun" aria-hidden="true"></i>
            <span class="theme-switcher-label"><?= htmlspecialchars($l['light']) ?></span>
        </button>
        <button type="button" class="theme-switcher-btn" data-theme-set="dark" title="<?= htmlspecialchars($l['dark']) ?>">
            <i class="fa-solid fa-moon" aria-hidden="true"></i>
            <span class="theme-switcher-label"><?= htmlspecialchars($l['dark']) ?></span>
        </button>
        <button type="button" class="theme-switcher-btn" data-theme-set="system" title="<?= htmlspecialchars($l['system']) ?>">
            <i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i>
            <span class="theme-switcher-label"><?= htmlspecialchars($l['system']) ?></span>
        </button>
    </div>
    <?php
}

function colistrak_theme_assets(string $basePath = 'assets'): void
{
    $basePath = rtrim($basePath, '/');
    echo '<link rel="stylesheet" href="' . htmlspecialchars($basePath) . '/css/app.css">' . "\n";
    echo '<script src="' . htmlspecialchars($basePath) . '/js/theme.js" defer></script>' . "\n";
}
