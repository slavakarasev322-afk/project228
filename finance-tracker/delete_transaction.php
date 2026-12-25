<?php
require __DIR__ . '/config.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('transactions.php');
verify_csrf();
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id) {
    $stmt = $pdo->prepare('DELETE FROM transactions WHERE id=? AND user_id=?');
    $stmt->execute([$id,$_SESSION['user_id']]);
    flash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Операция удалена.' : 'Операция не найдена.');
}
redirect('transactions.php');
