<?php

namespace App\Http\Controllers;

use App\Models\Product;

class BillingController extends Controller
{
    public function index()
    {
        $products = Product::select(
            'id',
            'name',
            'code',
            'price',
            'tax_percentage',
            'stock_quantity'
        )
            ->where('stock_quantity', '>', 0)
            ->orderBy('name')
            ->get();

        $lowStockThreshold = (int) config('inventory.low_stock_threshold', 10);

        return view('billing.index', compact('products', 'lowStockThreshold'));
    }
}
