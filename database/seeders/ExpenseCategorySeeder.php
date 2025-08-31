<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ExpenseCategory;

class ExpenseCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        ExpenseCategory::firstOrCreate(
            ['name' => 'فواتير المشتريات'],
            ['description' => 'المصروفات الناتجة عن فواتير الشراء المسجلة في النظام.']
        );
        
        ExpenseCategory::firstOrCreate(
            ['name' => 'رواتب وأجور'],
            ['description' => 'رواتب الموظفين الشهرية.']
        );

        ExpenseCategory::firstOrCreate(
            ['name' => 'إيجار ومرافق'],
            ['description' => 'مصروفات إيجار المكتب وفواتير الكهرباء والماء.']
        );
    }
}