<?php

declare(strict_types=1);

$message = $errorMessage ?? '403 Forbidden — You do not have permission to access this resource.';
$homeUrl = $homeUrl ?? (class_exists('Auth', false) ? Auth::url('login.php') : '/');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>403 — ColisTrak</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #0f172a; color: #e2e8f0; margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1rem; }
        .box { max-width: 420px; text-align: center; }
        h1 { font-size: 4rem; margin: 0; color: #f87171; }
        p { color: #94a3b8; line-height: 1.5; }
        a { color: #93c5fd; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="box">
    <h1>403</h1>
    <p><?= htmlspecialchars($message) ?></p>
    <p><a href="<?= htmlspecialchars($homeUrl) ?>">← Retour à la connexion</a></p>
</div>
</body>
</html>
