# Store Order & Inventory Mini-System

A Laravel 12 retail billing and inventory mini-system that records customer orders across multiple billing counters while keeping product stock synchronized, computes itemized tax and totals, alerts on low stock, and dispatches a queued order-confirmation job.

---

## Tech Stack

- **PHP** `^8.2`
- **Laravel** `^12.0`
- **Database**: SQL Server (`sqlsrv`) / MySQL / SQLite (tests configured for SQLite `:memory:`)
- **Queue**: `database` driver (`jobs` table)
- **Frontend**: Blade + Bootstrap 5 + Vanilla JS (`public/css/billing.css`, `public/js/billing.js`)
- **Testing**: PHPUnit `^11.5`

---

## Setup Instructions

1. **Install PHP dependencies**
   ```bash
   composer install
   ```

2. **Environment configuration**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Configure your database connection in `.env` and optionally adjust the default low-stock threshold:
   ```env
   LOW_STOCK_THRESHOLD=10
   QUEUE_CONNECTION=database
   ```

3. **Run migrations and seed sample data**
   ```bash
   php artisan migrate --seed
   ```
   `DatabaseSeeder` runs `StoreOrderSeeder`, which seeds 10 customers and 10 retail products (including 3 low-stock items: `Milk 1L` [8], `Bread` [4], and `Eggs (12)` [2]) idempotently.

4. **Start the application and queue worker**
   ```bash
   php artisan serve
   php artisan queue:work
   ```
   Open `http://127.0.0.1:8000` (or `http://127.0.0.1:8000/billing`) in your browser.

---

## Running Tests & Code Style

```bash
php artisan test
```
> **Windows note:** `phpunit.xml` uses `sqlite` (`:memory:`). If `pdo_sqlite` is not enabled in your `php.ini`, either enable `extension=pdo_sqlite` or run:
> ```bash
> php -d extension=pdo_sqlite vendor/bin/phpunit --testdox
> ```

Check code formatting with Laravel Pint:
```bash
./vendor/bin/pint --test
```

---

## Database Schema

Normalized 4-table schema under `database/migrations/`:

1. **`customers`** — `id`, `name`, `email` (unique), `timestamps`
2. **`products`** — `id`, `name`, `code` (unique), `price` (`decimal(12,2)`), `tax_percentage` (`decimal(5,2)`), `stock_quantity` (`integer`, indexed), `timestamps`
3. **`orders`** — `id`, `customer_id` (FK → `customers.id`), `subtotal`, `tax_amount`, `grand_total`, `timestamps`, composite index `idx_orders_customer_created` on `(customer_id, created_at)`
4. **`order_items`** — `id`, `order_id` (FK → `orders.id`, cascade delete), `product_id` (FK → `products.id`), `quantity`, `unit_price`, `tax_percentage`, `line_subtotal`, `tax_amount`, `line_total`, `timestamps`, indexes on `order_id` and `product_id`

---

## API Endpoints

### 1. Create Order
`POST /api/orders`

Validates customer and items, locks selected product rows in a transaction, verifies stock availability, snapshots pricing/tax, deducts stock, and dispatches `App\Jobs\SendOrderConfirmation`.

**Request Body:**
```json
{
  "customer": {
    "name": "Thomas",
    "email": "thomas@example.com"
  },
  "items": [
    { "product_id": 1, "quantity": 2 },
    { "product_id": 2, "quantity": 5 }
  ]
}
```

**Success (`201 Created`):** Returns the created order with `customer` and `items.product` loaded.  
**Insufficient Stock / Validation Error (`422 Unprocessable Entity`):** Rolls back the entire transaction so no order or partial stock deduction occurs.

---

### 2. Customer Order History by Email
`GET /api/customers/orders?email=thomas@example.com`

Returns the customer profile and paginated orders (10 per page, latest first) with itemized product details. Returns `404` if the customer does not exist.

---

### 3. Customer Lookup (UI Auto-Fill)
`GET /api/customers/lookup?email=thomas@example.com`

Returns customer details (`id`, `name`, `email`) if found, or `404` if not found.

---

### 4. Low-Stock Products
`GET /api/products/low-stock` or `GET /api/products/low-stock?threshold=15`

Returns products where `stock_quantity < threshold`, sorted ascending by `stock_quantity`. Defaults to `config('inventory.low_stock_threshold')` (`10`).

---

## Queued Order Confirmation

- Creating an order dispatches `App\Jobs\SendOrderConfirmation($order->id)` after the database transaction commits.
- When processed by `php artisan queue:work`, the job logs the order ID, customer name, customer email, and grand total to `storage/logs/laravel.log`.

---

## Assumptions & Ambiguity Decisions

1. **Multi-Counter Stock Concurrency**
   - `OrderController@store` wraps order creation inside `DB::transaction(..., 3)` and acquires pessimistic row locks via `Product::whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()`. Sorting IDs before locking prevents deadlocks when multiple billing counters check out overlapping products simultaneously.
2. **Pricing & Tax Snapshots**
   - `order_items` stores `unit_price` and `tax_percentage` at the time of purchase so future catalog price or tax changes do not alter historical orders.
3. **Tax Calculation & Rounding**
   - Product prices are treated as **tax-exclusive**.
   - Per line: `line_subtotal = round(unit_price * quantity, 2)`, `tax_amount = round(line_subtotal * tax_percentage / 100, 2)`, `line_total = round(line_subtotal + tax_amount, 2)`.
   - Order `subtotal`, `tax_amount`, and `grand_total` sum the rounded line amounts. The billing UI mirrors per-line rounding so screen previews match backend totals.
4. **Duplicate Product Lines**
   - The API enforces `distinct` on `items.*.product_id` (returning `422` for duplicate product IDs in a single request), and the billing UI disables already-selected products in other rows so quantities are combined cleanly on one line.
5. **Customer Email Lookup & Reuse**
   - Emails are normalized (`strtolower(trim(...))`). If a customer email already exists, `Customer::firstOrCreate` reuses the existing customer record without overwriting their saved name (matching the wireframe's auto-fill behavior).
6. **Low-Stock Threshold Boundary**
   - Low stock is defined strictly as `stock_quantity < threshold` (configurable via `LOW_STOCK_THRESHOLD` in `.env` / `config/inventory.php` and overridable per API call via `?threshold=`).
7. **Cash Payment & Email Delivery Scope**
   - "Amount Given by Customer", shortfall warnings, "Balance to Return", and cash denomination breakdowns are computed in the counter UI rather than persisted on `orders`.
   - Confirmation emails are simulated via the queued log job (`SendOrderConfirmation`) rather than real SMTP/PDF generation, per the assignment brief.

---

## Prompt Log

All AI prompts used during development are recorded in [`/prompts/prompts.md`](./prompts/prompts.md).
