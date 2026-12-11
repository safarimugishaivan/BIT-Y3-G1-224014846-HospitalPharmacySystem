<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/Csrf.php';
?>
<div class="card auth-card">
    <h2>Create Account</h2>
    <form method="POST" action="<?= BASE_URL ?>/index.php?page=register">
        <?= Csrf::field() ?>
        <label>Username</label>
        <input type="text" name="username" required>

        <label>Email</label>
        <input type="email" name="email" required>

        <label>Password (min 8 characters)</label>
        <input type="password" name="password" required minlength="8">

        <button type="submit" class="btn">Register as Patient</button>
    </form>
    <p class="muted">Already have an account? <a href="<?= BASE_URL ?>/index.php?page=login">Login</a></p>
</div>