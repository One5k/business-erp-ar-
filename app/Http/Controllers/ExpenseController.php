<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage; // <-- استيراد للتعامل مع الملفات

class ExpenseController extends Controller
{
    /**
     * عرض قائمة بكل المصروفات
     */
    public function index(): Response
    {
        return Inertia::render('Expenses/Index', [
            'expenses' => Expense::with('category')->latest()->paginate(10),
        ]);
    }

    /**
     * عرض نموذج إنشاء مصروف جديد
     */
    public function create(): Response
    {
        return Inertia::render('Expenses/Create', [
            'categories' => ExpenseCategory::all(['id', 'name']),
        ]);
    }

    /**
     * تخزين المصروف الجديد في قاعدة البيانات
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string|max:255',
            'receipt' => 'nullable|image|max:2048', // صورة، بحد أقصى 2MB
        ]);

        if ($request->hasFile('receipt')) {
            // تخزين الملف في storage/app/public/receipts
            $path = $request->file('receipt')->store('receipts', 'public');
            $validated['receipt_path'] = $path;
        }

        Expense::create($validated);

        return redirect()->route('expenses.index')->with('success', 'تم تسجيل المصروف بنجاح.');
    }

    /**
     * عرض نموذج تعديل مصروف موجود
     */
    public function edit(Expense $expense): Response
    {
        return Inertia::render('Expenses/Edit', [
            'expense' => $expense->load('category'),
            'categories' => ExpenseCategory::all(['id', 'name']),
        ]);
    }

    /**
     * تحديث المصروف في قاعدة البيانات
     */
    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $validated = $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string|max:255',
            'receipt' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('receipt')) {
            // حذف الصورة القديمة إذا كانت موجودة
            if ($expense->receipt_path) {
                Storage::disk('public')->delete($expense->receipt_path);
            }
            // تخزين الصورة الجديدة
            $path = $request->file('receipt')->store('receipts', 'public');
            $validated['receipt_path'] = $path;
        }

        $expense->update($validated);

        return redirect()->route('expenses.index')->with('success', 'تم تحديث المصروف بنجاح.');
    }

    /**
     * حذف المصروف من قاعدة البيانات
     */
    public function destroy(Expense $expense): RedirectResponse
    {
        // حذف الصورة المرفقة إذا كانت موجودة
        if ($expense->receipt_path) {
            Storage::disk('public')->delete($expense->receipt_path);
        }
        
        $expense->delete();

        return redirect()->route('expenses.index')->with('success', 'تم حذف المصروف بنجاح.');
    }
}