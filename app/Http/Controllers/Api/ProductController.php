<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function lowStock(Request $request)
    {
        // Step 1: Validate optional threshold override
        $validated = $request->validate([
            'threshold' => 'sometimes|integer|min:0|max:1000000',
        ]);

        // Step 2: Resolve threshold from request or config
        $threshold = (int) ($validated['threshold'] ?? config('inventory.low_stock_threshold', 10));

        // Step 3: Fetch products below the threshold
        $products = Product::select([
            'id',
            'name',
            'code',
            'price',
            'tax_percentage',
            'stock_quantity',
        ])
            ->lowStock($threshold)
            ->orderBy('stock_quantity', 'asc')
            ->get();

        // Step 4: Return JSON response
        return response()->json([
            'message' => 'Low-stock products retrieved successfully.',
            'threshold' => $threshold,
            'total_products' => $products->count(),
            'data' => $products,
        ], 200);
    }
}
