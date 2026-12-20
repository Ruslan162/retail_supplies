<?php
require 'config/db.php';
require 'includes/auth.php';
requireRole(['manager', 'storekeeper', 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplyId = (int)($_POST['supply_id'] ?? 0);
    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity = (float)($_POST['quantity'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);

    if ($supplyId <= 0 || $productId <= 0 || $quantity <= 0 || $price <= 0) {
        die('Некорректные данные: количество и цена должны быть положительными');
    }

    $stmt = $pdo->prepare("SELECT status FROM supplies WHERE id = ?");
    $stmt->execute([$supplyId]);
    $supply = $stmt->fetch();

    if (!$supply || !in_array($supply['status'], ['draft', 'in_transit'])) {
        die('Поставка не найдена или её статус не позволяет добавлять строки');
    }

    $stmt = $pdo->prepare("
        INSERT INTO supply_items (supply_id, product_id, quantity, price)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$supplyId, $productId, $quantity, $price]);

    header('Location: supply_view.php?id=' . $supplyId);
    exit;
}

header('Location: index.php');
exit;