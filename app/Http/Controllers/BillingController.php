<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(): View
    {
        $products = Product::catalogColumns()
            ->inStock()
            ->orderBy('name')
            ->get();

        $lowStockThreshold = (int) config('inventory.low_stock_threshold', 10);

        return view('billing.index', compact('products', 'lowStockThreshold'));
    }
}
