<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/Csrf.php';
require_once __DIR__ . '/../../core/Auth.php';
$canIssue = Auth::hasRole(['doctor', 'admin']);
$canManage = Auth::hasRole(['doctor', 'admin']);
?>
<h1>Prescriptions</h1>

<?php if ($editPrescription): ?>
<div class="card">
    <h3>Edit Pending Prescription #<?= (int) $editPrescription['prescription_id'] ?></h3>
    <form method="POST" action="<?= BASE_URL ?>/index.php?page=prescriptions&action=update">
        <?= Csrf::field() ?>
        <input type="hidden" name="prescription_id" value="<?= (int) $editPrescription['prescription_id'] ?>">
        <label>Patient</label>
        <select name="patient_id" required>
            <?php foreach ($patients as $pt): ?>
                <option value="<?= (int) $pt['user_id'] ?>" <?= (int) $pt['user_id'] === (int) $editPrescription['patient_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($pt['username'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (Auth::role() === 'admin'): ?>
            <label>Doctor</label>
            <select name="doctor_id" required>
                <?php foreach ($doctors as $doctor): ?>
                    <option value="<?= (int) $doctor['user_id'] ?>" <?= (int) $doctor['user_id'] === (int) $editPrescription['doctor_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($doctor['username'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <button type="submit" class="btn">Save Changes</button>
        <a class="btn-sm" href="<?= BASE_URL ?>/index.php?page=prescriptions">Cancel</a>
    </form>
</div>
<?php endif; ?>

<?php if ($canIssue): ?>
<div class="card">
    <h3>Issue New Prescription</h3>
    <form method="POST" action="<?= BASE_URL ?>/index.php?page=prescriptions&action=create">
        <?= Csrf::field() ?>
        <label>Patient</label>
        <select name="patient_id" required>
            <option value="">-- Select Patient --</option>
            <?php foreach ($patients as $pt): ?>
                <option value="<?= (int) $pt['user_id'] ?>">
                    <?= htmlspecialchars($pt['username'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($pt['email'], ENT_QUOTES, 'UTF-8') ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (Auth::role() === 'admin'): ?>
            <label>Doctor</label>
            <select name="doctor_id" required>
                <option value="">-- Select Doctor --</option>
                <?php foreach ($doctors as $doctor): ?>
                    <option value="<?= (int) $doctor['user_id'] ?>">
                        <?= htmlspecialchars($doctor['username'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($doctor['email'], ENT_QUOTES, 'UTF-8') ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <button type="submit" class="btn">Create Prescription</button>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Patient</th>
                <th>Doctor</th>
                <th>Issued Date</th>
                <th>Status</th>
                <?php if ($canManage): ?><th>Actions</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($prescriptions as $p): ?>
            <tr>
                <td>#<?= (int) $p['prescription_id'] ?></td>
                <td><?= htmlspecialchars($p['patient_name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($p['doctor_name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($p['issued_date'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><span class="tag tag-<?= htmlspecialchars($p['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(strtoupper($p['status']), ENT_QUOTES, 'UTF-8') ?></span></td>
                <?php if ($canManage): ?>
                <td>
                    <?php if ($p['status'] === 'pending'): ?>
                        <a class="btn-sm" href="<?= BASE_URL ?>/index.php?page=prescriptions&edit=<?= (int) $p['prescription_id'] ?>">Edit</a>
                        <form method="POST" action="<?= BASE_URL ?>/index.php?page=prescriptions&action=cancel" class="inline-form">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="prescription_id" value="<?= (int) $p['prescription_id'] ?>">
                            <button type="submit" class="btn-sm btn-danger">Cancel</button>
                        </form>
                        <form method="POST" action="<?= BASE_URL ?>/index.php?page=prescriptions&action=delete" class="inline-form" onsubmit="return confirm('Delete this prescription?');">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="prescription_id" value="<?= (int) $p['prescription_id'] ?>">
                            <button type="submit" class="btn-sm btn-danger">Delete</button>
                        </form>
                    <?php elseif ($p['status'] === 'cancelled'): ?>
                        <form method="POST" action="<?= BASE_URL ?>/index.php?page=prescriptions&action=delete" class="inline-form" onsubmit="return confirm('Delete this prescription?');">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="prescription_id" value="<?= (int) $p['prescription_id'] ?>">
                            <button type="submit" class="btn-sm btn-danger">Delete</button>
                        </form>
                    <?php else: ?>
                        <span class="muted">—</span>
                    <?php endif; ?>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>