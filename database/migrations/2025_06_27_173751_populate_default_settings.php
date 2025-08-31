<?php

use Illuminate\Database\Migrations\Migration;
use App\Settings\GeneralSettings;

return new class extends Migration
{
    public function up(): void
    {
        // إنشاء كائن إعدادات جديد بالقيم الافتراضية وحفظه
        (new GeneralSettings([
            'company_name' => 'شركتي',
            'company_logo' => null,
            'company_email' => 'info@company.com',
            'company_phone' => '123456789',
            'company_address' => 'العنوان هنا، المدينة، الدولة',
            'default_tax_rate' => 15.0,
            'invoice_prefix' => 'INV-',
            'quotation_prefix' => 'QUO-',
        ]))->save();
    }
};