<?php
require __DIR__ . '/config.php';
require_login();
$user = current_user($pdo);
if (!$user) { session_destroy(); redirect('login.php'); }

$month = date('Y-m');
$stmt = $pdo->prepare("SELECT
    COALESCE(SUM(CASE WHEN type='income' THEN amount ELSE 0 END),0) AS income,
    COALESCE(SUM(CASE WHEN type='expense' THEN amount ELSE 0 END),0) AS expense,
    COUNT(*) AS operations
    FROM transactions WHERE user_id=? AND strftime('%Y-%m', transaction_date)=?");
$stmt->execute([$user['id'], $month]);
$stats = $stmt->fetch();
$balance = (float)$stats['income'] - (float)$stats['expense'];

$stmt = $pdo->prepare("SELECT t.*, c.name AS category_name FROM transactions t
    JOIN categories c ON c.id=t.category_id WHERE t.user_id=?
    ORDER BY t.transaction_date DESC, t.id DESC LIMIT 7");
$stmt->execute([$user['id']]);
$recent = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT c.name, SUM(t.amount) AS total FROM transactions t
    JOIN categories c ON c.id=t.category_id
    WHERE t.user_id=? AND t.type='expense' AND strftime('%Y-%m', t.transaction_date)=?
    GROUP BY c.id, c.name ORDER BY total DESC LIMIT 5");
$stmt->execute([$user['id'], $month]);
$expenseCategories = $stmt->fetchAll();
$maxCategory = $expenseCategories ? max(array_map(fn($r) => (float)$r['total'], $expenseCategories)) : 1;

$pageTitle = 'Обзор';
require __DIR__ . '/partials/header.php';
?>
<section class="welcome">
    <div><p class="eyebrow">ВАШИ ФИНАНСЫ</p><h1>Здравствуйте, <?= e($user['name']) ?>!</h1><p class="muted">Финансовая сводка за <?= e(date('m.Y')) ?>.</p></div>
    <a class="btn primary" href="transaction_form.php">＋ Добавить операцию</a>
</section>

<section class="summary-grid">
    <article class="summary-card balance-card"><div class="summary-top"><span>Баланс за месяц</span><span class="summary-symbol">₽</span></div><strong><?= money($balance) ?></strong><small>Доходы минус расходы</small></article>
    <article class="summary-card"><div class="summary-top"><span>Доходы</span><span class="summary-symbol income-symbol">↗</span></div><strong class="positive"><?= money($stats['income']) ?></strong><small>За текущий месяц</small></article>
    <article class="summary-card"><div class="summary-top"><span>Расходы</span><span class="summary-symbol expense-symbol">↘</span></div><strong class="negative"><?= money($stats['expense']) ?></strong><small>За текущий месяц</small></article>
    <article class="summary-card"><div class="summary-top"><span>Операции</span><span class="summary-symbol">▤</span></div><strong><?= (int)$stats['operations'] ?></strong><small>За текущий месяц</small></article>
</section>

<div class="content-grid">
    <section class="panel">
        <div class="panel-head"><div><h2>Последние операции</h2><p class="muted">Недавно добавленные записи</p></div><a class="link" href="transactions.php">Все операции →</a></div>
        <?php if (!$recent): ?>
            <div class="empty"><div class="empty-symbol">₽</div><h3>Операций пока нет</h3><p>Добавьте доход или расход, чтобы увидеть статистику.</p><a class="btn primary" href="transaction_form.php">Добавить первую операцию</a></div>
        <?php else: ?>
            <div class="transaction-list">
            <?php foreach ($recent as $row): ?>
                <div class="transaction-row">
                    <div class="transaction-icon <?= e($row['type']) ?>"><?= $row['type']==='income' ? '↗' : '↘' ?></div>
                    <div class="transaction-desc"><strong><?= e($row['title']) ?></strong><small><?= e($row['category_name']) ?> · <?= e(date('d.m.Y', strtotime($row['transaction_date']))) ?></small></div>
                    <strong class="<?= $row['type']==='income' ? 'positive' : 'negative' ?> amount"><?= $row['type']==='income' ? '+' : '−' ?><?= money($row['amount']) ?></strong>
                </div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <section class="panel">
        <div class="panel-head"><div><h2>Расходы по категориям</h2><p class="muted">Текущий месяц</p></div></div>
        <?php if (!$expenseCategories): ?><div class="empty compact"><p>Пока нет расходов за этот месяц.</p></div>
        <?php else: ?>
            <div class="category-bars">
            <?php foreach ($expenseCategories as $cat): $percent = (int)round((float)$cat['total'] / $maxCategory * 100); ?>
                <div class="bar-item"><div class="bar-label"><span><?= e($cat['name']) ?></span><strong><?= money($cat['total']) ?></strong></div><div class="bar-track"><div class="bar-fill" style="width:<?= $percent ?>%"></div></div></div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
