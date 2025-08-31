<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;

class PaymentController extends Controller
{
    public function store(Request $request, Invoice $invoice): RedirectResponse
    {
        // حساب المبلغ المتبقي قبل إضافة الدفعة الجديدة
        $remainingAmount = $invoice->total - $invoice->paid_amount;

        $validated = $request->validate([
            'amount' => "required|numeric|min:0.01|max:{$remainingAmount}",
            'payment_date' => 'required|date',
            'payment_method' => 'required|string|max:255',
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $invoice) {
            // 1. تسجيل الدفعة الجديدة
            $invoice->payments()->create($validated);

            // 2. تحديث المبلغ المدفوع في الفاتورة
            $newPaidAmount = $invoice->paid_amount + $validated['amount'];
            $invoice->paid_amount = $newPaidAmount;

            // 3. تحديث حالة الفاتورة
            if ($newPaidAmount >= $invoice->total) {
                $invoice->status = 'paid';
            }

            $invoice->save();
        });

        return back()->with('success', 'تم تسجيل الدفعة بنجاح.');
    }
}