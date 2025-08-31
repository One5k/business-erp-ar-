<?php

namespace App\Http\Controllers;

use App\Models\Quotation;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use App\Settings\GeneralSettings; // <-- تم التأكد من وجودها

class QuotationController extends Controller
{
    public function index()
    {
        return Inertia::render('Quotations/Index', [
            'quotations' => Quotation::with('customer')->latest()->paginate(10),
        ]);
    }

    public function create(Request $request)
    {
        // نفس منطق البحث من الفواتير
        return Inertia::render('Quotations/Create', [
            'customers' => Customer::query()
                ->when($request->input('search_customer'), fn($q, $s) => $q->where('name', 'like', "%{$s}%"))
                ->limit(10)->get(['id', 'name']),
            'products' => Product::query()
                ->when($request->input('search_product'), fn($q, $s) => $q->where('name', 'like', "%{$s}%"))
                ->limit(10)->get(['id', 'name', 'sale_price', 'quantity', 'type']),
        ]);
    }

    public function store(Request $request, GeneralSettings $settings): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'quotation_date' => 'required|date',
            'expiry_date' => 'required|date|after_or_equal:quotation_date',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:1',
            'subtotal' => 'required|numeric',
            'total' => 'required|numeric',
            'discount_value' => 'required|numeric',
            'tax_value' => 'required|numeric',
        ]);

        DB::transaction(function () use ($validated, $settings) {
            $quotation = Quotation::create([
                // ... (باقي الحقول)
                'quotation_number' => $settings->quotation_prefix . (Quotation::max('id') + 1001), // <-- تم التعديل
                'status' => 'draft',
            ]);

            foreach ($validated['items'] as $itemData) {
                $product = Product::find($itemData['product_id']);
                $quotation->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $product->sale_price,
                    'total' => $product->sale_price * $itemData['quantity'],
                ]);
            }
        });

        return redirect()->route('quotations.index')->with('success', 'تم إنشاء عرض السعر بنجاح.');
    }

    public function show(Quotation $quotation)
    {
        $quotation->load('customer', 'items.product');
        return Inertia::render('Quotations/Show', [
            'quotation' => $quotation,
        ]);
    }

     public function convertToInvoice(Quotation $quotation, GeneralSettings $settings): RedirectResponse
    {
        if ($quotation->status !== 'accepted') {
             return back()->with('error', 'يمكن فقط تحويل عروض الأسعار المقبولة.');
        }

        $invoice = DB::transaction(function () use ($quotation, $settings) {
            $newInvoice = Invoice::create([
                'customer_id' => $quotation->customer_id,
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(14)->toDateString(),
                'notes' => "تم إنشاؤها من عرض السعر: " . $quotation->quotation_number . "\n" . $quotation->notes,
                'subtotal' => $quotation->subtotal,
                'total' => $quotation->total,
                'discount_value' => $quotation->discount_value,
                'tax_value' => $quotation->tax_value,
                'invoice_number' => $settings->invoice_prefix . (Invoice::max('id') + 1001), // <-- تم التعديل
                'status' => 'unpaid',
            ]);

            foreach ($quotation->items as $item) {
                $newInvoice->items()->create([
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'total' => $item->total,
                ]);
                $product = Product::find($item->product_id);
                if ($product->type === 'product') {
                    $product->decrement('quantity', $item->quantity);
                }
            }
            return $newInvoice;
        });
        
        return redirect()->route('invoices.show', $invoice->id)->with('success', 'تم تحويل عرض السعر إلى فاتورة بنجاح.');
    }

    public function updateStatus(Request $request, Quotation $quotation): RedirectResponse
    {
        $request->validate(['status' => 'required|in:draft,sent,accepted,rejected']);
        $quotation->update(['status' => $request->status]);
        return back()->with('success', 'تم تحديث حالة عرض السعر.');
    }
}