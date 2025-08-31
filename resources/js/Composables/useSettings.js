import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";

export function useSettings() {
    const page = usePage();

    // الإعدادات المتاحة من الصفحة
    const settings = computed(() => page.props.settings || {});

    // إعدادات الشركة
    const companyInfo = computed(() => ({
        name: settings.value.company_name || "شركتي",
        logo: settings.value.company_logo
            ? `/storage/${settings.value.company_logo}`
            : null,
        email: settings.value.company_email || "",
        phone: settings.value.company_phone || "",
        address: settings.value.company_address || "",
        website: settings.value.company_website || "",
        description: settings.value.company_description || "",
    }));

    // إعدادات العملة
    const currencySettings = computed(() => ({
        currency: settings.value.default_currency || "SAR",
        symbol: settings.value.currency_symbol || "ر.س",
        position: settings.value.currency_position || "after",
        decimals: settings.value.decimal_places || 2,
    }));

    // إعدادات التاريخ والوقت
    const dateTimeSettings = computed(() => ({
        dateFormat: settings.value.date_format || "Y-m-d",
        timeFormat: settings.value.time_format || "H:i",
        timezone: settings.value.timezone || "Asia/Riyadh",
    }));

    // إعدادات الضرائب
    const taxSettings = computed(() => ({
        defaultRate: settings.value.default_tax_rate || 15,
    }));

    // إعدادات المخزون
    const inventorySettings = computed(() => ({
        lowStockThreshold: settings.value.low_stock_threshold || 10,
        enableAlerts: settings.value.enable_stock_alerts || true,
        autoReduce: settings.value.auto_reduce_stock || true,
        allowNegative: settings.value.allow_negative_stock || false,
    }));

    // إعدادات النظام
    const systemSettings = computed(() => ({
        language: settings.value.default_language || "ar",
        rtlMode: settings.value.rtl_mode !== false,
    }));

    return {
        settings,
        companyInfo,
        currencySettings,
        dateTimeSettings,
        taxSettings,
        inventorySettings,
        systemSettings,
    };
}
