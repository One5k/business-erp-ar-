<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Http\RedirectResponse;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::latest()->paginate(10);
        return Inertia::render('Products/Index', [
            'products' => $products,
            'successMessage' => session('success'),
        ]);
    }

    public function create()
    {
        return Inertia::render('Products/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'description'    => 'nullable|string',
            'type'           => 'required|in:product,service',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price'     => 'required|numeric|min:0',
            'quantity'       => 'required_if:type,product|numeric|min:0',
        ]);

        if ($validated['type'] === 'service') {
            $validated['quantity'] = 0; // الخدمات ليس لها كمية
        }

        Product::create($validated);

        return redirect()->route('products.index')->with('success', 'تم إضافة المنتج/الخدمة بنجاح.');
    }

    public function edit(Product $product)
    {
        return Inertia::render('Products/Edit', [
            'product' => $product
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'description'    => 'nullable|string',
            'type'           => 'required|in:product,service',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price'     => 'required|numeric|min:0',
            'quantity'       => 'required_if:type,product|numeric|min:0',
        ]);

        if ($validated['type'] === 'service') {
            $validated['quantity'] = 0; // الخدمات ليس لها كمية
        }
        
        $product->update($validated);

        return redirect()->route('products.index')->with('success', 'تم تعديل المنتج/الخدمة بنجاح.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();
        return redirect()->route('products.index')->with('success', 'تم حذف المنتج/الخدمة بنجاح.');
    }
}