<?php
require 'config/db.php';
require 'includes/auth.php';
requireAuth();

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT s.*, sup.name AS supplier_name, loc.name AS location_name
    FROM supplies s
    JOIN suppliers sup ON s.supplier_id = sup.id
    JOIN locations loc ON s.location_id = loc.id
    WHERE s.id = ?
");
$stmt->execute([$id]);
$supply = $stmt->fetch();

if (!$supply) {
    die('Поставка не найдена');
}

$stmt = $pdo->prepare("
    SELECT si.id, si.quantity, si.price, p.name AS product_name, p.unit
    FROM supply_items si
    JOIN products p ON si.product_id = p.id
    WHERE si.supply_id = ?
    ORDER BY si.id
");
$stmt->execute([$id]);
$items = $stmt->fetchAll();

$total = 0;
foreach ($items as $item) {
    $total += $item['quantity'] * $item['price'];
}

function statusLabel($status) {
    $map = [
        'draft'      => 'Оформлена',
        'in_transit' => 'В пути',
        'accepted'   => 'Принята',
        'rejected'   => 'Отклонена',
    ];
    return $map[$status] ?? $status;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Поставка №<?= $supply['id'] ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <div class="top-link">
        <a href="index.php">← К списку поставок</a>
    </div>

    <h1>Поставка №<?= $supply['id'] ?></h1>

    <table>
        <tr><th>Дата</th><td><?= htmlspecialchars($supply['supply_date']) ?></td></tr>
        <tr><th>Поставщик</th><td><?= htmlspecialchars($supply['supplier_name']) ?></td></tr>
        <tr><th>Торговая точка</th><td><?= htmlspecialchars($supply['location_name']) ?></td></tr>
        <tr><th>Статус</th><td><?= statusLabel($supply['status']) ?></td></tr>
        <tr><th>Примечание</th><td><?= htmlspecialchars($supply['note'] ?? '') ?></td></tr>
        <tr><th>Итоговая сумма</th><td><?= number_format($total, 2, ',', ' ') ?></td></tr>
    </table>

    <h2>Строки поставки</h2>

    <?php if (empty($items)): ?>
        <div class="message">Строк пока нет.</div>
    <?php else: ?>
        <table>
            <tr>
                <th>№</th>
                <th>Товар</th>
                <th>Ед.</th>
                <th>Количество</th>
                <th>Цена</th>
                <th>Сумма</th>
            </tr>
            <?php $n = 1; foreach ($items as $item): ?>
                <tr>
                    <td><?= $n++ ?></td>
                    <td><?= htmlspecialchars($item['product_name']) ?></td>
                    <td><?= htmlspecialchars($item['unit']) ?></td>
                    <td><?= number_format($item['quantity'], 2, ',', ' ') ?></td>
                    <td><?= number_format($item['price'], 2, ',', ' ') ?></td>
                    <td><?= number_format($item['quantity'] * $item['price'], 2, ',', ' ') ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <?php if (in_array($_SESSION['role'], ['manager', 'storekeeper', 'admin']) && in_array($supply['status'], ['draft', 'in_transit'])): ?>
        <h2>Добавить строку</h2>
        <form method="post" action="supply_item_add.php">
            <input type="hidden" name="supply_id" value="<?= $supply['id'] ?>">

            <div class="form-row">
                <label for="product_id">Товар</label>
                <select id="product_id" name="product_id" required>
                    <option value="">— выберите —</option>
                    <?php
                    $prods = $pdo->query("SELECT id, name, unit FROM products WHERE is_active = 1 ORDER BY name")->fetchAll();
                    foreach ($prods as $p):
                    ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?> (<?= htmlspecialchars($p['unit']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <label for="quantity">Количество</label>
                <input type="number" id="quantity" name="quantity" step="0.01" min="0.01" required>
            </div>

            <div class="form-row">
                <label for="price">Цена за единицу</label>
                <input type="number" id="price" name="price" step="0.01" min="0.01" required>
            </div>

            <div class="form-row">
                <button type="submit">Добавить</button>
            </div>
        </form>
    <?php endif; ?>

    <?php if (in_array($_SESSION['role'], ['storekeeper', 'admin']) && in_array($supply['status'], ['draft', 'in_transit'])): ?>
        <h2>Изменить статус</h2>
        <form method="post" action="supply_status.php">
            <input type="hidden" name="supply_id" value="<?= $supply['id'] ?>">

            <div class="form-row">
                <label for="status">Новый статус</label>
                <select id="status" name="status" required>
                    <option value="">— выберите —</option>
                    <?php if ($supply['status'] === 'draft'): ?>
                        <option value="in_transit">В пути</option>
                        <option value="rejected">Отклонена</option>
                    <?php elseif ($supply['status'] === 'in_transit'): ?>
                        <option value="accepted">Принята</option>
                        <option value="rejected">Отклонена</option>
                    <?php endif; ?>
                </select>
            </div>

            <div class="form-row">
                <button type="submit">Изменить статус</button>
            </div>
        </form>
    <?php endif; ?>
</div>

</body>
</html>