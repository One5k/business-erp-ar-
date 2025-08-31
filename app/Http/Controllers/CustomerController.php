<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index()
    {
        $customers = Customer::latest()->paginate(10); // <-- سنضيف ترقيم الصفحات هنا
        return Inertia::render('Customers/Index', [
            'customers' => $customers,
            // نمرر رسالة النجاح إلى الواجهة الأمامية إذا كانت موجودة
            'successMessage' => session('success'), 
        ]);
    }

    public function create()
    {
        return Inertia::render('Customers/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'    => 'required|string|max:255',
            'email'   => 'nullable|email|max:255|unique:customers,email',
            'phone'   => 'nullable|string|max:20',
            'address' => 'nullable|string',
        ]);
        Customer::create($validated);

        // /// الجزء المعدل ///
        return redirect()->route('customers.index')->with('success', 'تم إضافة العميل بنجاح.');
    }

    public function edit(Customer $customer)
    {
        return Inertia::render('Customers/Edit', [
            'customer' => $customer
        ]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            'name'    => 'required|string|max:255',
            'phone'   => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'email'   => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('customers')->ignore($customer->id),
            ],
        ]);
        $customer->update($validated);

        // /// الجزء المعدل ///
        return redirect()->route('customers.index')->with('success', 'تم تعديل بيانات العميل بنجاح.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        // /// الجزء المعدل ///
        return redirect()->route('customers.index')->with('success', 'تم حذف العميل بنجاح.');
    }
}