<?php

namespace App\Http\Controllers;

use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;

class ExpenseCategoryController extends Controller
{
    /**
     * عرض قائمة بكل التصنيفات
     */
    public function index(): Response
    {
        return Inertia::render('ExpenseCategories/Index', [
            'categories' => ExpenseCategory::latest()->paginate(10),
        ]);
    }

    /**
     * عرض نموذج إنشاء تصنيف جديد
     */
    public function create(): Response
    {
        return Inertia::render('ExpenseCategories/Create');
    }

    /**
     * تخزين التصنيف الجديد في قاعدة البيانات
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:expense_categories,name',
            'description' => 'nullable|string',
        ]);

        ExpenseCategory::create($validated);

        return redirect()->route('expense-categories.index')->with('success', 'تم إنشاء التصنيف بنجاح.');
    }

    /**
     * عرض نموذج تعديل تصنيف موجود
     */
    public function edit(ExpenseCategory $expenseCategory): Response
    {
        return Inertia::render('ExpenseCategories/Edit', [
            'category' => $expenseCategory,
        ]);
    }

    /**
     * تحديث التصنيف في قاعدة البيانات
     */
    public function update(Request $request, ExpenseCategory $expenseCategory): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:expense_categories,name,' . $expenseCategory->id,
            'description' => 'nullable|string',
        ]);

        $expenseCategory->update($validated);

        return redirect()->route('expense-categories.index')->with('success', 'تم تحديث التصنيف بنجاح.');
    }

    /**
     * حذف التصنيف من قاعدة البيانات
     */
    public function destroy(ExpenseCategory $expenseCategory): RedirectResponse
    {
        $expenseCategory->delete();

        return redirect()->route('expense-categories.index')->with('success', 'تم حذف التصنيف بنجاح.');
    }
}