<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DefaultSettingsSeeder extends Seeder
{
    public function run()
    {
        // التحقق من وجود الإعدادات الأساسية وإضافتها إذا لم تكن موجودة
        $basicSettings = [
            'company_name' => 'شركتي',
            'company_logo' => null,
            'company_email' => null,
            'company_phone' => null,
            'company_address' => null,
            'default_tax_rate' => 15.0,
            'invoice_prefix' => 'INV-',
            'quotation_prefix' => 'QUO-',
        ];

        foreach ($basicSettings as $name => $value) {
            $exists = DB::table('settings')
                ->where('group', 'general')
                ->where('name', $name)
                ->exists();

            if (!$exists) {
                DB::table('settings')->insert([
                    'group' => 'general',
                    'name' => $name,
                    'locked' => false,
                    'payload' => json_encode($value),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // الإعدادات الجديدة المضافة
        $extendedSettings = [
            'company_website' => null,
            'company_description' => null,
            'default_currency' => 'SAR',
            'currency_symbol' => 'ر.س',
            'currency_position' => 'after',
            'decimal_places' => 2,
            'purchase_prefix' => 'PUR-',
            'invoice_footer' => null,
            'invoice_terms' => null,
            'auto_invoice_number' => true,
            'low_stock_threshold' => 10,
            'enable_stock_alerts' => true,
            'auto_reduce_stock' => true,
            'allow_negative_stock' => false,
            'default_language' => 'ar',
            'timezone' => 'Asia/Riyadh',
            'date_format' => 'Y-m-d',
            'time_format' => 'H:i',
            'rtl_mode' => true,
            'email_notifications' => true,
            'sms_notifications' => false,
            'notification_email' => null,
            'daily_reports' => false,
            'weekly_reports' => false,
            'auto_backup' => false,
            'backup_retention_days' => 30,
            'activity_logging' => true,
            'activity_log_retention_days' => 90,
            'force_https' => false,
            'two_factor_auth' => false,
            'session_timeout' => 120,
            'login_attempts_limit' => true,
            'max_login_attempts' => 5,
        ];

        foreach ($extendedSettings as $name => $value) {
            $exists = DB::table('settings')
                ->where('group', 'general')
                ->where('name', $name)
                ->exists();

            if (!$exists) {
                DB::table('settings')->insert([
                    'group' => 'general',
                    'name' => $name,
                    'locked' => false,
                    'payload' => json_encode($value),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
