<?php
require 'config/db.php';
require 'includes/auth.php';
requireRole(['manager', 'admin']);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $contact = trim($_POST['contact_person'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($name === '') {
            $error = 'Укажите наименование поставщика';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO suppliers (name, contact_person, phone, email, is_active)
                VALUES (?, ?, ?, ?, 1)
            ");
            $stmt->execute([$name, $contact ?: null, $phone ?: null, $email ?: null]);
            $success = 'Поставщик добавлен';
        }
    }

    if ($action === 'archive') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE suppliers SET is_active = 0 WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Поставщик переведён в архив';
    }

    if ($action === 'activate') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE suppliers SET is_active = 1 WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Поставщик восстановлен';
    }
}

$suppliers = $pdo->query("SELECT * FROM suppliers ORDER BY is_active DESC, name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Справочник поставщиков</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <div class="top-link">
        <a href="index.php">← К списку поставок</a>
    </div>

    <h1>Поставщики</h1>

    <?php if ($error): ?>
        <div class="message"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="message"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <table>
        <tr>
            <th>№</th>
            <th>Наименование</th>
            <th>Контактное лицо</th>
            <th>Телефон</th>
            <th>Email</th>
            <th>Статус</th>
            <th></th>
        </tr>
        <?php $n = 1; foreach ($suppliers as $s): ?>
            <tr>
                <td><?= $n++ ?></td>
                <td><?= htmlspecialchars($s['name']) ?></td>
                <td><?= htmlspecialchars($s['contact_person'] ?? '') ?></td>
                <td><?= htmlspecialchars($s['phone'] ?? '') ?></td>
                <td><?= htmlspecialchars($s['email'] ?? '') ?></td>
                <td><?= $s['is_active'] ? 'Активен' : 'В архиве' ?></td>
                <td>
                    <form method="post" action="suppliers.php" style="display:inline">
                        <input type="hidden" name="id" value="<?= $s['id'] ?>">
                        <?php if ($s['is_active']): ?>
                            <input type="hidden" name="action" value="archive">
                            <button type="submit">В архив</button>
                        <?php else: ?>
                            <input type="hidden" name="action" value="activate">
                            <button type="submit">Восстановить</button>
                        <?php endif; ?>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>

    <h2>Добавить поставщика</h2>
    <form method="post" action="suppliers.php">
        <input type="hidden" name="action" value="add">

        <div class="form-row">
            <label for="name">Наименование</label>
            <input type="text" id="name" name="name" required>
        </div>
        <div class="form-row">
            <label for="contact_person">Контактное лицо</label>
            <input type="text" id="contact_person" name="contact_person">
        </div>
        <div class="form-row">
            <label for="phone">Телефон</label>
            <input type="text" id="phone" name="phone">
        </div>
        <div class="form-row">
            <label for="email">Email</label>
            <input type="text" id="email" name="email">
        </div>
        <div class="form-row">
            <button type="submit">Добавить</button>
        </div>
    </form>
</div>

</body>
</html>