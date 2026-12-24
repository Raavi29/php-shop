<?php
/** Product queries + create (used by the storefront, API and admin panel). */
declare(strict_types=1);
require_once __DIR__ . '/db.php';

function all_products(?int $categoryId = null): array
{
    if ($categoryId !== null) {
        $stmt = db()->prepare(
            'SELECT * FROM products WHERE category_id = ? ORDER BY created_at DESC');
        $stmt->execute([$categoryId]);
        return $stmt->fetchAll();
    }
    return db()->query('SELECT * FROM products ORDER BY created_at DESC')->fetchAll();
}

function get_product(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** Case-insensitive name/description search with an optional max price. */
function search_products(string $term, ?float $maxPrice = null): array
{
    $sql = 'SELECT * FROM products WHERE (LOWER(name) LIKE ? OR LOWER(description) LIKE ?)';
    $args = ['%' . strtolower($term) . '%', '%' . strtolower($term) . '%'];
    if ($maxPrice !== null) {
        $sql .= ' AND price <= ?';
        $args[] = $maxPrice;
    }
    $sql .= ' ORDER BY price ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute($args);
    return $stmt->fetchAll();
}

function create_product(int $vendorId, string $name, string $description,
                        float $price, int $stock, int $categoryId): int
{
    if ($name === '' || $price < 0 || $stock < 0) {
        throw new InvalidArgumentException('name required, price/stock must be >= 0');
    }
    $stmt = db()->prepare(
        'INSERT INTO products (vendor_id, name, description, price, stock, category_id)
         VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$vendorId, $name, $description, $price, $stock, $categoryId]);
    return (int) db()->lastInsertId();
}
