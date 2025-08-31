<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // إضافة الإعدادات الجديدة إلى جدول settings
        $newSettings = [
            // معلومات الشركة الإضافية
            'general.company_website' => null,
            'general.company_description' => null,
            
            // الإعدادات المالية
            'general.default_currency' => 'SAR',
            'general.currency_symbol' => 'ر.س',
            'general.currency_position' => 'after',
            'general.decimal_places' => 2,
            
            // إعدادات المستندات
            'general.purchase_prefix' => 'PUR-',
            'general.invoice_footer' => null,
            'general.invoice_terms' => null,
            'general.auto_invoice_number' => true,
            
            // إعدادات المخزون
            'general.low_stock_threshold' => 10,
            'general.enable_stock_alerts' => true,
            'general.auto_reduce_stock' => true,
            'general.allow_negative_stock' => false,
            
            // إعدادات النظام
            'general.default_language' => 'ar',
            'general.timezone' => 'Asia/Riyadh',
            'general.date_format' => 'Y-m-d',
            'general.time_format' => 'H:i',
            'general.rtl_mode' => true,
            
            // إعدادات الإشعارات
            'general.email_notifications' => true,
            'general.sms_notifications' => false,
            'general.notification_email' => null,
            'general.daily_reports' => false,
            'general.weekly_reports' => false,
            
            // إعدادات النسخ الاحتياطي
            'general.auto_backup' => false,
            'general.backup_retention_days' => 30,
            'general.activity_logging' => true,
            'general.activity_log_retention_days' => 90,
            
            // إعدادات الأمان
            'general.force_https' => false,
            'general.two_factor_auth' => false,
            'general.session_timeout' => 120,
            'general.login_attempts_limit' => true,
            'general.max_login_attempts' => 5,
        ];

        foreach ($newSettings as $key => $value) {
            // التحقق من عدم وجود الإعداد مسبقاً
            $exists = DB::table('settings')->where('group', 'general')->where('name', str_replace('general.', '', $key))->exists();
            
            if (!$exists) {
                DB::table('settings')->insert([
                    'group' => 'general',
                    'name' => str_replace('general.', '', $key),
                    'locked' => false,
                    'payload' => json_encode($value),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down()
    {
        // حذف الإعدادات المضافة
        $settingsToRemove = [
            'company_website', 'company_description', 'default_currency', 'currency_symbol',
            'currency_position', 'decimal_places', 'purchase_prefix', 'invoice_footer',
            'invoice_terms', 'auto_invoice_number', 'low_stock_threshold', 'enable_stock_alerts',
            'auto_reduce_stock', 'allow_negative_stock', 'default_language', 'timezone',
            'date_format', 'time_format', 'rtl_mode', 'email_notifications', 'sms_notifications',
            'notification_email', 'daily_reports', 'weekly_reports', 'auto_backup',
            'backup_retention_days', 'activity_logging', 'activity_log_retention_days',
            'force_https', 'two_factor_auth', 'session_timeout', 'login_attempts_limit',
            'max_login_attempts'
        ];

        DB::table('settings')
            ->where('group', 'general')
            ->whereIn('name', $settingsToRemove)
            ->delete();
    }
};
