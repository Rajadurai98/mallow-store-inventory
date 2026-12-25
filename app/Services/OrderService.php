<?php

namespace App\Services;

use App\Jobs\SendOrderConfirmation;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Create an order atomically, deducting product stock and dispatching confirmation.
     *
     * @param  array{name: string, email: string}  $customerData
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     */
    public function createOrder(array $customerData, array $items): Order
    {
        $order = DB::transaction(function () use ($customerData, $items) {
            $customer = Customer::firstOrCreateByEmail(
                $customerData['email'],
                $customerData['name']
            );

            $productIds = collect($items)->pluck('product_id')->all();
            $products = Product::lockByIdsForUpdate($productIds);

            $subtotal = 0.0;
            $totalTax = 0.0;
            $orderItems = [];
            $stockDeductions = [];

            foreach ($items as $item) {
                /** @var Product|null $product */
                $product = $products->get($item['product_id']);

                if (! $product) {
                    throw ValidationException::withMessages([
                        'items' => 'One or more products are unavailable.',
                    ]);
                }

                $quantity = (int) $item['quantity'];

                if ($product->stock_quantity < $quantity) {
                    throw ValidationException::withMessages([
                        'stock' => "Insufficient stock for {$product->name}. Available stock: {$product->stock_quantity}.",
                    ]);
                }

                $line = $this->buildLineItem($product, $quantity);
                $subtotal += $line['line_subtotal'];
                $totalTax += $line['tax_amount'];

                $orderItems[] = $line;
                $stockDeductions[] = ['product' => $product, 'quantity' => $quantity];
            }

            $subtotal = round($subtotal, 2);
            $totalTax = round($totalTax, 2);
            $grandTotal = round($subtotal + $totalTax, 2);

            $order = Order::create([
                'customer_id' => $customer->id,
                'subtotal' => $subtotal,
                'tax_amount' => $totalTax,
                'grand_total' => $grandTotal,
            ]);

            foreach ($orderItems as $lineItem) {
                $order->items()->create($lineItem);
            }

            foreach ($stockDeductions as $deduction) {
                $deduction['product']->deductStock($deduction['quantity']);
            }

            return $order;
        }, 3);

        SendOrderConfirmation::dispatch($order->id);

        return $order->load([
            'customer',
            'items.product',
        ]);
    }

    /**
     * Build a purchase-time pricing and tax snapshot for an order item.
     *
     * @return array<string, float|int>
     */
    private function buildLineItem(Product $product, int $quantity): array
    {
        $unitPrice = (float) $product->price;
        $taxPercentage = (float) $product->tax_percentage;

        $lineSubtotal = round($unitPrice * $quantity, 2);
        $lineTax = round($lineSubtotal * $taxPercentage / 100, 2);
        $lineTotal = round($lineSubtotal + $lineTax, 2);

        return [
            'product_id' => $product->id,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'tax_percentage' => $taxPercentage,
            'line_subtotal' => $lineSubtotal,
            'tax_amount' => $lineTax,
            'line_total' => $lineTotal,
        ];
    }
}
