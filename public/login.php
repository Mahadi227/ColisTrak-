<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap/autoload.php';

use App\Security\SecurityKernel;

require_once __DIR__ . '/includes/theme.php';

SecurityKernel::guest(['rate_limit' => 'login', 'csrf' => true]);

$auth = new Auth();

if (isset($_SESSION['user_id'])) {
    Auth::redirectByRole();
}

$locale = $_GET['lang'] ?? $_SESSION['locale'] ?? 'fr';
if (!in_array($locale, ['fr', 'en'], true)) {
    $locale = 'fr';
}
$_SESSION['locale'] = $locale;

$translations = [
    'fr' => [
        'title' => 'Connexion — ColisTrak',
        'heading' => 'Connexion staff',
        'subtitle' => 'Accédez à votre espace logistique sécurisé.',
        'hero_title' => 'Pilotez vos colis, de l\'agence à la livraison.',
        'hero_text' => 'Plateforme interne de gestion logistique multi-pays pour le suivi, le transport et la facturation.',
        'feature_1' => 'Tracking temps réel et historique complet',
        'feature_2' => 'Missions chauffeur et preuves de livraison',
        'feature_3' => 'Paiements, tarifs dynamiques et rapports',
        'email' => 'Adresse e-mail',
        'password' => 'Mot de passe',
        'forgot' => 'Mot de passe oublié ?',
        'submit' => 'Se connecter',
        'submitting' => 'Connexion…',
        'track_link' => 'Suivre un colis (public)',
        'staff_only' => 'Espace réservé au personnel. Les clients utilisent le suivi public.',
        'invalid_credentials' => 'E-mail ou mot de passe incorrect.',
        'rate_limited' => 'Trop de tentatives. Réessayez dans 15 minutes.',
        'csrf_invalid' => 'Session expirée. Veuillez réessayer.',
        'secure_note' => 'Connexion sécurisée · RBAC · Journal d\'activité',
    ],
    'en' => [
        'title' => 'Login — ColisTrak',
        'heading' => 'Staff login',
        'subtitle' => 'Access your secure logistics workspace.',
        'hero_title' => 'Manage parcels from agency to delivery.',
        'hero_text' => 'Internal multi-country logistics platform for tracking, transport, and billing.',
        'feature_1' => 'Real-time tracking and full history',
        'feature_2' => 'Driver missions and delivery proofs',
        'feature_3' => 'Payments, dynamic pricing, and reports',
        'email' => 'Email address',
        'password' => 'Password',
        'forgot' => 'Forgot password?',
        'submit' => 'Sign in',
        'submitting' => 'Signing in…',
        'track_link' => 'Track a parcel (public)',
        'staff_only' => 'Staff area only. Customers use public tracking.',
        'invalid_credentials' => 'Invalid email or password.',
        'rate_limited' => 'Too many attempts. Try again in 15 minutes.',
        'csrf_invalid' => 'Session expired. Please try again.',
        'secure_note' => 'Secure login · RBAC · Activity logging',
    ],
];

$t = $translations[$locale];
$error = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = trim($_POST['email'] ?? '');

    if (!Auth::validateCsrf($_POST['_csrf'] ?? null)) {
        $error = $t['csrf_invalid'];
    } else {
        $result = $auth->login($emailValue, $_POST['password'] ?? '');

        if ($result['success']) {
            Auth::redirectByRole();
        }

        $messageKey = $result['message_key'] ?? 'invalid_credentials';
        $error = $t[$messageKey] ?? $t['invalid_credentials'];
    }
}

$csrf = Auth::csrfToken();
$baseUrl = Auth::baseUrl();
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= htmlspecialchars($t['title']) ?></title>
    <?php colistrak_theme_inline_script(); ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <?php colistrak_theme_assets('assets'); ?>
</head>
<body>
    <div class="auth-page">
        <aside class="auth-brand" aria-label="ColisTrak">
            <div class="auth-brand-top">
                <a class="auth-logo" href="<?= htmlspecialchars($baseUrl) ?>/login.php">
                    <span class="auth-logo-icon"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i></span>
                    <span>ColisTrak</span>
                </a>
            </div>

            <div class="auth-hero">
                <h1><?= htmlspecialchars($t['hero_title']) ?></h1>
                <p><?= htmlspecialchars($t['hero_text']) ?></p>

                <div class="auth-features">
                    <div class="auth-feature">
                        <i class="fa-solid fa-route" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($t['feature_1']) ?></span>
                    </div>
                    <div class="auth-feature">
                        <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($t['feature_2']) ?></span>
                    </div>
                    <div class="auth-feature">
                        <i class="fa-solid fa-chart-line" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($t['feature_3']) ?></span>
                    </div>
                </div>
            </div>
        </aside>

        <main class="auth-panel">
            <div class="auth-card">
                <div class="auth-toolbar">
                    <div class="toolbar-cluster">
                        <div class="lang-switch" role="group" aria-label="Language">
                            <a href="?lang=fr" class="<?= $locale === 'fr' ? 'active' : '' ?>">FR</a>
                            <a href="?lang=en" class="<?= $locale === 'en' ? 'active' : '' ?>">EN</a>
                        </div>
                        <?php colistrak_theme_switcher($locale); ?>
                    </div>
                </div>

                <div class="auth-card-header">
                    <h2><?= htmlspecialchars($t['heading']) ?></h2>
                    <p><?= htmlspecialchars($t['subtitle']) ?></p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="login-form" novalidate>
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">

                    <div class="form-group">
                        <label class="form-label" for="email"><?= htmlspecialchars($t['email']) ?></label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            value="<?= htmlspecialchars($emailValue) ?>"
                            placeholder="you@colistrak.ci"
                            autocomplete="username"
                            required
                            autofocus
                        >
                    </div>

                    <div class="form-group">
                        <div class="form-label-row">
                            <label class="form-label" for="password"><?= htmlspecialchars($t['password']) ?></label>
                            <a class="form-link" href="#" onclick="return false;" title="<?= htmlspecialchars($t['forgot']) ?>">
                                <?= htmlspecialchars($t['forgot']) ?>
                            </a>
                        </div>
                        <div class="form-control-wrap">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control has-icon"
                                placeholder="••••••••"
                                autocomplete="current-password"
                                required
                            >
                            <button type="button" class="toggle-password" id="toggle-password" aria-label="Show password">
                                <i class="fa-regular fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" id="submit-btn">
                        <span><?= htmlspecialchars($t['submit']) ?></span>
                        <i class="fa-solid fa-arrow-right-to-bracket" aria-hidden="true"></i>
                    </button>
                </form>

                <div class="auth-footer">
                    <p><?= htmlspecialchars($t['staff_only']) ?></p>
                    <p style="margin-top:0.75rem;">
                        <a href="<?= htmlspecialchars($baseUrl) ?>/track.php"><?= htmlspecialchars($t['track_link']) ?></a>
                    </p>
                </div>

                <p class="auth-meta"><?= htmlspecialchars($t['secure_note']) ?></p>
            </div>
        </main>
    </div>

    <script>
        (function () {
            const form = document.getElementById('login-form');
            const submitBtn = document.getElementById('submit-btn');
            const passwordInput = document.getElementById('password');
            const toggleBtn = document.getElementById('toggle-password');
            const submittingLabel = <?= json_encode($t['submitting'], JSON_UNESCAPED_UNICODE) ?>;

            toggleBtn.addEventListener('click', function () {
                const isPassword = passwordInput.type === 'password';
                passwordInput.type = isPassword ? 'text' : 'password';
                toggleBtn.innerHTML = isPassword
                    ? '<i class="fa-regular fa-eye-slash" aria-hidden="true"></i>'
                    : '<i class="fa-regular fa-eye" aria-hidden="true"></i>';
            });

            form.addEventListener('submit', function () {
                submitBtn.disabled = true;
                submitBtn.querySelector('span').textContent = submittingLabel;
            });
        })();
    </script>
</body>
</html>
