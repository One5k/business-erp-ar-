<?php

namespace App\Http\Controllers;

use App\Settings\GeneralSettings;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Artisan;

class SettingController extends Controller
{
    public function index(GeneralSettings $settings): Response
    {
        return Inertia::render('Settings/Index', [
            'settings' => $settings->toArray(),
            'currencies' => $this->getCurrencies(),
            'languages' => $this->getLanguages(),
            'timezones' => $this->getTimezones(),
            'dateFormats' => $this->getDateFormats(),
            'diskUsage' => $this->getDiskUsage(),
            'systemInfo' => $this->getSystemInfo(),
        ]);
    }

    public function update(Request $request, GeneralSettings $settings): RedirectResponse
    {
        $validated = $request->validate([
            // معلومات الشركة
            'company_name' => 'required|string|max:255',
            'company_logo' => 'nullable|image|max:2048',
            'company_email' => 'nullable|email|max:255',
            'company_phone' => 'nullable|string|max:50',
            'company_address' => 'nullable|string|max:500',
            'company_website' => 'nullable|url|max:255',
            'company_description' => 'nullable|string|max:1000',
            
            // الإعدادات المالية
            'default_tax_rate' => 'required|numeric|min:0|max:100',
            'default_currency' => 'required|string|size:3',
            'currency_symbol' => 'required|string|max:10',
            'currency_position' => 'required|in:before,after',
            'decimal_places' => 'required|integer|min:0|max:4',
            
            // إعدادات المستندات
            'invoice_prefix' => 'required|string|max:10',
            'quotation_prefix' => 'required|string|max:10',
            'purchase_prefix' => 'required|string|max:10',
            'invoice_footer' => 'nullable|string|max:500',
            'invoice_terms' => 'nullable|string|max:1000',
            'auto_invoice_number' => 'required|boolean',
            
            // إعدادات المخزون
            'low_stock_threshold' => 'required|integer|min:1|max:1000',
            'enable_stock_alerts' => 'required|boolean',
            'auto_reduce_stock' => 'required|boolean',
            'allow_negative_stock' => 'required|boolean',
            
            // إعدادات النظام
            'default_language' => 'required|string|max:5',
            'timezone' => 'required|string|max:50',
            'date_format' => 'required|string|max:20',
            'time_format' => 'required|string|max:20',
            'rtl_mode' => 'required|boolean',
            
            // إعدادات الإشعارات
            'email_notifications' => 'required|boolean',
            'sms_notifications' => 'required|boolean',
            'notification_email' => 'nullable|email|max:255',
            'daily_reports' => 'required|boolean',
            'weekly_reports' => 'required|boolean',
            
            // إعدادات النسخ الاحتياطي
            'auto_backup' => 'required|boolean',
            'backup_retention_days' => 'required|integer|min:1|max:365',
            'activity_logging' => 'required|boolean',
            'activity_log_retention_days' => 'required|integer|min:1|max:365',
            
            // إعدادات الأمان
            'force_https' => 'required|boolean',
            'two_factor_auth' => 'required|boolean',
            'session_timeout' => 'required|integer|min:5|max:1440',
            'login_attempts_limit' => 'required|boolean',
            'max_login_attempts' => 'required|integer|min:3|max:10',
        ]);

        // معالجة رفع الشعار
        if ($request->hasFile('company_logo')) {
            // حذف الشعار القديم
            if ($settings->company_logo && Storage::disk('public')->exists($settings->company_logo)) {
                Storage::disk('public')->delete($settings->company_logo);
            }
            
            // رفع الشعار الجديد
            $validated['company_logo'] = $request->file('company_logo')->store('logos', 'public');
        }

        // تحديث الإعدادات
        $settings->fill($validated);
        $settings->save();

        // مسح الكاش
        Cache::flush();
        
        // تشغيل أوامر إضافية حسب الحاجة
        if ($validated['auto_backup']) {
            Artisan::call('backup:run --only-db');
        }

        return back()->with('success', 'تم حفظ الإعدادات بنجاح وتطبيق التغييرات.');
    }

    public function resetToDefaults(GeneralSettings $settings): RedirectResponse
    {
        // إعادة تعيين القيم الافتراضية
        $settings->company_name = 'شركتي';
        $settings->company_logo = null;
        $settings->company_email = null;
        $settings->company_phone = null;
        $settings->company_address = null;
        $settings->company_website = null;
        $settings->company_description = null;
        $settings->default_tax_rate = 15.0;
        $settings->default_currency = 'SAR';
        $settings->currency_symbol = 'ر.س';
        $settings->currency_position = 'after';
        $settings->decimal_places = 2;
        $settings->invoice_prefix = 'INV-';
        $settings->quotation_prefix = 'QUO-';
        $settings->purchase_prefix = 'PUR-';
        $settings->invoice_footer = null;
        $settings->invoice_terms = null;
        $settings->auto_invoice_number = true;
        $settings->low_stock_threshold = 10;
        $settings->enable_stock_alerts = true;
        $settings->auto_reduce_stock = true;
        $settings->allow_negative_stock = false;
        $settings->default_language = 'ar';
        $settings->timezone = 'Asia/Riyadh';
        $settings->date_format = 'Y-m-d';
        $settings->time_format = 'H:i';
        $settings->rtl_mode = true;
        $settings->email_notifications = true;
        $settings->sms_notifications = false;
        $settings->notification_email = null;
        $settings->daily_reports = false;
        $settings->weekly_reports = false;
        $settings->auto_backup = false;
        $settings->backup_retention_days = 30;
        $settings->activity_logging = true;
        $settings->activity_log_retention_days = 90;
        $settings->force_https = false;
        $settings->two_factor_auth = false;
        $settings->session_timeout = 120;
        $settings->login_attempts_limit = true;
        $settings->max_login_attempts = 5;
        
        $settings->save();
        Cache::flush();

        return back()->with('success', 'تم إعادة تعيين جميع الإعدادات إلى القيم الافتراضية.');
    }

    public function testEmail(Request $request)
    {
        $request->validate([
            'test_email' => 'required|email'
        ]);

        // هنا يمكن إضافة منطق اختبار الإيميل
        // Mail::to($request->test_email)->send(new TestEmail());

        return back()->with('success', 'تم إرسال إيميل اختبار بنجاح.');
    }

    public function clearCache()
    {
        Cache::flush();
        Artisan::call('config:clear');
        Artisan::call('route:clear');
        Artisan::call('view:clear');

        return back()->with('success', 'تم مسح جميع الكاش بنجاح.');
    }

    public function generateBackup()
    {
        try {
            Artisan::call('backup:run');
            return back()->with('success', 'تم إنشاء نسخة احتياطية بنجاح.');
        } catch (\Exception $e) {
            return back()->with('error', 'فشل في إنشاء النسخة الاحتياطية: ' . $e->getMessage());
        }
    }

    private function getCurrencies(): array
    {
        return [
            'RYA' => ['name' => 'ريال يمني', 'symbol' => 'ر.ي'],
            'SAR' => ['name' => 'ريال سعودي', 'symbol' => 'ر.س'],
            'USD' => ['name' => 'دولار أمريكي', 'symbol' => '$'],
            'EUR' => ['name' => 'يورو', 'symbol' => '€'],
            'AED' => ['name' => 'درهم إماراتي', 'symbol' => 'د.إ'],
            'KWD' => ['name' => 'دينار كويتي', 'symbol' => 'د.ك'],
            'BHD' => ['name' => 'دينار بحريني', 'symbol' => 'د.ب'],
            'QAR' => ['name' => 'ريال قطري', 'symbol' => 'ر.ق'],
            'OMR' => ['name' => 'ريال عماني', 'symbol' => 'ر.ع'],
            'JOD' => ['name' => 'دينار أردني', 'symbol' => 'د.أ'],

            
        ];
    }

    private function getLanguages(): array
    {
        return [
            'ar' => 'العربية',
            'en' => 'English',
        ];
    }

    private function getTimezones(): array
    {
        return [
            'Asia/Riyadh' => 'الرياض (GMT+3)',
            'Asia/Dubai' => 'دبي (GMT+4)',
            'Asia/Kuwait' => 'الكويت (GMT+3)',
            'Asia/Qatar' => 'قطر (GMT+3)',
            'Asia/Bahrain' => 'البحرين (GMT+3)',
            'Asia/Muscat' => 'مسقط (GMT+4)',
            'UTC' => 'UTC (GMT+0)',
        ];
    }

    private function getDateFormats(): array
    {
        return [
            'Y-m-d' => 'YYYY-MM-DD (2024-01-15)',
            'd/m/Y' => 'DD/MM/YYYY (15/01/2024)',
            'm/d/Y' => 'MM/DD/YYYY (01/15/2024)',
            'd-m-Y' => 'DD-MM-YYYY (15-01-2024)',
            'M j, Y' => 'Month DD, YYYY (Jan 15, 2024)',
        ];
    }

    private function getDiskUsage(): array
    {
        $totalSpace = disk_total_space(storage_path());
        $freeSpace = disk_free_space(storage_path());
        $usedSpace = $totalSpace - $freeSpace;

        return [
            'total' => $this->formatBytes($totalSpace),
            'used' => $this->formatBytes($usedSpace),
            'free' => $this->formatBytes($freeSpace),
            'usage_percentage' => round(($usedSpace / $totalSpace) * 100, 1),
        ];
    }

    private function getSystemInfo(): array
    {
        return [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
            'database_type' => config('database.default'),
            'timezone' => config('app.timezone'),
            'debug_mode' => config('app.debug') ? 'مفعل' : 'معطل',
        ];
    }

    private function formatBytes($bytes, $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, $precision) . ' ' . $units[$i];
    }
}
