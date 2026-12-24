<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerEmailRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Customer;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $order = $this->orderService->createOrder(
            $validated['customer'],
            $validated['items']
        );

        return response()->json([
            'message' => 'Order created successfully.',
            'data' => $order,
        ], 201);
    }

    public function history(CustomerEmailRequest $request): JsonResponse
    {
        $customer = Customer::findByEmail($request->validated('email'));

        if (! $customer) {
            return response()->json([
                'message' => 'Customer not found.',
            ], 404);
        }

        return response()->json([
            'message' => 'Customer order history retrieved successfully.',
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
            ],
            'orders' => $customer->paginatedOrderHistory(10),
        ]);
    }

    public function lookupCustomer(CustomerEmailRequest $request): JsonResponse
    {
        $customer = Customer::findByEmail($request->validated('email'));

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
