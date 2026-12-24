document.addEventListener('DOMContentLoaded', () => {
    const billingApp = document.getElementById('billingApp');
    if (!billingApp) return;

    const products = JSON.parse(billingApp.dataset.products || '[]');
    const lowStockThreshold = Number(billingApp.dataset.lowStockThreshold || 10);
    const productRows = document.getElementById('productRows');

    let rowCounter = 0;

    // Format currency
    function formatCurrency(amount) {
        return '₹' + amount.toFixed(2);
    }

    // Round to 2 decimal places matching PHP round(..., 2)
    function roundMoney(value) {
        return Math.round(Number((value * 100).toFixed(6))) / 100;
    }

    // Compute greedy cash denomination breakdown in paise
    function formatDenominations(balance) {
        let remainingPaise = Math.round(balance * 100);
        if (remainingPaise <= 0) return '';

        const denominations = [
            { label: '₹2000', paise: 200000 },
            { label: '₹500', paise: 50000 },
            { label: '₹200', paise: 20000 },
            { label: '₹100', paise: 10000 },
            { label: '₹50', paise: 5000 },
            { label: '₹20', paise: 2000 },
            { label: '₹10', paise: 1000 },
            { label: '₹5', paise: 500 },
            { label: '₹2', paise: 200 },
            { label: '₹1', paise: 100 },
            { label: '50p', paise: 50 },
            { label: '25p', paise: 25 },
            { label: '10p', paise: 10 },
            { label: '5p', paise: 5 },
            { label: '1p', paise: 1 },
        ];

        const parts = [];
        denominations.forEach(denom => {
            if (remainingPaise >= denom.paise) {
                const count = Math.floor(remainingPaise / denom.paise);
                remainingPaise %= denom.paise;
                parts.push(`${count}×${denom.label}`);
            }
        });

        return parts.join(' + ');
    }

    // Disable already-selected products in other rows to avoid duplicates
    function syncProductOptions() {
        const selects = Array.from(document.querySelectorAll('#productRows .product-select'));
        const selectedIds = selects
            .map(select => select.value)
            .filter(value => value !== '');

        selects.forEach(select => {
            Array.from(select.options).forEach(option => {
                if (!option.value) return;
                option.disabled = selectedIds.includes(option.value) && select.value !== option.value;
            });
        });
    }

    // Add a product row
    function addProductRow() {
        const rowId = rowCounter++;

        const row = document.createElement('tr');
        row.dataset.rowId = rowId;

        const productCell = document.createElement('td');
        const select = document.createElement('select');
        select.className = 'form-select product-select';

        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = 'Select Product';
        select.appendChild(defaultOption);

        products
            .filter(product => product.stock_quantity > 0)
            .forEach(product => {
                const option = document.createElement('option');
                option.value = product.id;
                option.textContent = `${product.name} (Stock: ${product.stock_quantity})`;
                select.appendChild(option);
            });

        productCell.appendChild(select);

        const qtyCell = document.createElement('td');
        const qtyInput = document.createElement('input');
        qtyInput.type = 'number';
        qtyInput.className = 'form-control quantity-input';
        qtyInput.min = '1';
        qtyInput.step = '1';
        qtyInput.value = '1';
        qtyCell.appendChild(qtyInput);

        const priceCell = document.createElement('td');
        priceCell.className = 'price';
        priceCell.textContent = '₹0.00';

        const lineTotalCell = document.createElement('td');
        lineTotalCell.className = 'line-total';
        lineTotalCell.textContent = '₹0.00';

        const actionCell = document.createElement('td');
        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'btn btn-danger btn-sm remove-row';
        removeBtn.textContent = 'X';
        actionCell.appendChild(removeBtn);

        row.append(productCell, qtyCell, priceCell, lineTotalCell, actionCell);
        productRows.appendChild(row);

        select.addEventListener('change', () => {
            syncProductOptions();
            calculateTotals();
        });

        qtyInput.addEventListener('input', calculateTotals);

        removeBtn.addEventListener('click', () => {
            row.remove();
            syncProductOptions();
            calculateTotals();
        });

        syncProductOptions();
        calculateTotals();
    }

    // Calculate totals
    function calculateTotals() {
        let subtotal = 0;
        let taxAmount = 0;

        document.querySelectorAll('#productRows tr').forEach(row => {
            const productId = row.querySelector('.product-select').value;
            const quantity = Number(row.querySelector('.quantity-input').value);
            const product = products.find(p => String(p.id) === productId);

            let lineSubtotal = 0;
            let lineTax = 0;

            if (product && Number.isInteger(quantity) && quantity > 0) {
                lineSubtotal = roundMoney(Number(product.price) * quantity);
                lineTax = roundMoney(lineSubtotal * Number(product.tax_percentage) / 100);
                row.querySelector('.price').textContent = formatCurrency(Number(product.price));
            } else {
                row.querySelector('.price').textContent = formatCurrency(0);
            }

            const lineTotal = roundMoney(lineSubtotal + lineTax);
            row.querySelector('.line-total').textContent = formatCurrency(lineTotal);

            subtotal = roundMoney(subtotal + lineSubtotal);
            taxAmount = roundMoney(taxAmount + lineTax);
        });

        const grandTotal = roundMoney(subtotal + taxAmount);

        document.getElementById('subtotal').textContent = formatCurrency(subtotal);
        document.getElementById('taxAmount').textContent = formatCurrency(taxAmount);
        document.getElementById('grandTotal').textContent = formatCurrency(grandTotal);

        calculateBalance(grandTotal);
        return grandTotal;
    }

    // Calculate customer balance and cash warning
    function calculateBalance(grandTotal) {
        const amountInput = document.getElementById('amountGiven');
        const warningEl = document.getElementById('paymentWarning');
        const denominationEl = document.getElementById('denominationBreakdown');
        const rawValue = amountInput.value.trim();

        if (rawValue === '') {
            document.getElementById('balance').textContent = formatCurrency(0);
            warningEl.classList.add('d-none');
            warningEl.textContent = '';
            denominationEl.textContent = '';
            return;
        }

        const amountGiven = Number(rawValue);
        const balance = roundMoney(amountGiven - grandTotal);

        if (grandTotal > 0 && amountGiven < grandTotal) {
            const shortfall = roundMoney(grandTotal - amountGiven);
            document.getElementById('balance').textContent = formatCurrency(0);
            warningEl.textContent = `Amount given is short by ${formatCurrency(shortfall)}.`;
            warningEl.classList.remove('d-none');
            denominationEl.textContent = '';
            return;
        }

        warningEl.classList.add('d-none');
        warningEl.textContent = '';

        const safeBalance = Math.max(0, balance);
        document.getElementById('balance').textContent = formatCurrency(safeBalance);
        denominationEl.textContent = safeBalance > 0 ? formatDenominations(safeBalance) : '';
    }

    // Load low stock products from API
    async function loadLowStockProducts() {
        try {
            const response = await fetch(`/api/products/low-stock?threshold=${lowStockThreshold}`, {
                headers: {
                    'Accept': 'application/json',
                },
            });

            if (!response.ok) {
                throw new Error('Unable to load low-stock products.');
            }

            const result = await response.json();
            const list = document.getElementById('lowStockList');
            list.innerHTML = '';

            if (result.data.length === 0) {
                const emptyItem = document.createElement('li');
                emptyItem.textContent = 'No low-stock products.';
                list.appendChild(emptyItem);
                return;
            }

            result.data.forEach(product => {
                const item = document.createElement('li');
                item.textContent = `${product.name} — ${product.stock_quantity} units left`;
                list.appendChild(item);
            });
        } catch (error) {
            document.getElementById('lowStockList').textContent = error.message;
        }
    }

    // Look up existing customer by email
    async function lookupCustomer() {
        const email = document.getElementById('customerEmail').value.trim();
        if (!email) return;

        try {
            const response = await fetch(`/api/customers/lookup?email=${encodeURIComponent(email)}`, {
                headers: {
                    'Accept': 'application/json',
                },
            });

            if (response.status === 404 || !response.ok) return;

            const result = await response.json();
            document.getElementById('customerName').value = result.data.name;
        } catch (error) {
            console.error('Customer lookup failed:', error);
        }
    }

    // Render generated bill receipt on screen
    function renderReceipt(order, amountGivenRaw) {
        const receiptSection = document.getElementById('receiptSection');
        const receiptMeta = document.getElementById('receiptMeta');
        const receiptItemsBody = document.getElementById('receiptItemsBody');
        const receiptTotals = document.getElementById('receiptTotals');

        const createdDate = order.created_at
            ? new Date(order.created_at).toLocaleString()
            : new Date().toLocaleString();

        receiptMeta.innerHTML = '';
        const metaLines = [
            `Order #${order.id}`,
            `Date: ${createdDate}`,
            `Customer: ${order.customer.name} (${order.customer.email})`,
        ];
        metaLines.forEach(line => {
            const div = document.createElement('div');
            div.textContent = line;
            receiptMeta.appendChild(div);
        });

        receiptItemsBody.innerHTML = '';
        (order.items || []).forEach(item => {
            const tr = document.createElement('tr');

            const nameTd = document.createElement('td');
            nameTd.textContent = item.product ? item.product.name : `Product #${item.product_id}`;

            const qtyTd = document.createElement('td');
            qtyTd.textContent = String(item.quantity);

            const priceTd = document.createElement('td');
            priceTd.textContent = formatCurrency(Number(item.unit_price));

            const taxTd = document.createElement('td');
            taxTd.textContent = `${Number(item.tax_percentage).toFixed(2)}% (${formatCurrency(Number(item.tax_amount))})`;

            const totalTd = document.createElement('td');
            totalTd.className = 'text-end';
            totalTd.textContent = formatCurrency(Number(item.line_total));

            tr.append(nameTd, qtyTd, priceTd, taxTd, totalTd);
            receiptItemsBody.appendChild(tr);
        });

        receiptTotals.innerHTML = '';
        const summaryRows = [
            ['Subtotal', formatCurrency(Number(order.subtotal))],
            ['Tax', formatCurrency(Number(order.tax_amount))],
            ['Grand Total', formatCurrency(Number(order.grand_total))],
        ];

        if (amountGivenRaw !== '') {
            const paid = Number(amountGivenRaw);
            const change = roundMoney(Math.max(0, paid - Number(order.grand_total)));
            summaryRows.push(['Amount Given', formatCurrency(paid)]);
            summaryRows.push(['Balance Returned', formatCurrency(change)]);
        }

        summaryRows.forEach(([label, value], index) => {
            const rowDiv = document.createElement('div');
            rowDiv.className = index === 2
                ? 'd-flex justify-content-between fw-bold text-success mt-1'
                : 'd-flex justify-content-between';

            const labelSpan = document.createElement('span');
            labelSpan.textContent = label;
            const valueSpan = document.createElement('span');
            valueSpan.textContent = value;

            rowDiv.append(labelSpan, valueSpan);
            receiptTotals.appendChild(rowDiv);
        });

        receiptSection.classList.remove('d-none');
    }

    // Update in-memory stock and reset billing form after successful order
    function resetOrderFormAfterSuccess(createdItems) {
        (createdItems || []).forEach(item => {
            const localProduct = products.find(p => Number(p.id) === Number(item.product_id));
            if (localProduct) {
                localProduct.stock_quantity = Math.max(0, localProduct.stock_quantity - Number(item.quantity));
            }
        });

        document.getElementById('customerEmail').value = '';
        document.getElementById('customerName').value = '';
        document.getElementById('amountGiven').value = '';
        productRows.innerHTML = '';

        addProductRow();
        loadLowStockProducts();
    }

    // Fetch and display customer order history
    async function loadCustomerHistory() {
        const email = document.getElementById('historyEmail').value.trim();
        const container = document.getElementById('historyResults');

        if (!email) {
            container.innerHTML = '';
            const msg = document.createElement('p');
            msg.className = 'text-danger mb-0';
            msg.textContent = 'Please enter a customer email.';
            container.appendChild(msg);
            return;
        }

        container.innerHTML = '';
        const loadingMsg = document.createElement('p');
        loadingMsg.className = 'text-muted mb-0';
        loadingMsg.textContent = 'Loading order history...';
        container.appendChild(loadingMsg);

        try {
            const response = await fetch(`/api/customers/orders?email=${encodeURIComponent(email)}`, {
                headers: {
                    'Accept': 'application/json',
                },
            });

            const result = await response.json();
            container.innerHTML = '';

            if (!response.ok) {
                const err = document.createElement('p');
                err.className = 'text-danger mb-0';
                err.textContent = result.message || 'Unable to load order history.';
                container.appendChild(err);
                return;
            }

            const header = document.createElement('div');
            header.className = 'fw-semibold mb-2';
            header.textContent = `${result.customer.name} (${result.customer.email})`;
            container.appendChild(header);

            const orders = result.orders?.data || [];
            if (orders.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'text-muted mb-0';
                empty.textContent = 'No orders found for this customer.';
                container.appendChild(empty);
                return;
            }

            orders.forEach(order => {
                const orderDiv = document.createElement('div');
                orderDiv.className = 'history-order-item';

                const titleRow = document.createElement('div');
                titleRow.className = 'd-flex justify-content-between fw-semibold';

                const idSpan = document.createElement('span');
                idSpan.textContent = `Order #${order.id}`;

                const totalSpan = document.createElement('span');
                totalSpan.className = 'text-success';
                totalSpan.textContent = formatCurrency(Number(order.grand_total));

                titleRow.append(idSpan, totalSpan);

                const dateDiv = document.createElement('div');
                dateDiv.className = 'small text-muted mb-1';
                dateDiv.textContent = order.created_at
                    ? new Date(order.created_at).toLocaleString()
                    : '';

                const itemsList = document.createElement('ul');
                itemsList.className = 'small mb-0 ps-3';
                (order.items || []).forEach(item => {
                    const li = document.createElement('li');
                    const prodName = item.product ? item.product.name : `Product #${item.product_id}`;
                    li.textContent = `${prodName} × ${item.quantity} — ${formatCurrency(Number(item.line_total))}`;
                    itemsList.appendChild(li);
                });

                orderDiv.append(titleRow, dateDiv, itemsList);
                container.appendChild(orderDiv);
            });
        } catch (error) {
            container.innerHTML = '';
            const err = document.createElement('p');
            err.className = 'text-danger mb-0';
            err.textContent = 'Failed to fetch customer order history.';
            container.appendChild(err);
        }
    }

    // Submit order to Laravel backend
    async function generateBill() {
        const email = document.getElementById('customerEmail').value.trim();
        const name = document.getElementById('customerName').value.trim();
        const amountGivenRaw = document.getElementById('amountGiven').value.trim();
        const items = [];

        document.querySelectorAll('#productRows tr').forEach(row => {
            const productId = row.querySelector('.product-select').value;
            const quantity = Number(row.querySelector('.quantity-input').value);

            items.push({
                product_id: Number(productId),
                quantity: quantity,
            });
        });

        if (!email || !name || items.length === 0) {
            showAlert('Please enter customer details and add products.', 'danger');
            return;
        }

        if (items.some(item => !item.product_id || !Number.isInteger(item.quantity) || item.quantity < 1)) {
            showAlert('Please select valid products and quantities.', 'danger');
            return;
        }

        const productIds = items.map(item => item.product_id);
        if (new Set(productIds).size !== productIds.length) {
            showAlert('Duplicate products selected. Please combine quantities into a single row.', 'danger');
            return;
        }

        const grandTotal = calculateTotals();
        if (amountGivenRaw !== '' && Number(amountGivenRaw) < grandTotal) {
            showAlert('Amount given by customer cannot be less than Grand Total.', 'danger');
            return;
        }

        const button = document.getElementById('generateBillBtn');
        button.disabled = true;
        button.textContent = 'Processing...';

        try {
            const response = await fetch('/api/orders', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    customer: {
                        name: name,
                        email: email,
                    },
                    items: items,
                }),
            });

            const result = await response.json();

            if (!response.ok) {
                const errors = result.errors
                    ? Object.values(result.errors).flat().join(' ')
                    : result.message;

                throw new Error(errors || 'Unable to create order.');
            }

            showAlert(
                `Order #${result.data.id} created successfully! Total: ${formatCurrency(Number(result.data.grand_total))}`,
                'success'
            );

            renderReceipt(result.data, amountGivenRaw);
            document.getElementById('historyEmail').value = result.data.customer.email;
            loadCustomerHistory();
            resetOrderFormAfterSuccess(result.data.items);
        } catch (error) {
            showAlert(error.message, 'danger');
        } finally {
            button.disabled = false;
            button.textContent = 'Generate Bill';
        }
    }

    // Display messages safely without HTML injection
    function showAlert(message, type) {
        const container = document.getElementById('alertMessage');
        container.innerHTML = '';

        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type} alert-dismissible fade show`;

        const textSpan = document.createElement('span');
        textSpan.textContent = message;

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'btn-close';
        closeBtn.setAttribute('aria-label', 'Close');
        closeBtn.addEventListener('click', () => alertDiv.remove());

        alertDiv.append(textSpan, closeBtn);
        container.appendChild(alertDiv);
    }

    // Event listeners
    document.getElementById('addProductBtn').addEventListener('click', addProductRow);
    document.getElementById('amountGiven').addEventListener('input', calculateTotals);
    document.getElementById('generateBillBtn').addEventListener('click', generateBill);
    document.getElementById('customerEmail').addEventListener('change', lookupCustomer);
    document.getElementById('searchHistoryBtn').addEventListener('click', loadCustomerHistory);
    document.getElementById('closeReceiptBtn').addEventListener('click', () => {
        document.getElementById('receiptSection').classList.add('d-none');
    });

    // Initial setup
    addProductRow();
    loadLowStockProducts();
});
