<?php

if ($argc !== 3) {
    fwrite(STDERR, "Usage: export_catalog.php DATABASE OUTPUT\n");
    exit(2);
}

$pdo = new PDO('sqlite:'.$argv[1]);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$materials = $pdo->query('SELECT id, name, category, price, unit, is_active FROM materials ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$products = $pdo->query('SELECT id, name, price, stock_quantity, is_active FROM products ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
foreach ($materials as &$item) {
    $item['id'] = (int) $item['id'];
    $item['price'] = (float) $item['price'];
    $item['is_active'] = (bool) $item['is_active'];
}
foreach ($products as &$item) {
    $item['id'] = (int) $item['id'];
    $item['price'] = (float) $item['price'];
    $item['stock_quantity'] = (float) $item['stock_quantity'];
    $item['is_active'] = (bool) $item['is_active'];
}
file_put_contents($argv[2], json_encode(['materials' => $materials, 'products' => $products], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
