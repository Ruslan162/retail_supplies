<?php
require 'config/db.php';
require 'includes/auth.php';
requireAuth();

$status = $_GET['status'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

$sql = "
    SELECT s.id, s.supply_date, s.status,
           sup.name AS supplier_name,
           loc.name AS location_name,
           COALESCE(SUM(si.quantity * si.price), 0) AS total
    FROM supplies s
    JOIN suppliers sup ON s.supplier_id = sup.id
    JOIN locations loc ON s.location_id = loc.id
    LEFT JOIN supply_items si ON s.id = si.supply_id
    WHERE 1=1
";
$params = [];

if ($status !== '') {
    $sql .= " AND s.status = ?";
    $params[] = $status;
}
if ($dateFrom !== '') {
    $sql .= " AND s.supply_date >= ?";
    $params[] = $dateFrom;
}
if ($dateTo !== '') {
    $sql .= " AND s.supply_date <= ?";
    $params[] = $dateTo;
}

$sql .= " GROUP BY s.id ORDER BY s.supply_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$supplies = $stmt->fetchAll();

function statusLabel($status) {
    $map = [
        'draft'      => 'Оформлена',
        'in_transit' => 'В пути',
        'accepted'   => 'Принята',
        'rejected'   => 'Отклонена',
    ];
    return $map[$status] ?? $status;
}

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
    <title>Список поставок</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <div class="top-link">
        <span><?= htmlspecialchars($_SESSION['login']) ?> (<?= roleLabel($_SESSION['role']) ?>)</span>
        <a href="index.php">Список поставок</a>

        <?php if (in_array($_SESSION['role'], ['manager', 'admin'])): ?>
            <a href="suppliers.php">Поставщики</a>
            <a href="products.php">Товары</a>
            <a href="locations.php">Торговые точки</a>
            <a href="report.php">Отчёт</a>
        <?php endif; ?>

        <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="users.php">Пользователи</a>
            <a href="backup.php">Резервная копия</a>
        <?php endif; ?>

        <a href="logout.php">Выход</a>
    </div>

    <h1>Список поставок</h1>

    <form method="get" action="index.php" class="filter-form">
        <label for="status">Статус:</label>
        <select id="status" name="status">
            <option value="">Все</option>
            <option value="draft"      <?= $status === 'draft' ? 'selected' : '' ?>>Оформлена</option>
            <option value="in_transit" <?= $status === 'in_transit' ? 'selected' : '' ?>>В пути</option>
            <option value="accepted"   <?= $status === 'accepted' ? 'selected' : '' ?>>Принята</option>
            <option value="rejected"   <?= $status === 'rejected' ? 'selected' : '' ?>>Отклонена</option>
        </select>

        <label for="date_from">С:</label>
        <input type="date" id="date_from" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>">

        <label for="date_to">По:</label>
        <input type="date" id="date_to" name="date_to" value="<?= htmlspecialchars($dateTo) ?>">

        <button type="submit">Применить</button>
        <a href="index.php">Сбросить</a>
    </form>

    <?php if (in_array($_SESSION['role'], ['manager', 'storekeeper', 'admin'])): ?>
        <p><a href="supply_create.php">Создать поставку</a></p>
    <?php endif; ?>

    <?php if (empty($supplies)): ?>
        <div class="message">Поставки не найдены.</div>
    <?php else: ?>
        <table>
            <tr>
                <th>№</th>
                <th>Дата</th>
                <th>Поставщик</th>
                <th>Торговая точка</th>
                <th>Статус</th>
                <th>Сумма</th>
                <th></th>
            </tr>
            <?php foreach ($supplies as $s): ?>
                <tr>
                    <td><?= $s['id'] ?></td>
                    <td><?= htmlspecialchars($s['supply_date']) ?></td>
                    <td><?= htmlspecialchars($s['supplier_name']) ?></td>
                    <td><?= htmlspecialchars($s['location_name']) ?></td>
                    <td><?= statusLabel($s['status']) ?></td>
                    <td><?= number_format($s['total'], 2, ',', ' ') ?></td>
                    <td><a href="supply_view.php?id=<?= $s['id'] ?>">Открыть</a></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

</body>
</html>