<?php
/**
 * Create the schema and insert sample data.
 * Run once:  php seed.php         (creates data/shop.sqlite)
 * The admin login is printed at the end.
 */
declare(strict_types=1);
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/products.php';

$pdo = db();
$pdo->exec(file_get_contents(__DIR__ . '/sql/schema_sqlite.sql'));

// Only seed once.
$count = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
if ($count > 0) {
    echo "Already seeded ($count products). Delete data/shop.sqlite to reseed.\n";
    return;
}

// Users: one admin, one vendor owner, one customer.
$adminId    = register_user('Site Admin', 'admin@shop.test', 'admin123', 'admin');
$vendorUser = register_user('Vendor One', 'vendor@shop.test', 'vendor123', 'vendor');
register_user('Asha Customer', 'asha@shop.test', 'asha123', 'customer');

$pdo->prepare('INSERT INTO vendors (user_id, name) VALUES (?, ?)')
    ->execute([$vendorUser, 'Gadget Corner']);
$vendorId = (int) $pdo->lastInsertId();

foreach (['Electronics', 'Books'] as $c) {
    $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$c]);
}

create_product($vendorId, 'Wireless Earbuds', 'Bluetooth 5.3, 30h battery', 1999.00, 50, 1);
create_product($vendorId, 'USB-C Charger',    '65W GaN fast charger',       1299.00, 100, 1);
create_product($vendorId, 'SQL Cookbook',     'Recipes for everyday SQL',    499.00, 30, 2);

$pdo->prepare('INSERT INTO coupons (code, discount_type, value, expiry) VALUES (?, ?, ?, ?)')
    ->execute(['WELCOME10', 'percent', 10, '2027-12-31']);
$pdo->prepare('INSERT INTO coupons (code, discount_type, value, expiry) VALUES (?, ?, ?, ?)')
    ->execute(['FLAT200', 'flat', 200, '2027-12-31']);

echo "Seeded. Admin login: admin@shop.test / admin123\n";
