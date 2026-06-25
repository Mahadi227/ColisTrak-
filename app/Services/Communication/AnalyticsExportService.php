<?php

declare(strict_types=1);

namespace App\Services\Communication;

final class AnalyticsExportService
{
    /**
     * @param array<string, mixed> $bundle
     */
    public static function toCsv(array $bundle, string $locale = 'fr'): string
    {
        $lines = [];
        $lines[] = 'ColisTrak UCC Analytics Report';
        $lines[] = 'Generated,' . date('c');
        $lines[] = 'Period days,' . (int) ($bundle['period_days'] ?? 7);
        $lines[] = '';

        $kpis = $bundle['kpis'] ?? [];
        $lines[] = 'KPI,Value';
        foreach ($kpis as $key => $value) {
            $lines[] = self::csvCell($key) . ',' . self::csvCell((string) $value);
        }
        $lines[] = '';

        $lines[] = 'Date,Messages,Calls';
        $messages = $bundle['series']['messages'] ?? [];
        $calls = $bundle['series']['calls'] ?? [];
        $len = max(count($messages), count($calls));
        for ($i = 0; $i < $len; $i++) {
            $d = $messages[$i]['date'] ?? ($calls[$i]['date'] ?? '');
            $m = $messages[$i]['count'] ?? 0;
            $c = $calls[$i]['count'] ?? 0;
            $lines[] = self::csvCell($d) . ',' . $m . ',' . $c;
        }
        $lines[] = '';

        $lines[] = 'Call status,Count';
        foreach ($bundle['call_outcomes'] ?? [] as $row) {
            $lines[] = self::csvCell((string) $row['status']) . ',' . (int) $row['count'];
        }
        $lines[] = '';

        $lines[] = 'Agent,Calls';
        foreach ($bundle['top_agents'] ?? [] as $row) {
            $lines[] = self::csvCell((string) $row['name']) . ',' . (int) $row['calls'];
        }

        return implode("\r\n", $lines) . "\r\n";
    }

    /**
     * @param array<string, mixed> $bundle
     */
    public static function toHtml(array $bundle, string $locale = 'fr', string $title = 'UCC Analytics'): string
    {
        $kpis = $bundle['kpis'] ?? [];
        $period = (int) ($bundle['period_days'] ?? 7);
        $isFr = $locale === 'fr';
        $h = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

        ob_start();
        ?>
<!DOCTYPE html>
<html lang="<?= $h($locale) ?>">
<head>
    <meta charset="UTF-8">
    <title><?= $h($title) ?></title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; margin: 2rem; color: #111; }
        h1 { font-size: 1.4rem; margin-bottom: 0.25rem; }
        .meta { color: #666; font-size: 0.85rem; margin-bottom: 1.5rem; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 1.5rem; font-size: 0.9rem; }
        th, td { border: 1px solid #ddd; padding: 0.45rem 0.6rem; text-align: left; }
        th { background: #f3f4f6; }
        .kpi-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.75rem; margin-bottom: 1.5rem; }
        .kpi { border: 1px solid #ddd; padding: 0.75rem; border-radius: 6px; }
        .kpi label { display: block; font-size: 0.75rem; color: #666; }
        .kpi strong { font-size: 1.4rem; }
        @media print { body { margin: 1cm; } }
    </style>
</head>
<body>
    <h1><?= $h($title) ?></h1>
    <p class="meta"><?= $h($isFr ? 'Période' : 'Period') ?>: <?= $period ?> <?= $h($isFr ? 'jours' : 'days') ?> · <?= date('d/m/Y H:i') ?></p>
    <div class="kpi-grid">
        <?php foreach ([
            'messages_period' => $isFr ? 'Messages' : 'Messages',
            'calls_today' => $isFr ? 'Appels aujourd\'hui' : 'Calls today',
            'calls_answered' => $isFr ? 'Répondus' : 'Answered',
            'calls_missed' => $isFr ? 'Manqués' : 'Missed',
            'queue_waiting' => $isFr ? 'File d\'attente' : 'Queue',
            'agents_online' => $isFr ? 'Agents en ligne' : 'Agents online',
        ] as $key => $label): ?>
        <div class="kpi"><label><?= $h($label) ?></label><strong><?= $h((string) ($kpis[$key] ?? '0')) ?></strong></div>
        <?php endforeach; ?>
    </div>
    <h2><?= $h($isFr ? 'Volume quotidien' : 'Daily volume') ?></h2>
    <table>
        <thead><tr><th><?= $h($isFr ? 'Date' : 'Date') ?></th><th><?= $h($isFr ? 'Messages' : 'Messages') ?></th><th><?= $h($isFr ? 'Appels' : 'Calls') ?></th></tr></thead>
        <tbody>
        <?php
        $messages = $bundle['series']['messages'] ?? [];
        $calls = $bundle['series']['calls'] ?? [];
        $len = max(count($messages), count($calls));
        for ($i = 0; $i < $len; $i++):
            ?>
            <tr>
                <td><?= $h((string) ($messages[$i]['date'] ?? $calls[$i]['date'] ?? '')) ?></td>
                <td><?= (int) ($messages[$i]['count'] ?? 0) ?></td>
                <td><?= (int) ($calls[$i]['count'] ?? 0) ?></td>
            </tr>
        <?php endfor; ?>
        </tbody>
    </table>
    <h2><?= $h($isFr ? 'Top agents' : 'Top agents') ?></h2>
    <table>
        <thead><tr><th><?= $h($isFr ? 'Agent' : 'Agent') ?></th><th><?= $h($isFr ? 'Appels' : 'Calls') ?></th></tr></thead>
        <tbody>
        <?php foreach ($bundle['top_agents'] ?? [] as $agent): ?>
            <tr><td><?= $h((string) $agent['name']) ?></td><td><?= (int) $agent['calls'] ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <script>window.onload = function () { if (window.location.search.indexOf('print=1') >= 0) window.print(); };</script>
</body>
</html>
        <?php

        return (string) ob_get_clean();
    }

    private static function csvCell(string $value): string
    {
        if (str_contains($value, ',') || str_contains($value, '"') || str_contains($value, "\n")) {
            return '"' . str_replace('"', '""', $value) . '"';
        }

        return $value;
    }
}
