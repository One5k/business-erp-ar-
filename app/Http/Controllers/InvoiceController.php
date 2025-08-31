<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use App\Settings\GeneralSettings;

class InvoiceController extends Controller
{
    public function index()
    {
        $invoices = Invoice::with('customer')
            ->invoices() // فقط الفواتير العادية
            ->latest()
            ->paginate(10);

        return Inertia::render('Invoices/Index', [
            'invoices' => $invoices,
        ]);
    }

    public function create(Request $request)
    {
        return Inertia::render('Invoices/Create', [
            'customers' => Customer::query()
                ->when($request->input('search_customer'), function ($query, $search) {
                    $query->where('name', 'like', "%{$search}%")
                          ->orWhere('email', 'like', "%{$search}%");
                })
                ->limit(10)
                ->get(['id', 'name']),

            'products' => Product::query()
                ->when($request->input('search_product'), function ($query, $search) {
                    $query->where('name', 'like', "%{$search}%");
                })
                ->limit(10)
                ->where(function ($query) {
                    $query->where('type', 'product')->where('quantity', '>', 0)
                          ->orWhere('type', 'service');
                })
                ->get(['id', 'name', 'sale_price', 'quantity', 'type']),
        ]);
    }

    public function store(Request $request, GeneralSettings $settings): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id'       => 'required|exists:customers,id',
            'invoice_date'      => 'required|date',
            'due_date'          => 'required|date|after_or_equal:invoice_date',
            'notes'             => 'nullable|string',
            'items'             => 'required|array|min:1',
            'items.*.product_id'=> 'required|exists:products,id',
            'items.*.quantity'  => 'required|numeric|min:1',
            'discount_value'    => 'required|numeric|min:0',
            'tax_value'         => 'required|numeric|min:0',
            'subtotal'          => 'required|numeric|min:0',
            'total'             => 'required|numeric|min:0',
        ]);
        
        DB::transaction(function () use ($validated, $request, $settings) {
            $invoice = Invoice::create([
                'customer_id'       => $validated['customer_id'],
                'invoice_date'      => $validated['invoice_date'],
                'due_date'          => $validated['due_date'],
                'notes'             => $validated['notes'],
                'subtotal'          => $validated['subtotal'],
                'discount_value'    => $validated['discount_value'],
                'tax_value'         => $validated['tax_value'],
                'total'             => $validated['total'],
                'invoice_number'    => $settings->invoice_prefix . (Invoice::max('id') + 1001),
                'paid_amount'       => 0,
                'status'            => 'draft', // دائماً تبدأ كمسودة
                'type'              => 'invoice',
            ]);

            foreach ($validated['items'] as $itemData) {
                $product = Product::find($itemData['product_id']);
                if ($product->type === 'product' && $product->quantity < $itemData['quantity']) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items' => "الكمية المطلوبة للمنتج '{$product->name}' غير متوفرة في المخزون.",
                    ]);
                }

                $invoice->items()->create([
                    'product_id' => $product->id,
                    'quantity'   => $itemData['quantity'],
                    'unit_price' => $product->sale_price,
                    'total'      => $product->sale_price * $itemData['quantity'],
                ]);

                // لا نقلل المخزون حتى يتم إرسال الفاتورة
            }
        });

        return redirect()->route('invoices.index')->with('success', 'تم إنشاء الفاتورة كمسودة بنجاح.');
    }

    public function show(Invoice $invoice)
    {
        $invoice->load('customer', 'items.product', 'payments', 'creditNotes');
        return Inertia::render('Invoices/Show', [
            'invoice' => $invoice,
            'canEdit' => $invoice->canBeEdited(),
            'canDelete' => $invoice->canBeDeleted(),
            'canVoid' => $invoice->canBeVoided(),
        ]);
    }

    public function edit(Invoice $invoice)
    {
        // فقط المسودات غير المدفوعة يمكن تعديلها
        if (!$invoice->canBeEdited()) {
            return back()->with('error', 'لا يمكن تعديل هذه الفاتورة. فقط المسودات غير المدفوعة قابلة للتعديل.');
        }

        $invoice->load('customer', 'items.product');
        
        return Inertia::render('Invoices/Edit', [
            'invoice' => $invoice,
            'customers' => Customer::all(['id', 'name']),
            'products' => Product::where(function ($query) {
                $query->where('type', 'product')->where('quantity', '>', 0)
                      ->orWhere('type', 'service');
            })->get(['id', 'name', 'sale_price', 'quantity', 'type']),
        ]);
    }

    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        // التحقق من إمكانية التعديل
        if (!$invoice->canBeEdited()) {
            return back()->with('error', 'لا يمكن تعديل هذه الفاتورة. فقط المسودات غير المدفوعة قابلة للتعديل.');
        }

        $validated = $request->validate([
            'customer_id'       => 'required|exists:customers,id',
            'invoice_date'      => 'required|date',
            'due_date'          => 'required|date|after_or_equal:invoice_date',
            'notes'             => 'nullable|string',
            'items'             => 'required|array|min:1',
            'items.*.product_id'=> 'required|exists:products,id',
            'items.*.quantity'  => 'required|numeric|min:1',
            'discount_value'    => 'required|numeric|min:0',
            'tax_value'         => 'required|numeric|min:0',
            'subtotal'          => 'required|numeric|min:0',
            'total'             => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($validated, $invoice) {
            // حذف العناصر القديمة (المخزون لم يتأثر بعد)
            $invoice->items()->delete();

            // تحديث الفاتورة
            $invoice->update([
                'customer_id'       => $validated['customer_id'],
                'invoice_date'      => $validated['invoice_date'],
                'due_date'          => $validated['due_date'],
                'notes'             => $validated['notes'],
                'subtotal'          => $validated['subtotal'],
                'discount_value'    => $validated['discount_value'],
                'tax_value'         => $validated['tax_value'],
                'total'             => $validated['total'],
            ]);

            // إضافة العناصر الجديدة
            foreach ($validated['items'] as $itemData) {
                $product = Product::find($itemData['product_id']);
                if ($product->type === 'product' && $product->quantity < $itemData['quantity']) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items' => "الكمية المطلوبة للمنتج '{$product->name}' غير متوفرة في المخزون.",
                    ]);
                }

                $invoice->items()->create([
                    'product_id' => $product->id,
                    'quantity'   => $itemData['quantity'],
                    'unit_price' => $product->sale_price,
                    'total'      => $product->sale_price * $itemData['quantity'],
                ]);
            }
        });

        return redirect()->route('invoices.index')->with('success', 'تم تحديث الفاتورة بنجاح.');
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        // فقط المسودات غير المرسلة وغير المدفوعة يمكن حذفها (soft delete)
        if (!$invoice->canBeDeleted()) {
            return back()->with('error', 'لا يمكن حذف هذه الفاتورة. فقط المسودات غير المرسلة وغير المدفوعة قابلة للحذف.');
        }

        DB::transaction(function () use ($invoice) {
            // حذف العناصر
            $invoice->items()->delete();
            
            // Soft delete للفاتورة
            $invoice->delete();
        });

        return redirect()->route('invoices.index')->with('success', 'تم حذف الفاتورة بنجاح.');
    }

    // إرسال الفاتورة (تأكيدها)
    public function send(Invoice $invoice): RedirectResponse
    {
        if (!$invoice->isDraft()) {
            return back()->with('error', 'يمكن فقط إرسال الفواتير في حالة المسودة.');
        }

        DB::transaction(function () use ($invoice) {
            // تقليل المخزون عند الإرسال
            foreach ($invoice->items as $item) {
                if ($item->product->type === 'product') {
                    $item->product->decrement('quantity', $item->quantity);
                }
            }

            // تغيير حالة الفاتورة
            $invoice->markAsSent();
        });

        return back()->with('success', 'تم إرسال الفاتورة وتأكيدها بنجاح.');
    }

    // إلغاء الفاتورة
    public function void(Request $request, Invoice $invoice): RedirectResponse
    {
        if (!$invoice->canBeVoided()) {
            return back()->with('error', 'لا يمكن إلغاء هذه الفاتورة.');
        }

        $validated = $request->validate([
            'void_reason' => 'required|string|max:500',
        ]);

        $invoice->markAsVoid($validated['void_reason']);

        return back()->with('success', 'تم إلغاء الفاتورة وإرجاع المخزون بنجاح.');
    }

    // إنشاء credit note
    public function createCreditNote(Invoice $invoice)
    {
        if (!$invoice->isPaid()) {
            return back()->with('error', 'يمكن فقط إنشاء إشعار دائن للفواتير المدفوعة.');
        }

        return Inertia::render('Invoices/CreateCreditNote', [
            'originalInvoice' => $invoice->load('customer', 'items.product'),
        ]);
    }

    // حفظ credit note
    public function storeCreditNote(Request $request, Invoice $originalInvoice, GeneralSettings $settings): RedirectResponse
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'reason' => 'required|string|max:500',
            'subtotal' => 'required|numeric|min:0',
            'discount_value' => 'required|numeric|min:0',
            'tax_value' => 'required|numeric|min:0',
            'total' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($validated, $originalInvoice, $settings) {
            // إنشاء credit note
            $creditNote = Invoice::create([
                'customer_id' => $originalInvoice->customer_id,
                'original_invoice_id' => $originalInvoice->id,
                'type' => 'credit_note',
                'invoice_number' => 'CN-' . (Invoice::where('type', 'credit_note')->max('id') + 1001),
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->toDateString(),
                'subtotal' => $validated['subtotal'],
                'discount_value' => $validated['discount_value'],
                'tax_value' => $validated['tax_value'],
                'total' => $validated['total'],
                'paid_amount' => $validated['total'], // credit note يعتبر مدفوع تلقائياً
                'status' => 'paid',
                'notes' => "إشعار دائن للفاتورة {$originalInvoice->invoice_number} - السبب: {$validated['reason']}",
            ]);

            // إضافة العناصر
            foreach ($validated['items'] as $itemData) {
                $creditNote->items()->create([
                    'product_id' => $itemData['product_id'],
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                    'total' => $itemData['unit_price'] * $itemData['quantity'],
                ]);

                // إرجاع المخزون
                $product = Product::find($itemData['product_id']);
                if ($product->type === 'product') {
                    $product->increment('quantity', $itemData['quantity']);
                }
            }
        });

        return redirect()->route('invoices.index')->with('success', 'تم إنشاء إشعار الدائن بنجاح.');
    }
}
