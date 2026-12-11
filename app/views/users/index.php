<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/Csrf.php';
?>
<h1>User Management</h1>

<?php if ($editUser): ?>
<div class="card">
    <h2>Edit Account</h2>
    <form method="POST" action="<?= BASE_URL ?>/index.php?page=users&action=update">
        <?= Csrf::field() ?>
        <input type="hidden" name="user_id" value="<?= (int) $editUser['user_id'] ?>">

        <label>Username</label>
        <input type="text" name="username" required maxlength="100" value="<?= htmlspecialchars($editUser['username'], ENT_QUOTES, 'UTF-8') ?>">

        <label>Email</label>
        <input type="email" name="email" required maxlength="150" value="<?= htmlspecialchars($editUser['email'], ENT_QUOTES, 'UTF-8') ?>">

        <label>New Password (leave blank to keep current password)</label>
        <input type="password" name="password" minlength="8" maxlength="72">

        <label>Role</label>
        <select name="role" required>
            <?php foreach (['admin' => 'Administrator', 'doctor' => 'Doctor', 'pharmacist' => 'Pharmacist', 'patient' => 'Patient'] as $role => $label): ?>
                <option value="<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>" <?= $editUser['role'] === $role ? 'selected' : '' ?>>
                    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn">Save Changes</button>
        <a class="btn-sm" href="<?= BASE_URL ?>/index.php?page=users">Cancel</a>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h2>Create a User Account</h2>
    <form method="POST" action="<?= BASE_URL ?>/index.php?page=users&action=create">
        <?= Csrf::field() ?>

        <label>Username</label>
        <input type="text" name="username" required maxlength="100" placeholder="e.g. Aline">

        <label>Email</label>
        <input type="email" name="email" required maxlength="150">

        <label>Temporary Password</label>
        <input type="password" name="password" required minlength="8" maxlength="72">

        <label>Role</label>
        <select name="role" required>
            <option value="">-- Select a role --</option>
            <option value="doctor">Doctor</option>
            <option value="pharmacist">Pharmacist</option>
            <option value="patient">Patient</option>
            <option value="admin">Administrator</option>
        </select>

        <button type="submit" class="btn">Create Account</button>
    </form>
</div>

<div class="card">
    <h2>System Users</h2>
    <table class="table">
        <thead>
            <tr>
                <th>Username</th>
                <th>Email</th>
                <th>Role</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $account): ?>
            <tr>
                <td><?= htmlspecialchars($account['username'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($account['email'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars(ucfirst($account['role']), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($account['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                    <a class="btn-sm" href="<?= BASE_URL ?>/index.php?page=users&edit=<?= (int) $account['user_id'] ?>">Edit</a>
                    <?php if ((int) $account['user_id'] !== (int) Auth::id()): ?>
                        <form method="POST" action="<?= BASE_URL ?>/index.php?page=users&action=delete" class="inline-form" onsubmit="return confirm('Delete this account? Accounts with linked records cannot be deleted.');">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="user_id" value="<?= (int) $account['user_id'] ?>">
                            <button type="submit" class="btn-sm btn-danger">Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
