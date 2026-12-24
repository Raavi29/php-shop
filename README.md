# Web Development (PHP & MySQL) — e-commerce final project

The course's final project is a full multi-vendor e-commerce platform (storefront
+ admin + vendor panels, dozens of pages). That's a term-long build, so this repo
gives you a **working, tested core** you can run today and grow into the full
thing: database layer, secure auth, products, cart, coupons, orders, a REST API,
and a minimal storefront + admin page.

It runs on **SQLite with zero setup** (no MySQL server needed) and switches to
MySQL with one environment variable — every query uses PDO + prepared
statements, so the code doesn't change.

## Run it

```bash
php -v                     # needs PHP 8+ (PDO sqlite is built in)

php seed.php               # creates data/shop.sqlite with sample data + logins
php -S 127.0.0.1:8000      # start the dev server, then open:
#   http://127.0.0.1:8000/public/index.php    → storefront
#   http://127.0.0.1:8000/admin/products.php  → admin (admin@shop.test / admin123)

# REST API:
curl "http://127.0.0.1:8000/api/index.php?resource=products"
curl "http://127.0.0.1:8000/api/index.php?resource=products&q=charger"
curl -X POST "http://127.0.0.1:8000/api/index.php?resource=orders" \
  -H "X-Api-Token: demo-token" -H "Content-Type: application/json" \
  --data '{"user_id":3,"coupon":"WELCOME10","items":[{"product_id":1,"quantity":2}]}'
```

### Run the tests (no server needed)

```bash
php tests/run_tests.php          # 21 checks, uses an in-memory DB
```

## What's in here

```
web-development-php-mysql/
├── lib/
│   ├── db.php          # PDO connection (SQLite default, MySQL via env vars)
│   ├── auth.php        # register/login — password_hash + password_verify
│   ├── products.php    # list / get / search / create products
│   ├── cart.php        # subtotal + coupon maths (percent & flat, expiry)
│   └── orders.php      # place_order() in a transaction, decrements stock
├── api/index.php       # JSON REST API for products & orders (token auth)
├── public/index.php    # storefront homepage (session cart)
├── admin/products.php  # admin login + add/list products (role-gated)
├── sql/schema_sqlite.sql
├── seed.php            # schema + sample data
└── tests/run_tests.php # headless test runner
```

## The security ideas the brief asks for (and where they live)

- **Hashed passwords** — `auth.php` uses `password_hash()` / `password_verify()`.
  The test proves the stored value is never the plaintext.
- **SQL-injection safety** — every query uses **prepared statements** with bound
  parameters. A test fires `' OR '1'='1` at the login and shows it fails
  harmlessly.
- **Role-based access** — `require_role()` gates the admin panel; the API gates
  writes behind an `X-Api-Token` header (a stand-in for real token auth).
- **Transactions** — `place_order()` wraps the order header, its items, and the
  stock decrement in one transaction. A test orders more than the stock and
  shows the whole order rolls back (no half-written order).
- **Server-side pricing** — the order total is computed from prices *in the
  database*, never from values sent by the client, so a tampered request can't
  change the price.

## From this core to the full platform

The brief's remaining pieces build on these same patterns:

| Brief feature | Build on |
|---|---|
| Product detail + variations | add a `product_variations` table, join in `get_product` |
| Vendor panel | filter `products`/`orders` by `vendor_id` (already a column) |
| Reviews & feedback | tables already in the schema; add CRUD like `products.php` |
| Checkout page | a form that posts the session cart to `place_order()` |
| Reports / CSV export | `SELECT ... GROUP BY` + `fputcsv()` |
| Stripe/Razorpay sandbox | call the gateway's **test mode** before `place_order()` |

Nothing here is submitted anywhere, and the sample data is made up (no real
customer data).
