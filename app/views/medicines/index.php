<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/Csrf.php';
require_once __DIR__ . '/../../core/Auth.php';
$canManage = Auth::hasRole(['admin', 'pharmacist']);
?>
<h1>Medicine Inventory</h1>

<?php if ($canManage): ?>
<div class="grid-2">
    <?php if ($editMedicine): ?>
    <div class="card">
        <h3>Edit Medicine</h3>
        <form method="POST" action="<?= BASE_URL ?>/index.php?page=medicines&action=update">
            <?= Csrf::field() ?>
            <input type="hidden" name="medicine_id" value="<?= (int) $editMedicine['medicine_id'] ?>">

            <label>Medicine Name</label>
            <input type="text" name="name" required maxlength="150" value="<?= htmlspecialchars($editMedicine['name'], ENT_QUOTES, 'UTF-8') ?>">

            <label>Category</label>
            <input type="text" name="category" required maxlength="100" value="<?= htmlspecialchars($editMedicine['category'], ENT_QUOTES, 'UTF-8') ?>">

            <label>Stock</label>
            <input type="number" name="stock" min="0" required value="<?= (int) $editMedicine['stock'] ?>">

            <label>Unit Price (RWF)</label>
            <input type="number" name="price" step="1" min="0" required value="<?= htmlspecialchars((string) $editMedicine['price'], ENT_QUOTES, 'UTF-8') ?>">

            <label>Expiry Date</label>
            <input type="date" name="expiry_date" required value="<?= htmlspecialchars($editMedicine['expiry_date'], ENT_QUOTES, 'UTF-8') ?>">

            <button type="submit" class="btn">Save Changes</button>
            <a class="btn-sm" href="<?= BASE_URL ?>/index.php?page=medicines">Cancel</a>
        </form>
    </div>
    <?php else: ?>
    <div class="card">
        <h3>Add New Medicine</h3>
        <form method="POST" action="<?= BASE_URL ?>/index.php?page=medicines&action=create">
            <?= Csrf::field() ?>
            <label>Medicine Name</label>
            <input type="text" name="name" required placeholder="e.g. Amoxicillin 500mg">

            <label>Category</label>
            <input type="text" name="category" required placeholder="e.g. Analgesic">

            <label>Initial Stock</label>
            <input type="number" name="stock" min="0" required value="50">

            <label>Unit Price (RWF)</label>
            <input type="number" name="price" step="1" min="0" required value="2500">

            <label>Expiry Date</label>
            <input type="date" name="expiry_date" required>

            <button type="submit" class="btn">Save Medicine</button>
        </form>
    </div>
    <?php endif; ?>

    <div class="card">
        <h3>Restock Existing Medicine</h3>
        <form method="POST" action="<?= BASE_URL ?>/index.php?page=medicines&action=restock">
            <?= Csrf::field() ?>
            <label>Medicine</label>
            <select name="medicine_id" required>
                <?php foreach ($medicines as $m): ?>
                    <option value="<?= (int) $m['medicine_id'] ?>">
                        <?= htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') ?> (Current: <?= (int) $m['stock'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Quantity to Add</label>
            <input type="number" name="added_qty" min="1" required value="25">

            <button type="submit" class="btn">Add Stock</button>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Category</th>
                <th>Stock</th>
                <th>Price</th>
                <th>Expiry Date</th>
                <th>Status</th>
                <?php if ($canManage): ?><th>Actions</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($medicines as $m): ?>
            <tr>
                <td>#<?= (int) $m['medicine_id'] ?></td>
                <td><?= htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($m['category'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= (int) $m['stock'] ?></td>
                <td><?= htmlspecialchars(formatRwf((float) $m['price']), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($m['expiry_date'], ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                    <?php if ((int) $m['is_expired'] === 1): ?>
                        <span class="tag tag-danger">Expired</span>
                    <?php elseif ((int) $m['is_low_stock'] === 1): ?>
                        <span class="tag tag-warn">Low Stock</span>
                    <?php else: ?>
                        <span class="tag tag-ok">Available</span>
                    <?php endif; ?>
                </td>
                <?php if ($canManage): ?>
                <td>
                    <a class="btn-sm" href="<?= BASE_URL ?>/index.php?page=medicines&edit=<?= (int) $m['medicine_id'] ?>">Edit</a>
                    <form method="POST" action="<?= BASE_URL ?>/index.php?page=medicines&action=delete" class="inline-form" onsubmit="return confirm('Delete this medicine? Medicines with dispense records cannot be deleted.');">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="medicine_id" value="<?= (int) $m['medicine_id'] ?>">
                        <button type="submit" class="btn-sm btn-danger">Delete</button>
                    </form>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>