<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    /**
     * Display a list of sales for the tenant.
     */
    public function index()
    {
        $sales = Sale::with('product')->orderBy('sold_at', 'desc')->get();

        return view('sales.index', [
            'sales' => $sales,
        ]);
    }

    /**
     * Show the form to record a new sale.
     */
    public function create()
    {
        $products = Product::orderBy('name')->get();

        return view('sales.create', [
            'products' => $products,
        ]);
    }

    /**
     * Save a new sale record to the tenant database.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'sold_at' => ['required', 'date'],
        ]);

        Sale::create($validated);

        return redirect()->route('sales.index')->with('success', 'Sale recorded successfully.');
    }
}
