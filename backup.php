<?php
require 'config/db.php';
require 'includes/auth.php';
requireRole(['admin']);

if (($_GET['action'] ?? '') === 'download') {
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="retail_supplies_backup_' . date('Y-m-d_H-i') . '.sql"');

    echo "-- Резервная копия базы retail_supplies\n";
    echo "-- Дата: " . date('Y-m-d H:i:s') . "\n\n";

    foreach ($tables as $table) {
        $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
        echo "DROP TABLE IF EXISTS `$table`;\n";
        echo $create['Create Table'] . ";\n\n";

        $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll();
        if (!empty($rows)) {
            $cols = array_keys($rows[0]);
            $colsSql = '`' . implode('`, `', $cols) . '`';

            foreach ($rows as $row) {
                $values = [];
                foreach ($row as $val) {
                    if ($val === null) {
                        $values[] = 'NULL';
                    } else {
                        $values[] = $pdo->quote($val);
                    }
                }
                echo "INSERT INTO `$table` ($colsSql) VALUES (" . implode(', ', $values) . ");\n";
            }
            echo "\n";
        }
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Резервное копирование</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <div class="top-link">
        <a href="index.php">← К списку поставок</a>
    </div>

    <h1>Резервное копирование базы данных</h1>

    <p>Нажмите кнопку ниже, чтобы скачать SQL-файл со структурой и данными всех таблиц.</p>

    <p><a href="backup.php?action=download">Скачать резервную копию</a></p>
</div>

</body>
</html>