<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SendOrderConfirmation;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        // Step 1: Validate incoming request
        $validated = $request->validate([
            'customer.name' => 'required|string|max:150',
            'customer.email' => 'required|email|max:255',

            'items' => 'required|array|min:1',

            'items.*.product_id' => [
                'required',
                'integer',
                'distinct',
                'exists:products,id',
            ],

            'items.*.quantity' => 'required|integer|min:1',
        ]);

        // Step 2: Start database transaction
        $order = DB::transaction(function () use ($validated) {

            // Step 3: Find existing customer or create new customer
            $customer = Customer::firstOrCreate(
                [
                    'email' => strtolower(trim($validated['customer']['email'])),
                ],
                [
                    'name' => $validated['customer']['name'],
                ]
            );

            // Step 4: Get product IDs in consistent order
            $productIds = collect($validated['items'])
                ->pluck('product_id')
                ->sort()
                ->values();

            // Step 5: Lock product rows to prevent concurrent stock sales
            $products = Product::whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Step 6: Calculate totals and validate stock
            $subtotal = 0;
            $totalTax = 0;
            $orderItems = [];

            foreach ($validated['items'] as $item) {

                $product = $products->get($item['product_id']);

                if (! $product) {
                    throw ValidationException::withMessages([
                        'items' => 'One or more products are unavailable.',
                    ]);
                }

                $quantity = $item['quantity'];

                // Check available stock
                if ($product->stock_quantity < $quantity) {
                    throw ValidationException::withMessages([
                        'stock' => "Insufficient stock for {$product->name}. Available stock: {$product->stock_quantity}.",
                    ]);
                }

                // Calculate product totals
                $unitPrice = (float) $product->price;
                $taxPercentage = (float) $product->tax_percentage;

                $lineSubtotal = round(
                    $unitPrice * $quantity,
                    2
                );

                $lineTax = round(
                    $lineSubtotal * $taxPercentage / 100,
                    2
                );

                $lineTotal = round(
                    $lineSubtotal + $lineTax,
                    2
                );

                $subtotal += $lineSubtotal;
                $totalTax += $lineTax;

                // Prepare order item data
                $orderItems[] = [
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'tax_percentage' => $taxPercentage,
                    'line_subtotal' => $lineSubtotal,
                    'tax_amount' => $lineTax,
                    'line_total' => $lineTotal,
                ];
            }

            // Round final totals
            $subtotal = round($subtotal, 2);
            $totalTax = round($totalTax, 2);
            $grandTotal = round($subtotal + $totalTax, 2);

            // Step 7: Create order
            $order = Order::create([
                'customer_id' => $customer->id,
                'subtotal' => $subtotal,
                'tax_amount' => $totalTax,
                'grand_total' => $grandTotal,
            ]);

            // Step 8: Create order items and deduct stock
            foreach ($orderItems as $item) {

                $order->items()->create($item);

                Product::where('id', $item['product_id'])
                    ->decrement('stock_quantity', $item['quantity']);
            }

            return $order;
        }, 3);

        // Dispatch job after successful transaction commit
        SendOrderConfirmation::dispatch($order->id);

        // Step 9: Return created order with relationships
        $order->load([
            'customer',
            'items.product',
        ]);

        return response()->json([
            'message' => 'Order created successfully.',
            'data' => $order,
        ], 201);
    }

    public function history(Request $request)
    {
        // Step 1: Validate email
        $validated = $request->validate([
            'email' => 'required|email|max:255',
        ]);

        // Step 2: Find customer by email
        $customer = Customer::where(
            'email',
            strtolower(trim($validated['email']))
        )->first();

        // Step 3: Check customer exists
        if (! $customer) {
            return response()->json([
                'message' => 'Customer not found.',
            ], 404);
        }

        // Step 4: Fetch customer orders with related data
        $orders = $customer->orders()
            ->with([
                'items:id,order_id,product_id,quantity,unit_price,tax_percentage,line_subtotal,tax_amount,line_total',
                'items.product:id,name,code',
            ])
            ->latest()
            ->paginate(10);

        // Step 5: Return response
        return response()->json([
            'message' => 'Customer order history retrieved successfully.',
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
            ],
            'orders' => $orders,
        ], 200);
    }

    public function lookupCustomer(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255',
        ]);

        $customer = Customer::where(
            'email',
            strtolower(trim($validated['email']))
        )->first();

        if (! $customer) {
            return response()->json([
                'message' => 'Customer not found.',
            ], 404);
        }

        return response()->json([
            'message' => 'Customer found.',
            'data' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
            ],
        ]);
    }
}
