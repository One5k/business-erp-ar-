<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;

class PurchaseController extends Controller
{
    public function index()
    {
        return Inertia::render('Purchases/Index', [
            'purchases' => Purchase::with('supplier')->latest()->paginate(10),
        ]);
    }

    public function create(Request $request)
    {
        return Inertia::render('Purchases/Create', [
            'suppliers' => Supplier::query()
                ->when($request->input('search_supplier'), fn($q, $s) => $q->where('name', 'like', "%{$s}%"))
                ->limit(10)->get(['id', 'name']),
            'products' => Product::query()
                ->when($request->input('search_product'), fn($q, $s) => $q->where('name', 'like', "%{$s}%"))
                ->where('type', 'product')
                ->limit(10)->get(['id', 'name', 'purchase_price']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_date' => 'required|date',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'total' => 'required|numeric|min:0',
            'update_purchase_price' => 'required|boolean',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $purchase = Purchase::create([
                'supplier_id' => $validated['supplier_id'],
                'purchase_date' => $validated['purchase_date'],
                'notes' => $validated['notes'],
                'total' => $validated['total'],
                'purchase_number' => 'PUR-' . (Purchase::max('id') + 1001),
                'status' => 'received',
            ]);

            foreach ($validated['items'] as $itemData) {
                $purchase->items()->create([
                    'product_id' => $itemData['product_id'],
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                    'total' => $itemData['quantity'] * $itemData['unit_price'],
                ]);
                
                $product = Product::find($itemData['product_id']);
                
                $product->increment('quantity', $itemData['quantity']);

                if ($request->input('update_purchase_price')) {
                    $product->update(['purchase_price' => $itemData['unit_price']]);
                }
            }

            $purchaseCategory = ExpenseCategory::firstOrCreate(
                ['name' => 'فواتير المشتريات'],
                ['description' => 'المصروفات الناتجة عن فواتير الشراء المسجلة في النظام.']
            );

            Expense::create([
                'expense_category_id' => $purchaseCategory->id,
                'expense_date' => $purchase->purchase_date,
                'amount' => $purchase->total,
                'description' => "فاتورة شراء من المورد: " . $purchase->supplier->name . " (رقم: " . $purchase->purchase_number . ")",
            ]);
        });

        return redirect()->route('purchases.index')->with('success', 'تم تسجيل فاتورة الشراء وزيادة المخزون وتسجيل المصروف بنجاح.');
    }

    public function show(Purchase $purchase)
    {
        $purchase->load('supplier', 'items.product');
        return Inertia::render('Purchases/Show', [
            'purchase' => $purchase,
        ]);
    }
}