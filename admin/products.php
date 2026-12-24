<?php
/**
 * Admin: list products and add a new one. Access is role-gated: you must be
 * logged in as an admin. For the demo, log in by posting email+password; a
 * real deployment would use a login page that sets $_SESSION['user'].
 */
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/products.php';

// Simple inline login for the demo.
if (($_POST['action'] ?? '') === 'login') {
    $user = login($_POST['email'] ?? '', $_POST['password'] ?? '');
    if ($user && require_role($user, 'admin')) {
        $_SESSION['user'] = $user;
    } else {
        $error = 'Invalid admin credentials';
    }
}
if (($_GET['logout'] ?? '') === '1') {
    session_destroy();
    header('Location: products.php');
    exit;
}
$user = $_SESSION['user'] ?? null;

// Add a product (admin only).
if ($user && require_role($user, 'admin') && ($_POST['action'] ?? '') === 'add') {
    create_product(1, $_POST['name'], $_POST['description'] ?? '',
        (float) $_POST['price'], (int) $_POST['stock'], (int) ($_POST['category_id'] ?: 1));
    header('Location: products.php');
    exit;
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8">
<title>Admin — products</title>
<style>body{font-family:system-ui,sans-serif;max-width:800px;margin:2rem auto;padding:0 1rem}
input,textarea{display:block;width:100%;margin:.3rem 0;padding:.4rem}table{width:100%;border-collapse:collapse}
td,th{border:1px solid #ddd;padding:.4rem;text-align:left}</style></head><body>
<h1>Admin · Products</h1>
<?php if (!$user || !require_role($user, 'admin')): ?>
  <?php if (!empty($error)): ?><p style="color:#c00"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <form method="post">
    <input type="hidden" name="action" value="login">
    <input name="email" placeholder="admin@shop.test" required>
    <input name="password" type="password" placeholder="password" required>
    <button>Log in</button>
  </form>
<?php else: ?>
  <p>Logged in as <?= htmlspecialchars($user['name']) ?> · <a href="?logout=1">log out</a></p>
  <h2>Add product</h2>
  <form method="post">
    <input type="hidden" name="action" value="add">
    <input name="name" placeholder="Product name" required>
    <textarea name="description" placeholder="Description"></textarea>
    <input name="price" type="number" step="0.01" placeholder="Price" required>
    <input name="stock" type="number" placeholder="Stock" required>
    <input name="category_id" type="number" placeholder="Category id (1)">
    <button>Add</button>
  </form>
  <h2>All products</h2>
  <table><tr><th>ID</th><th>Name</th><th>Price</th><th>Stock</th></tr>
  <?php foreach (all_products() as $p): ?>
    <tr><td><?= (int) $p['id'] ?></td><td><?= htmlspecialchars($p['name']) ?></td>
    <td>₹<?= number_format((float) $p['price'], 2) ?></td><td><?= (int) $p['stock'] ?></td></tr>
  <?php endforeach; ?>
  </table>
<?php endif; ?>
</body></html>
