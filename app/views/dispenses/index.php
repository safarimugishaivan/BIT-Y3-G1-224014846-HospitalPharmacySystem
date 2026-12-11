<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/Csrf.php';
require_once __DIR__ . '/../../core/Auth.php';
$canDispense = Auth::hasRole(['pharmacist', 'admin']);
$canManage = Auth::hasRole(['pharmacist', 'admin']);
$pendingPrescriptions = array_filter($prescriptions, fn($p) => $p['status'] === 'pending');
?>
<h1>Dispensing Records</h1>

<?php if ($canDispense): ?>
<div class="card">
    <h3>Dispense Medicine for Pending Prescription</h3>
    <form method="POST" action="<?= BASE_URL ?>/index.php?page=dispenses&action=create">
        <?= Csrf::field() ?>
        <label>Pending Prescription</label>
        <select name="prescription_id" required>
            <option value="">-- Select Prescription --</option>
            <?php foreach ($pendingPrescriptions as $p): ?>
                <option value="<?= (int) $p['prescription_id'] ?>">
                    Prescription #<?= (int) $p['prescription_id'] ?> — Patient: <?= htmlspecialchars($p['patient_name'], ENT_QUOTES, 'UTF-8') ?> (Dr. <?= htmlspecialchars($p['doctor_name'], ENT_QUOTES, 'UTF-8') ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <label>Medicine</label>
        <select name="medicine_id" required>
            <option value="">-- Select Medicine --</option>
            <?php foreach ($medicines as $m): ?>
                <?php $disabled = ((int) $m['is_expired'] === 1 || (int) $m['stock'] <= 0); ?>
                <option value="<?= (int) $m['medicine_id'] ?>" <?= $disabled ? 'disabled' : '' ?>>
                    <?= htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') ?>
                    | Stock: <?= (int) $m['stock'] ?>
                    | Exp: <?= htmlspecialchars($m['expiry_date'], ENT_QUOTES, 'UTF-8') ?>
                    <?= (int) $m['is_expired'] === 1 ? ' [EXPIRED]' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Quantity to Dispense</label>
        <input type="number" name="quantity" min="1" required value="1">

        <button type="submit" class="btn">Dispense &amp; Update Stock</button>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>Dispense ID</th>
                <th>Prescription</th>
                <th>Patient</th>
                <th>Medicine</th>
                <th>Qty</th>
                <th>Total</th>
                <th>Pharmacist</th>
                <th>Dispensed At</th>
                <?php if ($canManage): ?><th>Actions</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($dispenses as $d): ?>
            <tr>
                <td>#<?= (int) $d['dispense_id'] ?></td>
                <td>#<?= (int) $d['prescription_id'] ?></td>
                <td><?= htmlspecialchars($d['patient_name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($d['medicine_name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= (int) $d['quantity'] ?></td>
                <td><?= htmlspecialchars(formatRwf((float) $d['total_amount']), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($d['pharmacist_name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($d['dispensed_at'], ENT_QUOTES, 'UTF-8') ?></td>
                <?php if ($canManage): ?>
                <td>
                    <form method="POST" action="<?= BASE_URL ?>/index.php?page=dispenses&action=update" class="inline-form">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="dispense_id" value="<?= (int) $d['dispense_id'] ?>">
                        <select name="medicine_id" required>
                            <?php foreach ($medicines as $medicine): ?>
                                <?php $disabled = (int) $medicine['medicine_id'] !== (int) $d['medicine_id'] && (int) $medicine['is_expired'] === 1; ?>
                                <option value="<?= (int) $medicine['medicine_id'] ?>" <?= (int) $medicine['medicine_id'] === (int) $d['medicine_id'] ? 'selected' : '' ?> <?= $disabled ? 'disabled' : '' ?>>
                                    <?= htmlspecialchars($medicine['name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input class="quantity-input" type="number" name="quantity" min="1" required value="<?= (int) $d['quantity'] ?>">
                        <button type="submit" class="btn-sm">Update Qty</button>
                    </form>
                    <form method="POST" action="<?= BASE_URL ?>/index.php?page=dispenses&action=delete" class="inline-form" onsubmit="return confirm('Delete this dispense? Stock will be restored and the prescription reopened.');">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="dispense_id" value="<?= (int) $d['dispense_id'] ?>">
                        <button type="submit" class="btn-sm btn-danger">Delete</button>
                    </form>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>