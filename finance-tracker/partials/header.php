<?php
$user = $user ?? current_user($pdo);
$flashMessage = get_flash();
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Финансы') ?> — FinTrack</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="layout">
<?php if ($user): ?>
    <aside class="sidebar">
        <a href="index.php" class="brand"><span class="brand-icon">₽</span> fintrack</a>
        <div class="nav-caption">РАБОЧЕЕ ПРОСТРАНСТВО</div>
        <nav>
            <a class="<?= $currentPage === 'index.php' ? 'active' : '' ?>" href="index.php"><span>▦</span> Обзор</a>
            <a class="<?= $currentPage === 'transactions.php' ? 'active' : '' ?>" href="transactions.php"><span>↕</span> Операции</a>
            <a class="<?= $currentPage === 'transaction_form.php' ? 'active' : '' ?>" href="transaction_form.php"><span>＋</span> Добавить операцию</a>
            <a class="<?= $currentPage === 'categories.php' ? 'active' : '' ?>" href="categories.php"><span>▤</span> Категории</a>
        </nav>
        <div class="sidebar-bottom">
            <div class="profile-avatar"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></div>
            <div class="profile-info"><strong><?= e($user['name']) ?></strong><small><?= e($user['email']) ?></small></div>
            <a class="logout" href="logout.php" title="Выйти">↪</a>
        </div>
    </aside>
<?php endif; ?>
<main class="<?= $user ? 'main' : 'auth-main' ?>">
    <?php if ($user): ?>
    <header class="topbar"><span><?= e($pageTitle ?? '') ?></span><span class="date-label"><?= date('d.m.Y') ?></span></header>
    <?php endif; ?>
    <?php if ($flashMessage): ?><div class="alert <?= e($flashMessage['type']) ?>"><?= e($flashMessage['message']) ?></div><?php endif; ?>
