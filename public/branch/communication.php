<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = branch_page_init();
$locale = $ctx['locale'];

branch_render_head(branch_t('communication', $locale), $ctx);
branch_render_shell_start('communication', $ctx);
?>
<main class="branch-page">
    <header class="branch-page-head">
        <h1><?= htmlspecialchars(branch_t('communication', $locale)) ?></h1>
        <p><?= htmlspecialchars(branch_t('open_comm', $locale)) ?></p>
    </header>

    <section class="branch-card branch-comm-hub">
        <div class="branch-comm-icon"><i class="fa-solid fa-tower-broadcast"></i></div>
        <h2>ColisTrak UCC</h2>
        <p><?= htmlspecialchars($locale === 'fr'
            ? 'Messagerie, appels, support et analytics pour votre succursale.'
            : 'Messaging, calls, support and analytics for your branch.') ?></p>
        <div class="branch-comm-links">
            <a href="<?= htmlspecialchars($ctx['commUrl']) ?>" class="branch-btn branch-btn--primary">
                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                <?= htmlspecialchars(branch_t('open_comm', $locale)) ?>
            </a>
            <a href="<?= htmlspecialchars(Auth::url('communication/chat.php')) ?>" class="branch-btn">
                <i class="fa-solid fa-comments"></i> <?= htmlspecialchars($locale === 'fr' ? 'Messagerie' : 'Chat') ?>
            </a>
            <a href="<?= htmlspecialchars(Auth::url('communication/dispatch_inbox.php')) ?>" class="branch-btn">
                <i class="fa-solid fa-inbox"></i> <?= htmlspecialchars($locale === 'fr' ? 'Inbox chauffeurs' : 'Driver inbox') ?>
            </a>
            <a href="<?= htmlspecialchars(Auth::url('communication/support.php')) ?>" class="branch-btn">
                <i class="fa-solid fa-headset"></i> Support
            </a>
        </div>
    </section>
</main>
<?php
branch_render_shell_end($ctx);
