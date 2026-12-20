<?php
require 'config/db.php';
require 'includes/auth.php';
requireRole(['storekeeper', 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplyId = (int)($_POST['supply_id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';

    $allowed = [
        'draft'      => ['in_transit', 'rejected'],
        'in_transit' => ['accepted', 'rejected'],
    ];

    $stmt = $pdo->prepare("SELECT status FROM supplies WHERE id = ?");
    $stmt->execute([$supplyId]);
    $supply = $stmt->fetch();

    if (!$supply) {
        die('Поставка не найдена');
    }

    $current = $supply['status'];

    if (!isset($allowed[$current]) || !in_array($newStatus, $allowed[$current])) {
        die('Недопустимый переход статуса');
    }

    $stmt = $pdo->prepare("UPDATE supplies SET status = ? WHERE id = ?");
    $stmt->execute([$newStatus, $supplyId]);

    header('Location: supply_view.php?id=' . $supplyId);
    exit;
}

header('Location: index.php');
exit;