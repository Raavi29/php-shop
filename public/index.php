<?php
/** Storefront homepage: lists products from the database (session cart). */
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../lib/products.php';

// Add to cart via ?add=<product_id>
if (isset($_GET['add'])) {
    $id = (int) $_GET['add'];
    $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + 1;
    header('Location: index.php');
    exit;
}
$products  = all_products();
$cartCount = array_sum($_SESSION['cart'] ?? []);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ShopHub — storefront</title>
  <style>
    body{font-family:system-ui,sans-serif;max-width:900px;margin:2rem auto;padding:0 1rem}
    .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:1rem}
    .card{border:1px solid #ddd;border-radius:8px;padding:1rem}
    .price{font-weight:700;color:#0a7}
    header{display:flex;justify-content:space-between;align-items:center}
    a.btn{display:inline-block;margin-top:.5rem;padding:.4rem .8rem;background:#0a7;color:#fff;border-radius:6px;text-decoration:none}
  </style>
</head>
<body>
  <header>
    <h1>ShopHub</h1>
    <div>🛒 Cart: <strong><?= $cartCount ?></strong> item(s)</div>
  </header>
  <p>Everything on this page comes from the database (run <code>php seed.php</code> first).</p>
  <div class="grid">
    <?php foreach ($products as $p): ?>
      <div class="card">
        <h3><?= htmlspecialchars($p['name']) ?></h3>
        <p><?= htmlspecialchars((string) $p['description']) ?></p>
        <p class="price">₹<?= number_format((float) $p['price'], 2) ?></p>
        <p>In stock: <?= (int) $p['stock'] ?></p>
        <a class="btn" href="?add=<?= (int) $p['id'] ?>">Add to cart</a>
      </div>
    <?php endforeach; ?>
  </div>
</body>
</html>
