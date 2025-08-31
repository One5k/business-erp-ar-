<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function __construct()
    {
        // تم نقل صلاحيات الحماية إلى ملف المسارات
    }
    
    public function index(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());

        $invoices = Invoice::with('customer')
            ->where('status', 'paid')
            ->whereBetween('invoice_date', [$startDate, $endDate])
            ->latest()
            ->get();

        $expenses = Expense::with('category')
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->latest()
            ->get();

        $totalRevenue = $invoices->sum('total');
        $totalExpenses = $expenses->sum('amount');
        $netProfit = $totalRevenue - $totalExpenses;

        return Inertia::render('Reports/Index', [
            'filters' => ['start_date' => $startDate, 'end_date' => $endDate],
            'reports' => [
                'invoices' => $invoices,
                'expenses' => $expenses,
                'summary' => [
                    'totalRevenue' => $totalRevenue,
                    'totalExpenses' => $totalExpenses,
                    'netProfit' => $netProfit,
                ],
            ],
        ]);
    }

    public function customerStatement(Request $request)
    {
        $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $customers = Customer::query()
            ->when($request->input('search_customer'), fn($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->limit(10)->get(['id', 'name']);

        $transactions = collect([]);
        $openingBalance = 0;
        $selectedCustomer = null;

        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());

        if ($request->filled('customer_id')) {
            $customerId = $request->input('customer_id');
            
            $selectedCustomer = Customer::find($customerId);

            // حساب الرصيد الافتتاحي
            $invoicesBefore = Invoice::where('customer_id', $customerId)->where('invoice_date', '<', $startDate)->sum('total');
            $paymentsBefore = Payment::whereHas('invoice', fn($q) => $q->where('customer_id', $customerId))->where('payment_date', '<', $startDate)->sum('amount');
            $openingBalance = $invoicesBefore - $paymentsBefore;

            // جلب الفواتير خلال الفترة
            $invoices = Invoice::where('customer_id', $customerId)
                ->whereBetween('invoice_date', [$startDate, $endDate])
                ->get()->map(function ($invoice) {
                    return [
                        'date' => $invoice->invoice_date,
                        'description' => 'فاتورة #' . $invoice->invoice_number,
                        'debit' => $invoice->total,
                        'credit' => 0,
                        'type' => 'invoice',
                    ];
                });
            
            // جلب المدفوعات خلال الفترة
            $payments = Payment::whereHas('invoice', fn($q) => $q->where('customer_id', $customerId))
                ->whereBetween('payment_date', [$startDate, $endDate])
                ->with('invoice:id,invoice_number')
                ->get()->map(function ($payment) {
                    return [
                        'date' => $payment->payment_date,
                        'description' => 'دفعة للفاتورة #' . $payment->invoice->invoice_number,
                        'debit' => 0,
                        'credit' => $payment->amount,
                        'type' => 'payment',
                    ];
                });
            
            $transactions = $invoices->concat($payments)->sortBy('date');
        }

        return Inertia::render('Reports/CustomerStatement', [
            'filters' => $request->only(['customer_id', 'start_date', 'end_date']),
            'customers' => $customers,
            'selectedCustomer' => $selectedCustomer,
            'openingBalance' => $openingBalance,
            'transactions' => $transactions->values()->all(),
        ]);
    }
}