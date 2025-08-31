<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Payment;
use App\Settings\GeneralSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class POSController extends Controller
{
    public function index(Request $request): Response
    {
        // البحث عن المنتجات
        $products = Product::query()
            ->when($request->input('search'), function ($query, $search) {
                $query->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
            })
            ->where(function ($query) {
                $query->where('type', 'product')->where('quantity', '>', 0)
                      ->orWhere('type', 'service');
            })
            ->orderBy('name')
            ->take(20)
            ->get(['id', 'name', 'sale_price', 'quantity', 'type', 'description']);

        // احصائيات سريعة لليوم
        $todayStats = [
            'sales_count' => Invoice::whereDate('invoice_date', today())->count(),
            'sales_amount' => Invoice::where('status', 'paid')->whereDate('invoice_date', today())->sum('total'),
            'products_sold' => DB::table('invoice_items')
                ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
                ->where('invoices.status', 'paid')
                ->whereDate('invoices.invoice_date', today())
                ->sum('invoice_items.quantity'),
        ];

        // العملاء المتكررين - إصلاح الخطأ هنا
        $frequentCustomers = Customer::select('customers.id', 'customers.name', 'customers.phone')
            ->join('invoices', 'customers.id', '=', 'invoices.customer_id')
            ->groupBy('customers.id', 'customers.name', 'customers.phone') // إضافة جميع الحقول المحددة
            ->orderByRaw('COUNT(invoices.id) DESC')
            ->take(10)
            ->get();

        // المنتجات الأكثر مبيعاً اليوم
        $topProducts = DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->join('products', 'invoice_items.product_id', '=', 'products.id')
            ->where('invoices.status', 'paid')
            ->whereDate('invoices.invoice_date', today())
            ->select('products.name', DB::raw('SUM(invoice_items.quantity) as total_sold'))
            ->groupBy('products.id', 'products.name')
            ->orderBy('total_sold', 'desc')
            ->take(5)
            ->get();

        return Inertia::render('POS/Index', [
            'products' => $products,
            'todayStats' => $todayStats,
            'frequentCustomers' => $frequentCustomers,
            'topProducts' => $topProducts,
            'filters' => ['search' => $request->input('search')],
        ]);
    }

    public function searchProducts(Request $request)
    {
        $search = $request->input('q', '');
        
        $products = Product::where('name', 'like', "%{$search}%")
            ->orWhere('description', 'like', "%{$search}%")
            ->where(function ($query) {
                $query->where('type', 'product')->where('quantity', '>', 0)
                      ->orWhere('type', 'service');
            })
            ->take(10)
            ->get(['id', 'name', 'sale_price', 'quantity', 'type']);

        return response()->json($products);
    }

    public function searchCustomers(Request $request)
    {
        $search = $request->input('q', '');
        
        $customers = Customer::where('name', 'like', "%{$search}%")
            ->orWhere('phone', 'like', "%{$search}%")
            ->orWhere('email', 'like', "%{$search}%")
            ->take(10)
            ->get(['id', 'name', 'phone', 'email']);

        return response()->json($customers);
    }

    public function quickSale(Request $request, GeneralSettings $settings): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'customer_name' => 'required_without:customer_id|string|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'subtotal' => 'required|numeric|min:0',
            'discount_value' => 'required|numeric|min:0',
            'tax_value' => 'required|numeric|min:0',
            'total' => 'required|numeric|min:0',
            'payment_method' => 'required|string',
            'amount_paid' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        try {
            DB::transaction(function () use ($validated, $settings) {
                // إنشاء عميل جديد إذا لم يكن موجود
                $customerId = $validated['customer_id'];
                if (!$customerId && $validated['customer_name']) {
                    $customer = Customer::create([
                        'name' => $validated['customer_name'],
                        'phone' => $validated['customer_phone'] ?? null,
                    ]);
                    $customerId = $customer->id;
                }

                // إنشاء الفاتورة
                $invoice = Invoice::create([
                    'customer_id' => $customerId,
                    'invoice_date' => now()->toDateString(),
                    'due_date' => now()->toDateString(),
                    'notes' => $validated['notes'],
                    'subtotal' => $validated['subtotal'],
                    'discount_value' => $validated['discount_value'],
                    'tax_value' => $validated['tax_value'],
                    'total' => $validated['total'],
                    'invoice_number' => $settings->invoice_prefix . (Invoice::max('id') + 1001),
                    'paid_amount' => $validated['amount_paid'],
                    'status' => $validated['amount_paid'] >= $validated['total'] ? 'paid' : 'partial',
                    'source' => 'pos', // تمييز فواتير نقاط البيع
                ]);

                // إضافة العناصر
                foreach ($validated['items'] as $itemData) {
                    $product = Product::find($itemData['product_id']);
                    
                    // التحقق من توفر الكمية للمنتجات فقط
                    if ($product->type === 'product' && $product->quantity < $itemData['quantity']) {
                        throw new \Exception("الكمية المطلوبة للمنتج '{$product->name}' غير متوفرة");
                    }

                    $invoice->items()->create([
                        'product_id' => $product->id,
                        'quantity' => $itemData['quantity'],
                        'unit_price' => $itemData['unit_price'],
                        'total' => $itemData['unit_price'] * $itemData['quantity'],
                    ]);

                    // تقليل المخزون للمنتجات فقط
                    if ($product->type === 'product') {
                        $product->decrement('quantity', $itemData['quantity']);
                    }
                }

                // تسجيل الدفعة إذا تم الدفع
                if ($validated['amount_paid'] > 0) {
                    Payment::create([
                        'invoice_id' => $invoice->id,
                        'amount' => $validated['amount_paid'],
                        'payment_date' => now()->toDateString(),
                        'payment_method' => $validated['payment_method'],
                        'notes' => 'دفعة من نقاط البيع',
                    ]);
                }

                session()->flash('pos_invoice_id', $invoice->id);
            });

            return redirect()->route('pos.index')->with('success', 'تم إتمام البيع بنجاح');
        } catch (\Exception $e) {
            return redirect()->route('pos.index')->with('error', $e->getMessage());
        }
    }

    public function receipt($invoiceId)
    {
        $invoice = Invoice::with(['customer', 'items.product', 'payments'])
            ->where('source', 'pos')
            ->findOrFail($invoiceId);

        return Inertia::render('POS/Receipt', [
            'invoice' => $invoice,
        ]);
    }

    public function hold(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array',
            'customer_id' => 'nullable|exists:customers,id',
            'notes' => 'nullable|string',
        ]);

        // حفظ في session أو قاعدة بيانات مؤقتة
        $holdId = 'hold_' . time();
        session()->put("pos_hold_{$holdId}", $validated);

        return response()->json(['hold_id' => $holdId, 'message' => 'تم حفظ البيع المؤجل']);
    }

    public function getHolds()
    {
        $holds = [];
        foreach (session()->all() as $key => $value) {
            if (strpos($key, 'pos_hold_') === 0) {
                $holdId = str_replace('pos_hold_', '', $key);
                $holds[$holdId] = $value;
            }
        }

        return response()->json($holds);
    }

    public function resumeHold($holdId)
    {
        $holdData = session()->get("pos_hold_{$holdId}");
        if (!$holdData) {
            return response()->json(['error' => 'البيع المؤجل غير موجود'], 404);
        }

        session()->forget("pos_hold_{$holdId}");
        return response()->json($holdData);
    }
}
