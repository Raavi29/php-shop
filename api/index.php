<?php
/**
 * REST API for products and orders (JSON).
 * Routes (served under /api/):
 *   GET  /api/index.php?resource=products          → list products
 *   GET  /api/index.php?resource=products&id=1      → one product
 *   GET  /api/index.php?resource=products&q=usb     → search
 *   POST /api/index.php?resource=orders             → place an order
 *        body: {"user_id":3,"coupon":"WELCOME10","items":[{"product_id":1,"quantity":2}]}
 *
 * Token auth: write requests must send header  X-Api-Token: <token>  matching
 * the API_TOKEN env var (a stand-in for the brief's "token-based auth").
 */
declare(strict_types=1);
header('Content-Type: application/json');
require_once __DIR__ . '/../lib/products.php';
require_once __DIR__ . '/../lib/orders.php';

function respond($data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

$method   = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$resource = $_GET['resource'] ?? 'products';

try {
    if ($resource === 'products' && $method === 'GET') {
        if (isset($_GET['id'])) {
            $p = get_product((int) $_GET['id']);
            $p ? respond($p) : respond(['error' => 'not found'], 404);
        }
        if (isset($_GET['q'])) {
            respond(search_products((string) $_GET['q']));
        }
        respond(all_products());
    }

    if ($resource === 'orders' && $method === 'POST') {
        $token = $_SERVER['HTTP_X_API_TOKEN'] ?? '';
        if ($token !== (getenv('API_TOKEN') ?: 'demo-token')) {
            respond(['error' => 'unauthorized'], 401);
        }
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        if (empty($body['user_id']) || empty($body['items'])) {
            respond(['error' => 'user_id and items are required'], 400);
        }
        $cart = array_map(fn($i) => [
            'product_id' => (int) $i['product_id'],
            'quantity'   => (int) $i['quantity'],
        ], $body['items']);
        $orderId = place_order((int) $body['user_id'], $cart, $body['coupon'] ?? null);
        respond(['order_id' => $orderId, 'status' => 'Pending'], 201);
    }

    respond(['error' => 'unknown route'], 404);
} catch (InvalidArgumentException $e) {
    respond(['error' => $e->getMessage()], 400);
} catch (RuntimeException $e) {
    respond(['error' => $e->getMessage()], 409);   // e.g. out of stock
}
