<?php
require __DIR__ . '/config.php';
require_login();
$user = current_user($pdo);
$errors = [];
$name = '';
$type = 'expense';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? 'expense';
    if ($name === '' || mb_strlen($name) > 80) $errors[] = 'Название категории обязательно (до 80 символов).';
    if (!in_array($type,['income','expense'],true)) $errors[] = 'Некорректный тип категории.';
    if (!$errors) {
        try {
            $stmt = $pdo->prepare('INSERT INTO categories (user_id,name,type) VALUES (?,?,?)');
            $stmt->execute([$user['id'],$name,$type]);
            flash('success','Категория добавлена.');
            redirect('categories.php');
        } catch (PDOException $e) {
            $errors[] = 'Такая категория этого типа уже существует.';
        }
    }
}
$stmt = $pdo->prepare('SELECT c.*,COUNT(t.id) usage_count FROM categories c LEFT JOIN transactions t ON t.category_id=c.id AND t.user_id=? WHERE c.user_id=? GROUP BY c.id ORDER BY c.type,c.name');
$stmt->execute([$user['id'],$user['id']]);
$categories = $stmt->fetchAll();
$pageTitle = 'Категории';
require __DIR__ . '/partials/header.php';
?>
<section class="page-heading"><p class="eyebrow">НАСТРОЙКА СПРАВОЧНИКОВ</p><h1>Категории</h1><p class="muted">Создавайте категории, чтобы группировать операции.</p></section>
<div class="content-grid categories-grid">
<section class="panel"><div class="panel-head"><div><h2>Добавить категорию</h2><p class="muted">Новая группа операций</p></div></div>
<?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<label>Название<input name="name" required maxlength="80" value="<?= e($name) ?>" placeholder="Например, Обучение"></label>
<label>Тип<select name="type"><option value="expense" <?= $type==='expense'?'selected':'' ?>>Расход</option><option value="income" <?= $type==='income'?'selected':'' ?>>Доход</option></select></label>
<button class="btn primary">Добавить категорию</button></form></section>
<section class="panel"><div class="panel-head"><div><h2>Ваши категории</h2><p class="muted">Количество операций в каждой</p></div></div>
<?php if (!$categories): ?><p class="muted">Категорий пока нет.</p><?php else: ?><div class="category-list"><?php foreach ($categories as $cat): ?><div class="category-row"><span class="category-dot <?= e($cat['type']) ?>"></span><strong><?= e($cat['name']) ?></strong><span class="muted"><?= $cat['type']==='income'?'Доход':'Расход' ?></span><small><?= (int)$cat['usage_count'] ?> оп.</small></div><?php endforeach; ?></div><?php endif; ?>
</section></div>
<?php require __DIR__ . '/partials/footer.php'; ?>
