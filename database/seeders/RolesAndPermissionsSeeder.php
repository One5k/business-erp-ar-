<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // إنشاء كل الصلاحيات
        $permissions = [
            'dashboard_access', 'customers_access', 'customers_create', 'customers_edit', 'customers_delete',
            'products_access', 'products_create', 'products_edit', 'products_delete',
            'invoices_access', 'invoices_create', 'invoices_edit', 'invoices_delete',
            'expenses_access', 'expenses_create', 'expenses_edit', 'expenses_delete',
            'payments_create', 'users_access', 'users_create', 'users_edit', 'users_delete',
            'quotations_access', 'quotations_create', 'quotations_edit', 'quotations_delete',
            
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // إنشاء دور المدير الأعلى (بدون إسناد صلاحيات محددة، سيحصل عليها بشكل خاص)
        Role::create(['name' => 'Super Admin']);

        // إنشاء دور المحاسب مع صلاحياته
        Role::create(['name' => 'Accountant'])->givePermissionTo([
            'dashboard_access', 'customers_access', 'products_access', 'invoices_access',
            'invoices_create', 'invoices_edit', 'expenses_access', 'expenses_create',
            'expenses_edit', 'payments_create',
        ]);
        
        // إنشاء دور مندوب المبيعات مع صلاحياته
        Role::create(['name' => 'Salesperson'])->givePermissionTo([
            'customers_access', 'customers_create', 'invoices_access', 'invoices_create',
        ]);
    }
}