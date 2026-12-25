# Store Order & Inventory Mini-System

Laravel 12 retail billing and inventory application for recording customer orders across multiple counters while keeping product stock synchronized.

## Quick Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configure your database in `.env` (supports SQL Server `sqlsrv`, MySQL, or SQLite) and set queue/inventory options if needed:

```env
QUEUE_CONNECTION=database
LOW_STOCK_THRESHOLD=10
```

Run migrations, seed sample data (10 customers and 10 products including low-stock items), and start the app + queue worker:

```bash
php artisan migrate --seed
php artisan serve
php artisan queue:work
```

Open `http://127.0.0.1:8000` (or `/billing`) for the billing counter UI.

## Running Tests

```bash
php artisan test
```

> **Windows note:** `phpunit.xml` uses SQLite (`:memory:`). If `pdo_sqlite` is disabled in `php.ini`, run:
> `php -d extension=pdo_sqlite vendor/bin/phpunit --testdox`

## API Endpoints

| Method | Endpoint | Purpose |
| --- | --- | --- |
| `POST` | `/api/orders` | Create order, validate & deduct stock, dispatch confirmation job (`201` / `422`) |
| `GET` | `/api/customers/orders?email=...` | Paginated customer order history by email (`200` / `404`) |
| `GET` | `/api/customers/lookup?email=...` | Lookup existing customer by email for UI auto-fill (`200` / `404`) |
| `GET` | `/api/products/low-stock?threshold=...` | Products below threshold (defaults to `config('inventory.low_stock_threshold')`) |

**Sample `POST /api/orders` payload:**

```json
{
  "customer": { "name": "Thomas", "email": "thomas@example.com" },
  "items": [
    { "product_id": 1, "quantity": 2 },
    { "product_id": 2, "quantity": 5 }
  ]
}
```

## Assumptions & Ambiguity Decisions

1. **Multi-Counter Stock Concurrency**: `OrderService::createOrder()` wraps order creation in `DB::transaction(..., 3)` and locks product rows in ascending `id` order via `Product::lockByIdsForUpdate()` (`lockForUpdate()`) to prevent deadlocks and overselling across simultaneous billing counters.
2. **Pricing & Tax Snapshots**: `order_items` stores `unit_price` and `tax_percentage` at purchase time so later catalog edits never change historical orders.
3. **Exclusive Tax & Per-Line Rounding**: Product prices are tax-exclusive. Each line computes `line_subtotal = round(unit_price * quantity, 2)`, `tax_amount = round(line_subtotal * tax_percentage / 100, 2)`, and `line_total = round(line_subtotal + tax_amount, 2)`; order totals sum the rounded line values. Frontend JS mirrors per-line rounding so UI previews match API totals.
4. **Duplicate Product Lines**: The API enforces `distinct` on `items.*.product_id` (`422` on duplicates), while the billing UI disables already-selected products in other rows so quantities are combined on a single line.
5. **Customer Email Lookup & Reuse**: Emails are normalized (`Customer::normalizeEmail()`). Existing emails reuse the stored customer via `Customer::firstOrCreateByEmail()` without overwriting their saved name (matching the wireframe's auto-fill flow).
6. **Low-Stock Threshold Boundary**: Uses strict `< threshold` (`Product::scopeLowStock()`), defaulting to `LOW_STOCK_THRESHOLD` (`10`) in `config/inventory.php` and overridable via `?threshold=`.
7. **Cash Payment & Email Delivery Scope**: Cash given, shortfall validation, balance due, and cash denomination breakdown are handled in the counter UI rather than stored on `orders`. Order confirmation emails are simulated by the queued `SendOrderConfirmation` job writing to `storage/logs/laravel.log`.

## Prompt Log

See [`/prompts/prompts.md`](./prompts/prompts.md).
