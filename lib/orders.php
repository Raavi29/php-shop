<?php
/**
 * Order placement. Wraps everything in a transaction so an order and its items
 * either all save together or not at all, and decrements stock atomically.
 * Throws RuntimeException if any product is out of stock.
 */
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/cart.php';

function place_order(int $userId, array $cart, ?string $couponCode = null): int
{
    if (empty($cart)) {
        throw new InvalidArgumentException('cart is empty');
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // 1. Verify stock and compute the authoritative subtotal from the DB
        //    (never trust a price sent by the client).
        $subtotal = 0.0;
        $priced   = [];
        $getProd  = $pdo->prepare('SELECT id, price, stock FROM products WHERE id = ?');
        foreach ($cart as $item) {
            $getProd->execute([(int) $item['product_id']]);
            $p = $getProd->fetch();
            if (!$p) {
                throw new RuntimeException("product {$item['product_id']} not found");
            }
            $qty = (int) $item['quantity'];
            if ($qty < 1 || $qty > (int) $p['stock']) {
                throw new RuntimeException("insufficient stock for product {$p['id']}");
            }
            $subtotal += (float) $p['price'] * $qty;
            $priced[] = ['id' => (int) $p['id'], 'price' => (float) $p['price'], 'qty' => $qty];
        }
        $subtotal = round($subtotal, 2);
        $total = $couponCode ? apply_coupon($subtotal, $couponCode) : $subtotal;

        // 2. Create the order header.
        $ins = $pdo->prepare(
            'INSERT INTO orders (user_id, total_amount, status) VALUES (?, ?, ?)');
        $ins->execute([$userId, $total, 'Pending']);
        $orderId = (int) $pdo->lastInsertId();

        // 3. Insert items and decrement stock.
        $insItem = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)');
        $decStock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
        foreach ($priced as $p) {
            $insItem->execute([$orderId, $p['id'], $p['qty'], $p['price']]);
            $decStock->execute([$p['qty'], $p['id']]);
        }

        $pdo->commit();
        return $orderId;
    } catch (Throwable $e) {
        $pdo->rollBack();       // undo the whole order on any failure
        throw $e;
    }
}

function set_order_status(int $orderId, string $status): void
{
    $allowed = ['Pending', 'Processing', 'Shipped', 'Delivered'];
    if (!in_array($status, $allowed, true)) {
        throw new InvalidArgumentException('invalid status');
    }
    $stmt = db()->prepare('UPDATE orders SET status = ? WHERE id = ?');
    $stmt->execute([$status, $orderId]);
}
