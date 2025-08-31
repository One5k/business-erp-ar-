<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class GeneralSettings extends Settings
{
    // معلومات الشركة الأساسية
    public string $company_name;
    public ?string $company_logo;
    public ?string $company_email;
    public ?string $company_phone;
    public ?string $company_address;
    public ?string $company_website;
    public ?string $company_description;
    
    // الإعدادات المالية والضريبية
    public float $default_tax_rate;
    public string $default_currency;
    public string $currency_symbol;
    public string $currency_position; // before, after
    public int $decimal_places;
    
    // إعدادات الفواتير والمستندات
    public string $invoice_prefix;
    public string $quotation_prefix;
    public string $purchase_prefix;
    public ?string $invoice_footer;
    public ?string $invoice_terms;
    public bool $auto_invoice_number;
    
    // إعدادات المخزون والتنبيهات
    public int $low_stock_threshold;
    public bool $enable_stock_alerts;
    public bool $auto_reduce_stock;
    public bool $allow_negative_stock;
    
    // إعدادات النظام والواجهة
    public string $default_language;
    public string $timezone;
    public string $date_format;
    public string $time_format;
    public bool $rtl_mode;
    
    // إعدادات الإشعارات
    public bool $email_notifications;
    public bool $sms_notifications;
    public ?string $notification_email;
    public bool $daily_reports;
    public bool $weekly_reports;
    
    // إعدادات البيانات والنسخ الاحتياطي
    public bool $auto_backup;
    public int $backup_retention_days;
    public bool $activity_logging;
    public int $activity_log_retention_days;
    
    // إعدادات الأمان
    public bool $force_https;
    public bool $two_factor_auth;
    public int $session_timeout;
    public bool $login_attempts_limit;
    public int $max_login_attempts;

    public static function group(): string
    {
        return 'general';
    }
}
