<?php
require 'config/db.php';
require 'includes/auth.php';
requireRole(['manager', 'storekeeper', 'admin']);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplierId = (int)($_POST['supplier_id'] ?? 0);
    $locationId = (int)($_POST['location_id'] ?? 0);
    $supplyDate = $_POST['supply_date'] ?? '';
    $note = trim($_POST['note'] ?? '');

    if ($supplierId <= 0 || $locationId <= 0 || $supplyDate === '') {
        $error = 'Заполните обязательные поля';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO supplies (supplier_id, location_id, supply_date, status, note, created_by)
            VALUES (?, ?, ?, 'draft', ?, ?)
        ");
        $stmt->execute([$supplierId, $locationId, $supplyDate, $note ?: null, $_SESSION['user_id']]);

        $newId = $pdo->lastInsertId();
        header('Location: supply_view.php?id=' . $newId);
        exit;
    }
}

$suppliers = $pdo->query("SELECT id, name FROM suppliers WHERE is_active = 1 ORDER BY name")->fetchAll();
$locations = $pdo->query("SELECT id, name, type FROM locations ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Создание поставки</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <div class="top-link">
        <a href="index.php">← К списку поставок</a>
    </div>

    <h1>Создание поставки</h1>

    <?php if ($error): ?>
        <div class="message"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" action="supply_create.php">
        <div class="form-row">
            <label for="supplier_id">Поставщик</label>
            <select id="supplier_id" name="supplier_id" required>
                <option value="">— выберите —</option>
                <?php foreach ($suppliers as $s): ?>
                    <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-row">
            <label for="location_id">Торговая точка</label>
            <select id="location_id" name="location_id" required>
                <option value="">— выберите —</option>
                <?php foreach ($locations as $l): ?>
                    <option value="<?= $l['id'] ?>">
                        <?= htmlspecialchars($l['name']) ?> (<?= $l['type'] === 'warehouse' ? 'склад' : 'магазин' ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-row">
            <label for="supply_date">Дата поставки</label>
            <input type="date" id="supply_date" name="supply_date" value="<?= htmlspecialchars($_POST['supply_date'] ?? date('Y-m-d')) ?>" required>
        </div>

        <div class="form-row">
            <label for="note">Примечание</label>
            <textarea id="note" name="note" rows="3"><?= htmlspecialchars($_POST['note'] ?? '') ?></textarea>
        </div>

        <div class="form-row">
            <button type="submit">Создать</button>
        </div>
    </form>
</div>

</body>
</html>