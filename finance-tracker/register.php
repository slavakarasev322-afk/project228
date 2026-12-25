<?php
require __DIR__ . '/config.php';
if (logged_in()) redirect('index.php');
$errors = [];
$name = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) $errors[] = 'Имя должно содержать от 2 до 80 символов.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Введите корректный email.';
    if (strlen($password) < 8) $errors[] = 'Пароль должен содержать минимум 8 символов.';
    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email=?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) $errors[] = 'Пользователь с таким email уже существует.';
    }
    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO users (name,email,password) VALUES (?,?,?)');
        $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$pdo->lastInsertId();
        $newUserId = $_SESSION['user_id'];
        $defaults = [
            ['Зарплата','income'],['Дополнительный доход','income'],['Подарки','income'],
            ['Продукты','expense'],['Транспорт','expense'],['Жильё','expense'],
            ['Здоровье','expense'],['Развлечения','expense'],['Покупки','expense'],['Другое','expense']
        ];
        $insert = $pdo->prepare('INSERT INTO categories (user_id,name,type) VALUES (?,?,?)');
        foreach ($defaults as [$categoryName,$categoryType]) $insert->execute([$newUserId,$categoryName,$categoryType]);
        redirect('index.php');
    }
}
$pageTitle = 'Регистрация';
require __DIR__ . '/partials/header.php';
?>
<div class="auth-card">
    <a class="brand auth-brand" href="login.php"><span class="brand-icon">₽</span> fintrack</a>
    <p class="eyebrow">НАЧНИТЕ УПРАВЛЯТЬ ДЕНЬГАМИ</p><h1>Создать аккаунт</h1><p class="muted">Зарегистрируйтесь, чтобы вести личный бюджет.</p>
    <?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>Имя<input name="name" required maxlength="80" value="<?= e($name) ?>" placeholder="Ваше имя"></label>
        <label>Email<input type="email" name="email" required value="<?= e($email) ?>" placeholder="you@example.com"></label>
        <label>Пароль<input type="password" name="password" required minlength="8" placeholder="Минимум 8 символов"></label>
        <button class="btn primary full">Зарегистрироваться</button>
    </form>
    <p class="auth-switch">Уже есть аккаунт? <a href="login.php">Войти</a></p>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
