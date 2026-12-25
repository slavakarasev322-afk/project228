<?php
require __DIR__ . '/config.php';
require_login();
$user = current_user($pdo);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$transaction = null;
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM transactions WHERE id=? AND user_id=?');
    $stmt->execute([$id,$user['id']]);
    $transaction = $stmt->fetch();
    if (!$transaction) { flash('error','Операция не найдена.'); redirect('transactions.php'); }
}
$errors = [];
$data = [
    'type' => $transaction['type'] ?? 'expense',
    'title' => $transaction['title'] ?? '',
    'amount' => $transaction['amount'] ?? '',
    'category_id' => $transaction['category_id'] ?? '',
    'transaction_date' => $transaction['transaction_date'] ?? date('Y-m-d'),
    'note' => $transaction['note'] ?? ''
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data['type'] = $_POST['type'] ?? 'expense';
    $data['title'] = trim($_POST['title'] ?? '');
    $data['amount'] = str_replace(',', '.', trim($_POST['amount'] ?? ''));
    $data['category_id'] = (int)($_POST['category_id'] ?? 0);
    $data['transaction_date'] = $_POST['transaction_date'] ?? '';
    $data['note'] = trim($_POST['note'] ?? '');
    if (!in_array($data['type'], ['income','expense'], true)) $errors[] = 'Выберите корректный тип операции.';
    if ($data['title'] === '' || mb_strlen($data['title']) > 180) $errors[] = 'Название обязательно и должно быть не длиннее 180 символов.';
    if (!is_numeric($data['amount']) || (float)$data['amount'] <= 0 || (float)$data['amount'] > 9999999999) $errors[] = 'Укажите сумму больше нуля.';
    $date = DateTime::createFromFormat('Y-m-d', $data['transaction_date']);
    if (!$date || $date->format('Y-m-d') !== $data['transaction_date']) $errors[] = 'Укажите корректную дату.';
    $catStmt = $pdo->prepare('SELECT id FROM categories WHERE id=? AND user_id=? AND type=?');
    $catStmt->execute([$data['category_id'],$user['id'],$data['type']]);
    if (!$catStmt->fetch()) $errors[] = 'Выберите категорию соответствующего типа.';
    if (!$errors) {
        if ($transaction) {
            $stmt = $pdo->prepare('UPDATE transactions SET category_id=?,type=?,amount=?,title=?,note=?,transaction_date=? WHERE id=? AND user_id=?');
            $stmt->execute([$data['category_id'],$data['type'],$data['amount'],$data['title'],$data['note'],$data['transaction_date'],$id,$user['id']]);
            flash('success','Операция обновлена.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO transactions (user_id,category_id,type,amount,title,note,transaction_date) VALUES (?,?,?,?,?,?,?)');
            $stmt->execute([$user['id'],$data['category_id'],$data['type'],$data['amount'],$data['title'],$data['note'],$data['transaction_date']]);
            flash('success','Операция добавлена.');
        }
        redirect('transactions.php');
    }
}
$stmt = $pdo->prepare('SELECT id,name,type FROM categories WHERE user_id=? ORDER BY type,name');
$stmt->execute([$user['id']]);
$categories = $stmt->fetchAll();
$pageTitle = $transaction ? 'Редактировать операцию' : 'Новая операция';
require __DIR__ . '/partials/header.php';
?>
<section class="page-heading"><div><p class="eyebrow">УЧЁТ ФИНАНСОВ</p><h1><?= $transaction ? 'Редактировать операцию' : 'Добавить операцию' ?></h1><p class="muted">Заполните информацию о доходе или расходе.</p></div></section>
<section class="panel form-panel">
    <?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" class="form-grid" action="<?= $transaction ? 'transaction_form.php?id='.(int)$id : 'transaction_form.php' ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>Тип операции<select name="type" required>
            <option value="expense" <?= $data['type']==='expense'?'selected':'' ?>>Расход</option>
            <option value="income" <?= $data['type']==='income'?'selected':'' ?>>Доход</option>
        </select></label>
        <label>Название<input name="title" maxlength="180" required value="<?= e($data['title']) ?>" placeholder="Например, Покупка продуктов"></label>
        <label>Сумма<input type="number" name="amount" min="0.01" step="0.01" required value="<?= e((string)$data['amount']) ?>" placeholder="0.00"></label>
        <label>Категория<select name="category_id" required>
            <option value="">Выберите категорию</option>
            <?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (int)$data['category_id']===(int)$category['id']?'selected':'' ?>><?= e($category['name']) ?> (<?= $category['type']==='income'?'Доход':'Расход' ?>)</option><?php endforeach; ?>
        </select></label>
        <label>Дата<input type="date" name="transaction_date" required value="<?= e($data['transaction_date']) ?>"></label>
        <label class="full-span">Комментарий<textarea name="note" rows="4" placeholder="Дополнительная информация (необязательно)"><?= e($data['note']) ?></textarea></label>
        <div class="form-actions full-span"><a class="btn secondary" href="transactions.php">Отмена</a><button class="btn primary"><?= $transaction ? 'Сохранить изменения' : 'Добавить операцию' ?></button></div>
    </form>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
