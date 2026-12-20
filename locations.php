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
        $address = trim($_POST['address'] ?? '');
        $type = $_POST['type'] ?? 'shop';

        if ($name === '') {
            $error = 'Укажите наименование точки';
        } elseif (!in_array($type, ['shop', 'warehouse'])) {
            $error = 'Недопустимый тип точки';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO locations (name, address, type)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$name, $address ?: null, $type]);
            $success = 'Торговая точка добавлена';
        }
    }
}

$locations = $pdo->query("SELECT * FROM locations ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Торговые точки</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <div class="top-link">
        <a href="index.php">← К списку поставок</a>
    </div>

    <h1>Торговые точки и склады</h1>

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
            <th>Адрес</th>
            <th>Тип</th>
        </tr>
        <?php $n = 1; foreach ($locations as $l): ?>
            <tr>
                <td><?= $n++ ?></td>
                <td><?= htmlspecialchars($l['name']) ?></td>
                <td><?= htmlspecialchars($l['address'] ?? '') ?></td>
                <td><?= $l['type'] === 'warehouse' ? 'Склад' : 'Магазин' ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <h2>Добавить точку</h2>
    <form method="post" action="locations.php">
        <input type="hidden" name="action" value="add">

        <div class="form-row">
            <label for="name">Наименование</label>
            <input type="text" id="name" name="name" required>
        </div>
        <div class="form-row">
            <label for="address">Адрес</label>
            <input type="text" id="address" name="address">
        </div>
        <div class="form-row">
            <label for="type">Тип</label>
            <select id="type" name="type">
                <option value="shop">Магазин</option>
                <option value="warehouse">Распределительный склад</option>
            </select>
        </div>
        <div class="form-row">
            <button type="submit">Добавить</button>
        </div>
    </form>
</div>

</body>
</html>