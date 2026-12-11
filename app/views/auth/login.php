<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/Csrf.php';
?>
<div class="card auth-card">
    <h2>Sign In</h2>
    <form method="POST" action="<?= BASE_URL ?>/index.php?page=login">
        <?= Csrf::field() ?>
        <label>Username or Email</label>
        <input type="text" name="login" required placeholder="e.g. Eric">

        <label>Password</label>
        <input type="password" name="password" required placeholder="••••••••••••">

        <button type="submit" class="btn">Login</button>
    </form>
    <p class="muted">No account? <a href="<?= BASE_URL ?>/index.php?page=register">Register as Patient</a></p>
</div>