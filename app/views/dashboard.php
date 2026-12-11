<?php
declare(strict_types=1);
$user = Auth::user();
$lowStockCount = count(array_filter($medicines, fn($m) => (int) $m['is_low_stock'] === 1));
$expiredCount = count(array_filter($medicines, fn($m) => (int) $m['is_expired'] === 1));
$pendingPrescCount = count(array_filter($prescriptions, fn($p) => $p['status'] === 'pending'));
?>
<h1>Dashboard</h1>
<p class="muted">Logged in as <strong><?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?></strong> (<?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?>)</p>

<div class="grid-3">
    <div class="card stat">
        <h3>Total Medicines</h3>
        <p class="stat-value"><?= count($medicines) ?></p>
        <small><?= $lowStockCount ?> low stock &bull; <?= $expiredCount ?> expired</small>
    </div>
    <div class="card stat">
        <h3>Pending Prescriptions</h3>
        <p class="stat-value"><?= $pendingPrescCount ?></p>
        <small>Out of <?= count($prescriptions) ?> total</small>
    </div>
    <div class="card stat">
        <h3>Dispensed Records</h3>
        <p class="stat-value"><?= count($dispenses) ?></p>
        <small>Completed transactions</small>
    </div>
</div>