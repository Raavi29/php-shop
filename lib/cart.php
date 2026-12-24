<?php
/**
 * Cart + coupon maths. Pure functions over a cart array so they are easy to
 * test. A cart is [ ['product_id'=>int, 'price'=>float, 'quantity'=>int], ... ].
 */
declare(strict_types=1);
require_once __DIR__ . '/db.php';

function cart_subtotal(array $cart): float
{
    $total = 0.0;
    foreach ($cart as $item) {
        $total += ((float) $item['price']) * ((int) $item['quantity']);
    }
    return round($total, 2);
}

/**
 * Apply a coupon to a subtotal. Looks the code up, checks expiry, and returns
 * the discounted total (never below zero). Unknown/expired codes change nothing.
 */
function apply_coupon(float $subtotal, string $code, ?string $today = null): float
{
    $today = $today ?? date('Y-m-d');
    $stmt = db()->prepare('SELECT * FROM coupons WHERE code = ?');
    $stmt->execute([strtoupper(trim($code))]);
    $coupon = $stmt->fetch();
    if (!$coupon) {
        return $subtotal;
    }
    if (!empty($coupon['expiry']) && $coupon['expiry'] < $today) {
        return $subtotal;                       // expired
    }
    if ($coupon['discount_type'] === 'percent') {
        $discount = $subtotal * ((float) $coupon['value'] / 100.0);
    } else {                                    // 'flat'
        $discount = (float) $coupon['value'];
    }
    return round(max(0.0, $subtotal - $discount), 2);
}
