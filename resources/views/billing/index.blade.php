<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Store Billing</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">
    <link href="{{ asset('css/billing.css') }}" rel="stylesheet">
</head>

<body>

    <div id="billingApp"
        class="container py-4"
        data-products="{{ json_encode($products) }}"
        data-low-stock-threshold="{{ $lowStockThreshold }}">

        <div class="billing-header rounded p-3 mb-4">
            <h4 class="mb-0">Store Billing — New Order</h4>
        </div>

        <div id="alertMessage"></div>

        <div class="row g-4">

            <!-- Billing Section -->
            <div class="col-lg-8">

                <!-- Customer Details -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">

                        <h5 class="mb-3">Customer Details</h5>

                        <div class="row">
                            <div class="col-md-6 mb-3">

                                <label class="form-label" for="customerEmail">
                                    Customer Email
                                </label>

                                <input type="email"
                                    id="customerEmail"
                                    class="form-control"
                                    placeholder="customer@example.com">

                            </div>

                            <div class="col-md-6 mb-3">

                                <label class="form-label" for="customerName">
                                    Customer Name
                                </label>

                                <input type="text"
                                    id="customerName"
                                    class="form-control"
                                    placeholder="Enter customer name">

                            </div>
                        </div>

                    </div>
                </div>

                <!-- Product Section -->
                <div class="card shadow-sm mb-4">

                    <div class="card-body">

                        <h5 class="mb-3">Products</h5>

                        <div class="table-responsive">

                            <table class="table table-bordered align-middle">

                                <thead class="table-light">
                                    <tr>
                                        <th style="min-width:200px">Product</th>
                                        <th width="100">Qty</th>
                                        <th width="120">Price</th>
                                        <th width="130">Line Total</th>
                                        <th width="60">Action</th>
                                    </tr>
                                </thead>

                                <tbody id="productRows"></tbody>

                            </table>

                        </div>

                        <button type="button"
                            class="btn btn-primary"
                            id="addProductBtn">
                            + Add Product
                        </button>

                    </div>

                </div>

                <!-- Payment Section -->
                <div class="card shadow-sm mb-4">

                    <div class="card-body">

                        <h5 class="mb-3">Payment</h5>

                        <div class="total-box rounded p-3">

                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal</span>
                                <strong id="subtotal">₹0.00</strong>
                            </div>

                            <div class="d-flex justify-content-between mb-2">
                                <span>Tax</span>
                                <strong id="taxAmount">₹0.00</strong>
                            </div>

                            <hr>

                            <div class="d-flex justify-content-between mb-3">
                                <span>Grand Total</span>
                                <span class="grand-total" id="grandTotal">
                                    ₹0.00
                                </span>
                            </div>

                            <label class="form-label" for="amountGiven">
                                Amount Given by Customer
                            </label>

                            <input type="number"
                                id="amountGiven"
                                class="form-control mb-2"
                                min="0"
                                step="0.01"
                                placeholder="Enter amount">

                            <div id="paymentWarning" class="text-danger small mb-2 d-none"></div>

                            <div class="d-flex justify-content-between">
                                <strong>Balance to Return</strong>
                                <strong id="balance">₹0.00</strong>
                            </div>

                            <div id="denominationBreakdown" class="denomination-text text-end mt-1"></div>

                        </div>

                        <button type="button"
                            id="generateBillBtn"
                            class="btn btn-success btn-lg mt-3 w-100">
                            Generate Bill
                        </button>

                    </div>

                </div>

                <!-- Generated Bill Receipt Section -->
                <div id="receiptSection" class="card shadow-sm receipt-card d-none">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="mb-0 text-success">Generated Bill Receipt</h5>
                            <button type="button" id="closeReceiptBtn" class="btn btn-outline-secondary btn-sm">
                                Dismiss
                            </button>
                        </div>

                        <div id="receiptMeta" class="small text-muted mb-3"></div>

                        <div class="table-responsive">
                            <table class="table table-sm table-bordered align-middle mb-3">
                                <thead class="table-light">
                                    <tr>
                                        <th>Product</th>
                                        <th width="70">Qty</th>
                                        <th width="100">Price</th>
                                        <th width="140">Tax</th>
                                        <th width="110" class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody id="receiptItemsBody"></tbody>
                            </table>
                        </div>

                        <div id="receiptTotals" class="total-box rounded p-3"></div>
                    </div>
                </div>

            </div>

            <!-- Right Sidebar -->
            <div class="col-lg-4">

                <!-- Low Stock Section -->
                <div class="card low-stock-card shadow-sm mb-4">

                    <div class="card-body">

                        <h5 class="text-warning-emphasis mb-3">
                            ⚠ Low Stock Alert
                        </h5>

                        <ul id="lowStockList" class="mb-0">
                            <li>Loading products...</li>
                        </ul>

                    </div>

                </div>

                <!-- Customer Order History Section -->
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="mb-3">Customer Order History</h5>

                        <div class="input-group mb-3">
                            <input type="email"
                                id="historyEmail"
                                class="form-control"
                                placeholder="Search by customer email">
                            <button type="button"
                                id="searchHistoryBtn"
                                class="btn btn-outline-primary">
                                Search
                            </button>
                        </div>

                        <div id="historyResults" class="small">
                            <p class="text-muted mb-0">Enter an email to view past orders.</p>
                        </div>
                    </div>
                </div>

            </div>

        </div>

    </div>

    <script src="{{ asset('js/billing.js') }}" defer></script>

</body>

</html>
