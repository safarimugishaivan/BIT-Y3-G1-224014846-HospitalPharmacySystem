<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Csrf.php';
$user = Auth::user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
</head>
<body>
<nav class="navbar">
    <div class="brand">
        <span class="brand-mark" aria-hidden="true">+</span>
        <span><?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
    <?php if ($user): ?>
        <div class="nav-links">
            <a href="<?= BASE_URL ?>/index.php?page=dashboard">Dashboard</a>
            <a href="<?= BASE_URL ?>/index.php?page=medicines">Medicines</a>
            <a href="<?= BASE_URL ?>/index.php?page=prescriptions">Prescriptions</a>
            <a href="<?= BASE_URL ?>/index.php?page=dispenses">Dispenses</a>
            <?php if (Auth::hasRole(['admin'])): ?>
                <a href="<?= BASE_URL ?>/index.php?page=users">Users</a>
            <?php endif; ?>
            <span class="badge"><?= htmlspecialchars(strtoupper($user['role']), ENT_QUOTES, 'UTF-8') ?></span>
            <form method="POST" action="<?= BASE_URL ?>/index.php?page=logout" class="inline-form">
                <?= Csrf::field() ?>
                <button type="submit" class="btn-outline">Logout (<?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?>)</button>
            </form>
        </div>
    <?php else: ?>
        <div class="nav-links public-nav">
            <a href="<?= BASE_URL ?>/index.php?page=home">Home</a>
            <a href="<?= BASE_URL ?>/index.php?page=login" class="nav-login">Sign In</a>
            <a href="<?= BASE_URL ?>/index.php?page=register" class="nav-register">Register</a>
        </div>
    <?php endif; ?>
</nav>
<main class="container">
    <?php if (!empty($flash)): ?>
        <div class="alert <?= $flash['ok'] ? 'alert-success' : 'alert-error' ?>">
            <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>