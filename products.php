<?php
require 'config/db.php';
require 'includes/auth.php';
requireRole(['manager', 'admin']);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $sku = trim($_POST['sku'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $unit = trim($_POST['unit'] ?? '');
        $category = trim($_POST['category'] ?? '');

        if ($sku === '' || $name === '' || $unit === '') {
            $error = 'Заполните артикул, наименование и единицу измерения';
        } else {
            $stmt = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
            $stmt->execute([$sku]);
            if ($stmt->fetch()) {
                $error = 'Товар с таким артикулом уже существует';
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO products (sku, name, unit, category, is_active)
                    VALUES (?, ?, ?, ?, 1)
                ");
                $stmt->execute([$sku, $name, $unit, $category ?: null]);
                $success = 'Товар добавлен';
            }
        }
    }

    if ($action === 'archive') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE products SET is_active = 0 WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Товар переведён в архив';
    }

    if ($action === 'activate') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE products SET is_active = 1 WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Товар восстановлен';
    }
}

$products = $pdo->query("SELECT * FROM products ORDER BY is_active DESC, name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Справочник товаров</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <div class="top-link">
        <a href="index.php">← К списку поставок</a>
    </div>

    <h1>Товары</h1>

    <?php if ($error): ?>
        <div class="message"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="message"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <table>
        <tr>
            <th>№</th>
            <th>Артикул</th>
            <th>Наименование</th>
            <th>Ед.</th>
            <th>Категория</th>
            <th>Статус</th>
            <th></th>
        </tr>
        <?php $n = 1; foreach ($products as $p): ?>
            <tr>
                <td><?= $n++ ?></td>
                <td><?= htmlspecialchars($p['sku']) ?></td>
                <td><?= htmlspecialchars($p['name']) ?></td>
                <td><?= htmlspecialchars($p['unit']) ?></td>
                <td><?= htmlspecialchars($p['category'] ?? '') ?></td>
                <td><?= $p['is_active'] ? 'Активен' : 'В архиве' ?></td>
                <td>
                    <form method="post" action="products.php" style="display:inline">
                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                        <?php if ($p['is_active']): ?>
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

    <h2>Добавить товар</h2>
    <form method="post" action="products.php">
        <input type="hidden" name="action" value="add">

        <div class="form-row">
            <label for="sku">Артикул</label>
            <input type="text" id="sku" name="sku" required>
        </div>
        <div class="form-row">
            <label for="name">Наименование</label>
            <input type="text" id="name" name="name" required>
        </div>
        <div class="form-row">
            <label for="unit">Единица измерения</label>
            <input type="text" id="unit" name="unit" value="шт." required>
        </div>
        <div class="form-row">
            <label for="category">Категория</label>
            <input type="text" id="category" name="category">
        </div>
        <div class="form-row">
            <button type="submit">Добавить</button>
        </div>
    </form>
</div>

</body>
</html>