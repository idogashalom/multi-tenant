<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;

class DashboardController extends Controller
{
    /**
     * Show the tenant dashboard with product and sales summaries.
     */
    public function index()
    {
        $totalProducts = Product::count();
        $totalSales = Sale::count();
        $revenue = Sale::sum('amount');

        return view('dashboard', [
            'totalProducts' => $totalProducts,
            'totalSales' => $totalSales,
            'revenue' => $revenue,
        ]);
    }
}
