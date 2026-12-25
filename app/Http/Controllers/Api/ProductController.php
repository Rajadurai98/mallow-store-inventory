<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LowStockRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function lowStock(LowStockRequest $request): JsonResponse
    {
        $threshold = (int) ($request->validated('threshold') ?? config('inventory.low_stock_threshold', 10));

        $products = Product::catalogColumns()
            ->lowStock($threshold)
            ->orderBy('stock_quantity', 'asc')
            ->get();

        return response()->json([
            'message' => 'Low-stock products retrieved successfully.',
            'threshold' => $threshold,
            'total_products' => $products->count(),
            'data' => $products,
        ]);
    }
}
