# AI-Assisted Development Prompt Log

**Project:** Store Order & Inventory Mini-System  
**Framework:** Laravel 12  
**Database:** Microsoft SQL Server


---

## 1. Database Migrations and Relationships

**Date: December 22, 2026**

```text
I want to start building the database for this Laravel mini-task. Please create the required migrations and model relationships for customers, products, orders, and order items. Use Microsoft SQL Server as the database and make sure the migrations are compatible with it.
```

## 2. Database Setup Verification

**Date: December 23, 2026**

```text
The database migrations and relationships are completed. Can we move to the next stage? Please guide me through creating factories and seeders for customers and products, including some sample products with low stock.
```

## 3. Factories and Seeders

**Date: December 23, 2026**

```text
Help me implement the customer and product factories along with the StoreOrderSeeder. I need realistic sample data for testing the billing application, and I also want the seeder to avoid creating duplicate product records when executed again.
```

## 4. Order Creation API

**Date: December 23, 2026**

```text
Let's start implementing the order creation API. I'm using Laravel 12, so please follow its conventions. The API should accept customer details and multiple product items, validate the requested quantities against available stock, calculate subtotal and tax, create the order, and update inventory correctly.
```

## 5. Order Processing and Inventory Handling

**Date: December 23–24, 2026**

```text
Review the order creation flow and make sure stock deduction is handled safely. Since multiple billing counters may create orders at the same time, I want the application to use database transactions and appropriate row locking to avoid selling more stock than is available.
```

## 6. Customer Order History and Low-Stock APIs

**Date: December 23–24, 2026**

```text
Continue with the remaining API requirements. Implement customer order history using the customer's email address and an endpoint to retrieve products below a configurable stock threshold. Please include proper validation and meaningful API responses.
```

## 7. Queued Order Confirmation

**Date: December 24, 2026**

```text
Let's move to the queue job requirement. Create a SendOrderConfirmation job that simulates sending an order confirmation email. It should retrieve the order and customer information and write the confirmation details to the Laravel log. Explain how to configure and run the queue worker.
```

## 8. Billing Screen

**Date: December 24, 2026**

```text
Now let's work on the billing screen. Build the interface using Laravel Blade, Bootstrap, and JavaScript. It should allow the cashier to select products, enter quantities, add or remove product rows, and calculate subtotal, tax, and grand total automatically.
```

## 9. Frontend and Backend Integration

**Date: December 24, 2026**

```text
Connect the billing screen with the backend APIs. Implement customer lookup using email, retrieve low-stock products, and submit the selected products and quantities to the order creation API. Make sure the interface handles successful orders and validation or stock errors properly.
```

## 10. README and Final Documentation

**Date: December 24, 2026**

```text
Review the assignment document and help me prepare the README for submission. Include project setup instructions, database configuration, API documentation, queue configuration, database structure, and the important assumptions and decisions made during development.
```

---