<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

use App\Services\AgentPortalService;

$ctx = agent_page_init();
$locale = $ctx['locale'];
$kpis = AgentPortalService::dashboardKpis($ctx['db'], $ctx['agencyId']);

agent_render_head(agent_t('dashboard', $locale), $ctx);
agent_render_shell_start('dashboard', $ctx);
?>
<div class="agent-page">
    <header class="agent-page-head">
        <h1><?= htmlspecialchars(agent_t('dashboard', $locale)) ?></h1>
        <p><?= htmlspecialchars($ctx['roleLabel']) ?> · <?= htmlspecialchars(agent_t('today', $locale)) ?> <?= htmlspecialchars(date('d/m/Y')) ?></p>
    </header>

    <div class="agent-kpi-row">
        <?php
        $cards = [
            ['key' => 'created_today', 'icon' => 'fa-plus', 'val' => $kpis['created_today']],
            ['key' => 'pending', 'icon' => 'fa-clock', 'val' => $kpis['pending']],
            ['key' => 'ready_dispatch', 'icon' => 'fa-dolly', 'val' => $kpis['ready_dispatch']],
            ['key' => 'delivered_today', 'icon' => 'fa-check', 'val' => $kpis['delivered_today']],
        ];
        foreach ($cards as $c): ?>
        <article class="agent-kpi">
            <i class="fa-solid <?= htmlspecialchars($c['icon']) ?>"></i>
            <strong><?= (int) $c['val'] ?></strong>
            <span><?= htmlspecialchars(agent_t($c['key'], $locale)) ?></span>
        </article>
        <?php endforeach; ?>
    </div>

    <section class="agent-actions-grid">
        <h2><?= htmlspecialchars(agent_t('quick_actions', $locale)) ?></h2>
        <div class="agent-action-btns">
            <a href="create_parcel.php" class="agent-action-btn is-primary" data-hotkey="N">
                <i class="fa-solid fa-box"></i>
                <span><?= htmlspecialchars(agent_t('create_parcel', $locale)) ?></span>
                <kbd>N</kbd>
            </a>
            <a href="barcode.php" class="agent-action-btn" data-hotkey="B">
                <i class="fa-solid fa-barcode"></i>
                <span><?= htmlspecialchars(agent_t('barcode', $locale)) ?></span>
                <kbd>B</kbd>
            </a>
            <a href="search_customer.php" class="agent-action-btn" data-hotkey="/">
                <i class="fa-solid fa-magnifying-glass"></i>
                <span><?= htmlspecialchars(agent_t('search_customer', $locale)) ?></span>
                <kbd>/</kbd>
            </a>
            <a href="parcel_status.php" class="agent-action-btn">
                <i class="fa-solid fa-tags"></i>
                <span><?= htmlspecialchars(agent_t('parcel_status', $locale)) ?></span>
            </a>
            <a href="register_customer.php" class="agent-action-btn">
                <i class="fa-solid fa-user-plus"></i>
                <span><?= htmlspecialchars(agent_t('register_customer', $locale)) ?></span>
            </a>
            <a href="delivery_requests.php" class="agent-action-btn">
                <i class="fa-solid fa-truck-pickup"></i>
                <span><?= htmlspecialchars(agent_t('delivery_requests', $locale)) ?></span>
                <?php if ($kpis['delivery_requests_pending'] > 0): ?>
                <em class="agent-badge-count"><?= (int) $kpis['delivery_requests_pending'] ?></em>
                <?php endif; ?>
            </a>
        </div>
        <p class="agent-hotkeys-hint">
            <?= htmlspecialchars(agent_t('hotkey_new', $locale)) ?> ·
            <?= htmlspecialchars(agent_t('hotkey_barcode', $locale)) ?> ·
            <?= htmlspecialchars(agent_t('hotkey_search', $locale)) ?>
        </p>
    </section>

    <section class="agent-card">
        <div class="agent-card-head">
            <h2><?= htmlspecialchars(agent_t('parcel_history', $locale)) ?></h2>
            <a href="parcel_history.php"><?= htmlspecialchars($locale === 'fr' ? 'Voir tout' : 'View all') ?></a>
        </div>
        <div id="agentRecentParcels" class="agent-recent-list">
            <p class="agent-muted"><?= htmlspecialchars(agent_t('loading', $locale)) ?></p>
        </div>
    </section>
</div>
<?php
agent_render_shell_end($ctx, ['agent-dashboard.js']);
