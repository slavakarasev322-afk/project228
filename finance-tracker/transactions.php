<?php
require __DIR__ . '/config.php';
require_login();
$user = current_user($pdo);
$type = $_GET['type'] ?? '';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$search = trim($_GET['q'] ?? '');
$params = [$user['id']];
$where = ['t.user_id=?'];
if (in_array($type,['income','expense'],true)) { $where[]='t.type=?'; $params[]=$type; }
if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/',$from)) { $where[]='t.transaction_date>=?'; $params[]=$from; }
if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/',$to)) { $where[]='t.transaction_date<=?'; $params[]=$to; }
if ($search !== '') { $where[]='(t.title LIKE ? OR t.note LIKE ? OR c.name LIKE ?)'; $like='%'.$search.'%'; array_push($params,$like,$like,$like); }
$sql = 'SELECT t.*,c.name category_name FROM transactions t JOIN categories c ON c.id=t.category_id WHERE '.implode(' AND ',$where).' ORDER BY t.transaction_date DESC,t.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
$pageTitle = 'Операции';
require __DIR__ . '/partials/header.php';
?>
<section class="page-heading heading-row"><div><p class="eyebrow">ИСТОРИЯ ФИНАНСОВ</p><h1>Все операции</h1><p class="muted">Просматривайте и управляйте доходами и расходами.</p></div><a class="btn primary" href="transaction_form.php">＋ Добавить</a></section>
<section class="panel">
    <form method="get" class="filters">
        <input name="q" value="<?= e($search) ?>" placeholder="Поиск по названию или категории">
        <select name="type"><option value="">Все типы</option><option value="income" <?= $type==='income'?'selected':'' ?>>Доходы</option><option value="expense" <?= $type==='expense'?'selected':'' ?>>Расходы</option></select>
        <label class="date-filter">С <input type="date" name="from" value="<?= e($from) ?>"></label>
        <label class="date-filter">По <input type="date" name="to" value="<?= e($to) ?>"></label>
        <button class="btn secondary">Фильтровать</button>
        <a class="btn ghost" href="transactions.php">Сбросить</a>
    </form>
    <?php if (!$rows): ?><div class="empty"><div class="empty-symbol">⌕</div><h3>Операции не найдены</h3><p>Измените параметры фильтра или добавьте новую запись.</p></div>
    <?php else: ?>
    <div class="table-wrap"><table><thead><tr><th>Операция</th><th>Категория</th><th>Дата</th><th>Тип</th><th>Сумма</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $row): ?><tr>
        <td><strong><?= e($row['title']) ?></strong><?php if ($row['note']): ?><small class="table-note"><?= e($row['note']) ?></small><?php endif; ?></td>
        <td><?= e($row['category_name']) ?></td><td><?= e(date('d.m.Y',strtotime($row['transaction_date']))) ?></td>
        <td><span class="type-badge <?= e($row['type']) ?>"><?= $row['type']==='income'?'Доход':'Расход' ?></span></td>
        <td class="amount <?= $row['type']==='income'?'positive':'negative' ?>"><?= $row['type']==='income'?'+':'−' ?><?= money($row['amount']) ?></td>
        <td><div class="row-actions"><a href="transaction_form.php?id=<?= (int)$row['id'] ?>">Изменить</a><form method="post" action="delete_transaction.php"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="danger-link">Удалить</button></form></div></td>
    </tr><?php endforeach; ?>
    </tbody></table></div>
    <p class="result-count">Найдено операций: <?= count($rows) ?></p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
