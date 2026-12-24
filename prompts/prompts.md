# Reconstructed Developer Prompt Log

> **Transparency Notice:** Not all prompts typed during development were saved in full. The chronological entries below are **reconstructed** developer prompts documenting the actual design, implementation, debugging, and verification stages of the `Mini-Task` Laravel application. None of the reconstructed prompts below are claimed to be verbatim historical transcripts.

---

## 1. Understanding Assignment Requirements

```text
Review the Store Order & Inventory Mini-System brief and break down the exact technical scope for a Laravel 12 application:
- Core entities: products (name, unique code, unit price, tax percentage, stock on hand), customers (name, unique email), orders, and order line items.
- Multi-counter concurrency requirement: several billing counters placing orders against the same product stock simultaneously.
- Required endpoints: create order, customer order history by email, and configurable low-stock products.
- Async requirement: queued job simulating an order-confirmation email after order creation.
- List any ambiguities we need to decide upfront (tax calculation, duplicate product lines, customer email reuse, payment fields) so we can document them in README.md.
```

---

## 2. Database Design and Migrations

```text
Design a normalized 4-table database schema for Laravel 12 (`customers`, `products`, `orders`, `order_items`) with migrations:
- `customers`: `name`, unique `email`, timestamps.
- `products`: `name`, unique `code`, `price` decimal(12,2), `tax_percentage` decimal(5,2) defaulting to 0, `stock_quantity` integer defaulting to 0, timestamps, and an index on `stock_quantity` for low-stock queries.
- `orders`: `customer_id` foreign key, `subtotal`, `tax_amount`, `grand_total` as decimal(12,2), timestamps, and a composite index `idx_orders_customer_created` on `(customer_id, created_at)` for paginated order history.
- `order_items`: `order_id` (cascadeOnDelete), `product_id` foreign key, `quantity`, plus purchase-time price/tax snapshot columns (`unit_price`, `tax_percentage`, `line_subtotal`, `tax_amount`, `line_total`) and foreign-key lookup indexes.
```

---

## 3. Models and Relationships

```text
Create Eloquent models for `Customer`, `Product`, `Order`, and `OrderItem` in `app/Models/`:
- Add `HasFactory` to all four models and define `$fillable` attributes plus `casts(): array` for decimals and integers.
- Define explicit typed relationships (`HasMany`, `BelongsTo`): `Customer::orders()`, `Product::orderItems()`, `Order::customer()`, `Order::items()`, `OrderItem::order()`, and `OrderItem::product()`.
- Add a `scopeLowStock(Builder $query, ?int $threshold = null)` query scope on `Product` that filters strictly below the configured threshold.
```

---

## 4. Controllers and Business Logic

```text
Implement the API and web controllers and register routes in `routes/api.php` and `routes/web.php`:
- `BillingController@index` serving `/` and `/billing` with in-stock products ordered by name and `lowStockThreshold` from config.
- `Api\OrderController@store` (`POST /api/orders`), `Api\OrderController@history` (`GET /api/customers/orders`), and `Api\OrderController@lookupCustomer` (`GET /api/customers/lookup`).
- `Api\ProductController@lowStock` (`GET /api/products/low-stock`) using `Product::lowStock($threshold)` and returning threshold metadata, count, and matching products sorted ascending by `stock_quantity`.
```

---

## 5. Form Validation

```text
Add strict request validation across all API endpoints:
- On `POST /api/orders`: require `customer.name` (string, max 150), `customer.email` (valid email, max 255), `items` (non-empty array), `items.*.product_id` (required integer, distinct across line items, exists in `products.id`), and `items.*.quantity` (required integer >= 1).
- On `GET /api/customers/orders` and `GET /api/customers/lookup`: require a valid `email` query parameter.
- On `GET /api/products/low-stock`: validate optional `threshold` as `sometimes|integer|min:0|max:1000000`.
```

---

## 6. Inventory and Stock Management

```text
Set up configurable low-stock tracking, factories, and idempotent database seeding:
- Add `config/inventory.php` reading `LOW_STOCK_THRESHOLD` (default `10`) and document the variable in `.env.example`.
- Build `CustomerFactory`, `ProductFactory` (with `lowStock()` and `outOfStock()` states), `OrderFactory`, and `OrderItemFactory`.
- Implement `StoreOrderSeeder` using `Product::updateOrCreate()` and `ProductFactory::raw()` so seeding is repeatable with timestamps, includes low-stock items (`Milk 1L`, `Bread`, `Eggs (12)`), and is registered in `DatabaseSeeder`.
```

---

## 7. Order Processing and Transactions

```text
Make `OrderController@store` safe for concurrent billing counters sharing the same product stock:
- Normalize customer email (`strtolower(trim(...))`) and reuse existing customers via `Customer::firstOrCreate()`.
- Wrap order creation inside `DB::transaction(..., 3)`.
- Sort requested `product_id`s ascending and lock rows with `Product::whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()` to prevent deadlocks and overselling.
- Verify `stock_quantity >= quantity` for every item before creating the order; compute exclusive tax per line with `round(..., 2)`, insert `order_items` snapshots, and atomically decrement `stock_quantity`.
```

---

## 8. Queue Jobs and Email Notifications

```text
Create `App\Jobs\SendOrderConfirmation` implementing `ShouldQueue` (`QUEUE_CONNECTION=database`):
- Accept `int $orderId` in the constructor, load `Order::with('customer')->findOrFail($this->orderId)` inside `handle()`, and write a structured `Log::info()` entry simulating the order-confirmation email.
- Dispatch `SendOrderConfirmation::dispatch($order->id)` in `OrderController@store` only after the database transaction commits, then load `customer` and `items.product` once for the `201` JSON response.
```

---

## 9. Error Handling and Edge Cases

```text
Review error handling and UI edge cases across backend and frontend:
- On insufficient stock, throw `ValidationException::withMessages(['stock' => ...])` inside the transaction so no partial order or stock deduction persists (`422` response).
- Return `404` JSON when customer email is not found in `history()` or `lookupCustomer()`.
- In the billing UI, keep JS totals rounded per line (`roundMoney`) to match PHP `round(..., 2)`, disable already-selected products in other dropdown rows (`syncProductOptions`), warn and block submission when `amountGiven < grandTotal` with cash denomination breakdown, render the generated bill receipt + customer order history panel, and build dynamic DOM nodes with `textContent` instead of raw `innerHTML`.
```

---

## 10. Automated Testing and Debugging

```text
Write PHPUnit feature and unit tests in `tests/Feature/` and `tests/Unit/` using `RefreshDatabase`:
- `ExampleTest`: verify `/` and `/billing` return `200`.
- `OrderApiTest`: test order creation (`201`, totals, tax, item snapshots, stock deduction, `Queue::fake()` asserting `SendOrderConfirmation`), customer reuse with normalized email, full rollback on insufficient stock (`422`), validation errors on empty/zero/duplicate items, customer history (`200`/`404`/`422`), customer lookup, and `SendOrderConfirmation::handle()` logging via `Log::shouldReceive('info')`.
- `LowStockApiTest`: test default config threshold boundary (`<` vs `==`), custom `?threshold=` override, and invalid negative threshold validation.
- `ProductScopeAndSeederTest`: test `Product::lowStock()` scope and `StoreOrderSeeder` idempotency.
```

---

## 11. Code Cleanup and Final Verification

```text
Clean up code structure, formatting, and documentation before submission:
- Extract inline CSS and JS from `resources/views/billing/index.blade.php` into `public/css/billing.css` and `public/js/billing.js`, passing initial product data and `lowStockThreshold` via `data-*` attributes on `#billingApp`.
- Run `./vendor/bin/pint`, `php artisan view:cache` / `view:clear`, and the PHPUnit test suite (`php -d extension=pdo_sqlite vendor/bin/phpunit --testdox`) to confirm all checks pass.
- Update `README.md` with setup steps, API documentation, concurrency details, and ambiguity assumptions.
```
