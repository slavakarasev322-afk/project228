<?php
require __DIR__ . '/config.php';
if (logged_in()) redirect('index.php');
$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare('SELECT id,password FROM users WHERE email=?');
    $stmt->execute([$email]);
    $found = $stmt->fetch();
    if ($found && password_verify($password, $found['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$found['id'];
        redirect('index.php');
    }
    $error = 'Неверный email или пароль.';
}
$pageTitle = 'Вход';
require __DIR__ . '/partials/header.php';
?>
<div class="auth-card">
    <a class="brand auth-brand" href="login.php"><span class="brand-icon">₽</span> fintrack</a>
    <p class="eyebrow">С ВОЗВРАЩЕНИЕМ</p><h1>Войти в аккаунт</h1><p class="muted">Введите данные для доступа к вашим финансам.</p>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>Email<input type="email" name="email" required value="<?= e($email) ?>" placeholder="you@example.com"></label>
        <label>Пароль<input type="password" name="password" required placeholder="Ваш пароль"></label>
        <button class="btn primary full">Войти</button>
    </form>
    <p class="auth-switch">Нет аккаунта? <a href="register.php">Зарегистрироваться</a></p>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
