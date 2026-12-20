<?php
require 'config/db.php';
require 'includes/auth.php';
requireRole(['manager', 'admin']);

$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$groupBy = $_GET['group_by'] ?? 'supplier';

if (!in_array($groupBy, ['supplier', 'location'])) {
    $groupBy = 'supplier';
}

$column = $groupBy === 'location' ? 'loc.name' : 'sup.name';
$join = $groupBy === 'location'
    ? 'JOIN locations loc ON s.location_id = loc.id'
    : 'JOIN suppliers sup ON s.supplier_id = sup.id';

$sql = "
    SELECT $column AS name, SUM(si.quantity * si.price) AS total
    FROM supplies s
    JOIN supply_items si ON s.id = si.supply_id
    $join
    WHERE s.status = 'accepted'
      AND s.supply_date BETWEEN ? AND ?
    GROUP BY $column
    ORDER BY total DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$dateFrom, $dateTo]);
$rows = $stmt->fetchAll();

$totalAll = 0;
foreach ($rows as $r) {
    $totalAll += $r['total'];
}

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="report.csv"');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Наименование', 'Сумма'], ';');
    foreach ($rows as $r) {
        fputcsv($out, [$r['name'], number_format($r['total'], 2, ',', '')], ';');
    }
    fclose($out);
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Отчёт по поставкам</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <div class="top-link">
        <a href="index.php">← К списку поставок</a>
    </div>

    <h1>Отчёт по принятым поставкам</h1>

    <form method="get" action="report.php" class="filter-form">
        <label for="date_from">С:</label>
        <input type="date" id="date_from" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>">

        <label for="date_to">По:</label>
        <input type="date" id="date_to" name="date_to" value="<?= htmlspecialchars($dateTo) ?>">

        <label for="group_by">Группировка:</label>
        <select id="group_by" name="group_by">
            <option value="supplier" <?= $groupBy === 'supplier' ? 'selected' : '' ?>>По поставщику</option>
            <option value="location" <?= $groupBy === 'location' ? 'selected' : '' ?>>По торговой точке</option>
        </select>

        <button type="submit">Сформировать</button>
        <a href="report.php?date_from=<?= htmlspecialchars($dateFrom) ?>&date_to=<?= htmlspecialchars($dateTo) ?>&group_by=<?= htmlspecialchars($groupBy) ?>&export=csv">Экспорт в CSV</a>
    </form>

    <?php if (empty($rows)): ?>
        <div class="message">За выбранный период принятых поставок нет.</div>
    <?php else: ?>
        <table>
            <tr>
                <th><?= $groupBy === 'location' ? 'Торговая точка' : 'Поставщик' ?></th>
                <th>Сумма</th>
            </tr>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['name']) ?></td>
                    <td><?= number_format($r['total'], 2, ',', ' ') ?></td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <th>Итого</th>
                <th><?= number_format($totalAll, 2, ',', ' ') ?></th>
            </tr>
        </table>
    <?php endif; ?>
</div>

</body>
</html>