<?php
require 'config/db.php';
require 'includes/auth.php';
requireRole(['admin']);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $login = trim($_POST['login'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'storekeeper';

        if ($login === '' || $password === '') {
            $error = 'Укажите логин и пароль';
        } elseif (!in_array($role, ['admin', 'manager', 'storekeeper'])) {
            $error = 'Недопустимая роль';
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE login = ?");
            $stmt->execute([$login]);
            if ($stmt->fetch()) {
                $error = 'Пользователь с таким логином уже существует';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    INSERT INTO users (login, password_hash, role, is_active)
                    VALUES (?, ?, ?, 1)
                ");
                $stmt->execute([$login, $hash, $role]);
                $success = 'Пользователь добавлен';
            }
        }
    }

    if ($action === 'block') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$_SESSION['user_id']) {
            $error = 'Нельзя заблокировать самого себя';
        } else {
            $stmt = $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
            $stmt->execute([$id]);
            $success = 'Пользователь заблокирован';
        }
    }

    if ($action === 'unblock') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE users SET is_active = 1 WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Пользователь разблокирован';
    }

    if ($action === 'change_role') {
        $id = (int)($_POST['id'] ?? 0);
        $role = $_POST['role'] ?? '';

        if (!in_array($role, ['admin', 'manager', 'storekeeper'])) {
            $error = 'Недопустимая роль';
        } else {
            $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->execute([$role, $id]);
            $success = 'Роль изменена';
        }
    }
}

$users = $pdo->query("SELECT * FROM users ORDER BY id")->fetchAll();

function roleLabel($role) {
    $map = [
        'admin'       => 'Администратор',
        'manager'     => 'Менеджер по закупкам',
        'storekeeper' => 'Кладовщик',
    ];
    return $map[$role] ?? $role;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Управление пользователями</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <div class="top-link">
        <a href="index.php">← К списку поставок</a>
    </div>

    <h1>Пользователи</h1>

    <?php if ($error): ?>
        <div class="message"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="message"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <table>
        <tr>
            <th>№</th>
            <th>Логин</th>
            <th>Роль</th>
            <th>Статус</th>
            <th></th>
        </tr>
        <?php $n = 1; foreach ($users as $u): ?>
            <tr>
                <td><?= $n++ ?></td>
                <td><?= htmlspecialchars($u['login']) ?></td>
                <td>
                    <form method="post" action="users.php" style="display:inline">
                        <input type="hidden" name="action" value="change_role">
                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                        <select name="role">
                            <option value="admin"       <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Администратор</option>
                            <option value="manager"     <?= $u['role'] === 'manager' ? 'selected' : '' ?>>Менеджер по закупкам</option>
                            <option value="storekeeper" <?= $u['role'] === 'storekeeper' ? 'selected' : '' ?>>Кладовщик</option>
                        </select>
                        <button type="submit">Изменить</button>
                    </form>
                </td>
                <td><?= $u['is_active'] ? 'Активен' : 'Заблокирован' ?></td>
                <td>
                    <form method="post" action="users.php" style="display:inline">
                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                        <?php if ($u['is_active']): ?>
                            <input type="hidden" name="action" value="block">
                            <button type="submit">Заблокировать</button>
                        <?php else: ?>
                            <input type="hidden" name="action" value="unblock">
                            <button type="submit">Разблокировать</button>
                        <?php endif; ?>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>

    <h2>Добавить пользователя</h2>
    <form method="post" action="users.php">
        <input type="hidden" name="action" value="add">

        <div class="form-row">
            <label for="login">Логин</label>
            <input type="text" id="login" name="login" required>
        </div>
        <div class="form-row">
            <label for="password">Пароль</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="form-row">
            <label for="role">Роль</label>
            <select id="role" name="role">
                <option value="storekeeper">Кладовщик</option>
                <option value="manager">Менеджер по закупкам</option>
                <option value="admin">Администратор</option>
            </select>
        </div>
        <div class="form-row">
            <button type="submit">Добавить</button>
        </div>
    </form>
</div>

</body>
</html>