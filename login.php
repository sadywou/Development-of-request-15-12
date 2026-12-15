<?php
require __DIR__ . '/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $stmt = $pdo->prepare('SELECT id FROM users WHERE id = ?');
    $stmt->execute([$id]);
    if ($stmt->fetchColumn()) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$id;
        header('Location: requests.php'); exit;
    }
    $error = 'Выберите существующего пользователя.';
}
$users = $pdo->query('SELECT id,name FROM users ORDER BY id')->fetchAll();
?>
<!doctype html><html lang="ru"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Вход — Колледж.Банк</title><link rel="stylesheet" href="style.css"><body><main class="wrap narrow">
<h1>Колледж.Банк</h1><h2>Демонстрационный вход</h2>
<p class="notice">Для учебного стенда выберите пользователя. В реальном приложении здесь должна быть полноценная авторизация.</p>
<?php if (!empty($error)): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
<label>Пользователь<select name="user_id" required><?php foreach($users as $u): ?><option value="<?= (int)$u['id'] ?>"><?= h($u['name']) ?></option><?php endforeach; ?></select></label>
<button>Войти</button></form></main></body></html>
