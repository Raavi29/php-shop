<?php
/**
 * Headless tests for the e-commerce core. No web server needed:
 *   php tests/run_tests.php
 * Uses an in-memory SQLite DB so each run is clean.
 */
declare(strict_types=1);
putenv('DB_DRIVER=sqlite');
putenv('DB_PATH=:memory:');

require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/products.php';
require_once __DIR__ . '/../lib/cart.php';
require_once __DIR__ . '/../lib/orders.php';

db()->exec(file_get_contents(__DIR__ . '/../sql/schema_sqlite.sql'));

$passed = 0; $failed = 0;
function check(string $name, bool $cond): void {
    global $passed, $failed;
    if ($cond) { $passed++; echo "PASS $name\n"; }
    else       { $failed++; echo "FAIL $name\n"; }
}

// --- auth ---
$uid = register_user('Asha', 'asha@test.com', 'secret1');
check('register returns an id', $uid > 0);
check('login with right password succeeds', login('asha@test.com', 'secret1') !== null);
check('login with wrong password fails', login('asha@test.com', 'nope') === null);
check('password is hashed, not stored plaintext',
    db()->query("SELECT password FROM users WHERE id=$uid")->fetchColumn() !== 'secret1');
$caught = false;
try { register_user('X', 'bad-email', '123'); } catch (InvalidArgumentException $e) { $caught = true; }
check('register rejects bad email / short password', $caught);

// --- SQL injection safety (prepared statements) ---
check('malicious email string cannot break out of the query',
    login("' OR '1'='1", 'x') === null);
check('users table still intact after injection attempt',
    (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn() === 1);

// --- products ---
db()->exec("INSERT INTO categories (name) VALUES ('Electronics')");
db()->prepare('INSERT INTO vendors (user_id, name) VALUES (?, ?)')->execute([$uid, 'Test Vendor']);
$p1 = create_product(1, 'Earbuds', 'bt', 2000.0, 5, 1);
$p2 = create_product(1, 'Charger', 'usb-c', 1000.0, 2, 1);
check('products created', count(all_products()) === 2);
check('search finds by name', count(search_products('ear')) === 1);
check('search maxPrice filter works', count(search_products('', 1500.0)) === 1);

// --- cart + coupons ---
$cart = [['product_id' => $p1, 'price' => 2000.0, 'quantity' => 2],
         ['product_id' => $p2, 'price' => 1000.0, 'quantity' => 1]];
check('subtotal = 2*2000 + 1000 = 5000', cart_subtotal($cart) === 5000.0);
db()->exec("INSERT INTO coupons (code, discount_type, value, expiry) VALUES ('TEN','percent',10,'2099-01-01')");
db()->exec("INSERT INTO coupons (code, discount_type, value, expiry) VALUES ('FLAT','flat',500,'2099-01-01')");
db()->exec("INSERT INTO coupons (code, discount_type, value, expiry) VALUES ('OLD','percent',50,'2000-01-01')");
check('percent coupon: 5000 -> 4500', apply_coupon(5000.0, 'TEN') === 4500.0);
check('flat coupon: 5000 -> 4500', apply_coupon(5000.0, 'FLAT') === 4500.0);
check('expired coupon is ignored', apply_coupon(5000.0, 'OLD') === 5000.0);
check('unknown coupon is ignored', apply_coupon(5000.0, 'NOPE') === 5000.0);

// --- orders (transaction + stock) ---
$orderId = place_order($uid, $cart, 'TEN');
check('order placed', $orderId > 0);
check('order total = 4500 (coupon applied, priced from DB)',
    (float) db()->query("SELECT total_amount FROM orders WHERE id=$orderId")->fetchColumn() === 4500.0);
check('stock decremented for p1 (5 -> 3)',
    (int) get_product($p1)['stock'] === 3);
check('order has 2 line items',
    (int) db()->query("SELECT COUNT(*) FROM order_items WHERE order_id=$orderId")->fetchColumn() === 2);

// out-of-stock rolls the whole order back
$before = (int) db()->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$caught = false;
try {
    place_order($uid, [['product_id' => $p2, 'price' => 1000.0, 'quantity' => 99]]);
} catch (RuntimeException $e) { $caught = true; }
check('over-stock order throws', $caught);
check('failed order left no new order row (rollback)',
    (int) db()->query('SELECT COUNT(*) FROM orders')->fetchColumn() === $before);

echo "\n$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
