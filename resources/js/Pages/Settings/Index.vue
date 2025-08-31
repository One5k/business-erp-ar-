<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, useForm, router } from "@inertiajs/vue3";
import { ref, computed } from "vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";

const props = defineProps({
    settings: Object,
    currencies: Object,
    languages: Object,
    timezones: Object,
    dateFormats: Object,
    diskUsage: Object,
    systemInfo: Object,
});

// التبويبات
const activeTab = ref("company");
const tabs = [
    { id: "company", name: "معلومات الشركة", icon: "🏢" },
    { id: "financial", name: "الإعدادات المالية", icon: "💰" },
    { id: "documents", name: "المستندات", icon: "📄" },
    { id: "inventory", name: "المخزون", icon: "📦" },
    { id: "system", name: "النظام", icon: "⚙️" },
    { id: "notifications", name: "الإشعارات", icon: "🔔" },
    { id: "backup", name: "النسخ الاحتياطي", icon: "💾" },
    { id: "security", name: "الأمان", icon: "🔒" },
    { id: "advanced", name: "متقدم", icon: "🔧" },
];

// نموذج الإعدادات
const form = useForm({
    // معلومات الشركة
    company_name: props.settings.company_name || "",
    company_logo: null,
    company_email: props.settings.company_email || "",
    company_phone: props.settings.company_phone || "",
    company_address: props.settings.company_address || "",
    company_website: props.settings.company_website || "",
    company_description: props.settings.company_description || "",

    // الإعدادات المالية
    default_tax_rate: props.settings.default_tax_rate || 15,
    default_currency: props.settings.default_currency || "SAR",
    currency_symbol: props.settings.currency_symbol || "ر.س",
    currency_position: props.settings.currency_position || "after",
    decimal_places: props.settings.decimal_places || 2,

    // إعدادات المستندات
    invoice_prefix: props.settings.invoice_prefix || "INV-",
    quotation_prefix: props.settings.quotation_prefix || "QUO-",
    purchase_prefix: props.settings.purchase_prefix || "PUR-",
    invoice_footer: props.settings.invoice_footer || "",
    invoice_terms: props.settings.invoice_terms || "",
    auto_invoice_number: props.settings.auto_invoice_number ?? true,

    // إعدادات المخزون
    low_stock_threshold: props.settings.low_stock_threshold || 10,
    enable_stock_alerts: props.settings.enable_stock_alerts ?? true,
    auto_reduce_stock: props.settings.auto_reduce_stock ?? true,
    allow_negative_stock: props.settings.allow_negative_stock ?? false,

    // إعدادات النظام
    default_language: props.settings.default_language || "ar",
    timezone: props.settings.timezone || "Asia/Riyadh",
    date_format: props.settings.date_format || "Y-m-d",
    time_format: props.settings.time_format || "H:i",
    rtl_mode: props.settings.rtl_mode ?? true,

    // إعدادات الإشعارات
    email_notifications: props.settings.email_notifications ?? true,
    sms_notifications: props.settings.sms_notifications ?? false,
    notification_email: props.settings.notification_email || "",
    daily_reports: props.settings.daily_reports ?? false,
    weekly_reports: props.settings.weekly_reports ?? false,

    // إعدادات النسخ الاحتياطي
    auto_backup: props.settings.auto_backup ?? false,
    backup_retention_days: props.settings.backup_retention_days || 30,
    activity_logging: props.settings.activity_logging ?? true,
    activity_log_retention_days:
        props.settings.activity_log_retention_days || 90,

    // إعدادات الأمان
    force_https: props.settings.force_https ?? false,
    two_factor_auth: props.settings.two_factor_auth ?? false,
    session_timeout: props.settings.session_timeout || 120,
    login_attempts_limit: props.settings.login_attempts_limit ?? true,
    max_login_attempts: props.settings.max_login_attempts || 5,
});

// معاينة الشعار
const logoPreview = ref(
    props.settings.company_logo
        ? `/storage/${props.settings.company_logo}`
        : null
);

// معالجة رفع الشعار
const handleLogoUpload = (event) => {
    const file = event.target.files[0];
    if (file) {
        form.company_logo = file;
        logoPreview.value = URL.createObjectURL(file);
    }
};

// حذف الشعار
const removeLogo = () => {
    form.company_logo = null;
    logoPreview.value = null;
    document.getElementById("company_logo").value = "";
};

// تحديث الرمز عند تغيير العملة
const updateCurrencySymbol = () => {
    const currency = props.currencies[form.default_currency];
    if (currency) {
        form.currency_symbol = currency.symbol;
    }
};

// حفظ الإعدادات
const submit = () => {
    form.post(route("settings.update"), {
        onSuccess: () => {
            // يمكن إضافة منطق إضافي هنا
        },
    });
};

// إعادة تعيين الإعدادات
const resetToDefaults = () => {
    if (
        confirm(
            "هل أنت متأكد من إعادة تعيين جميع الإعدادات إلى القيم الافتراضية؟ هذا الإجراء لا يمكن التراجع عنه."
        )
    ) {
        router.post(route("settings.reset-defaults"));
    }
};

// مسح الكاش
const clearCache = () => {
    router.post(route("settings.clear-cache"));
};

// إنشاء نسخة احتياطية
const generateBackup = () => {
    router.post(route("settings.generate-backup"));
};

// اختبار الإيميل
const testEmailForm = useForm({
    test_email: "",
});

const testEmail = () => {
    testEmailForm.post(route("settings.test-email"), {
        onSuccess: () => {
            testEmailForm.reset();
        },
    });
};

// تنسيق الأرقام
const formatCurrency = (amount) => {
    return new Intl.NumberFormat("ar-SA", {
        style: "currency",
        currency: form.default_currency || "SAR",
    }).format(amount);
};
</script>

<template>
    <Head title="الإعدادات العامة" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    الإعدادات العامة
                </h2>
                <div class="flex space-x-2 space-x-reverse">
                    <button
                        @click="clearCache"
                        class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 text-sm"
                    >
                        مسح الكاش
                    </button>
                    <button
                        @click="resetToDefaults"
                        class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 text-sm"
                    >
                        إعادة تعيين افتراضية
                    </button>
                </div>
            </div>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- الإشعارات -->
                <div
                    v-if="$page.props.flash?.success"
                    class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-md"
                >
                    {{ $page.props.flash.success }}
                </div>
                <div
                    v-if="$page.props.flash?.error"
                    class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-md"
                >
                    {{ $page.props.flash.error }}
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <!-- شريط التبويبات -->
                    <div class="border-b border-gray-200">
                        <nav
                            class="flex space-x-8 space-x-reverse px-6"
                            aria-label="Tabs"
                        >
                            <button
                                v-for="tab in tabs"
                                :key="tab.id"
                                @click="activeTab = tab.id"
                                :class="[
                                    activeTab === tab.id
                                        ? 'border-blue-500 text-blue-600'
                                        : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                                    'py-4 px-1 border-b-2 font-medium text-sm flex items-center',
                                ]"
                            >
                                <span class="ml-2 rtl:mr-2 rtl:ml-0">{{
                                    tab.icon
                                }}</span>
                                {{ tab.name }}
                            </button>
                        </nav>
                    </div>

                    <!-- محتوى التبويبات -->
                    <form @submit.prevent="submit" class="p-6">
                        <!-- تبويب معلومات الشركة -->
                        <div v-show="activeTab === 'company'" class="space-y-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">
                                معلومات الشركة
                            </h3>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- اسم الشركة -->
                                <div>
                                    <InputLabel
                                        for="company_name"
                                        value="اسم الشركة *"
                                    />
                                    <TextInput
                                        id="company_name"
                                        type="text"
                                        class="mt-1 block w-full"
                                        v-model="form.company_name"
                                        required
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.company_name"
                                    />
                                </div>

                                <!-- بريد الشركة -->
                                <div>
                                    <InputLabel
                                        for="company_email"
                                        value="البريد الإلكتروني"
                                    />
                                    <TextInput
                                        id="company_email"
                                        type="email"
                                        class="mt-1 block w-full"
                                        v-model="form.company_email"
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.company_email"
                                    />
                                </div>

                                <!-- هاتف الشركة -->
                                <div>
                                    <InputLabel
                                        for="company_phone"
                                        value="الهاتف"
                                    />
                                    <TextInput
                                        id="company_phone"
                                        type="text"
                                        class="mt-1 block w-full"
                                        v-model="form.company_phone"
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.company_phone"
                                    />
                                </div>

                                <!-- موقع الشركة -->
                                <div>
                                    <InputLabel
                                        for="company_website"
                                        value="الموقع الإلكتروني"
                                    />
                                    <TextInput
                                        id="company_website"
                                        type="url"
                                        class="mt-1 block w-full"
                                        v-model="form.company_website"
                                        placeholder="https://example.com"
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.company_website"
                                    />
                                </div>
                            </div>

                            <!-- عنوان الشركة -->
                            <div>
                                <InputLabel
                                    for="company_address"
                                    value="العنوان"
                                />
                                <textarea
                                    id="company_address"
                                    class="mt-1 block w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-md shadow-sm"
                                    v-model="form.company_address"
                                    rows="3"
                                ></textarea>
                                <InputError
                                    class="mt-2"
                                    :message="form.errors.company_address"
                                />
                            </div>

                            <!-- وصف الشركة -->
                            <div>
                                <InputLabel
                                    for="company_description"
                                    value="وصف الشركة"
                                />
                                <textarea
                                    id="company_description"
                                    class="mt-1 block w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-md shadow-sm"
                                    v-model="form.company_description"
                                    rows="4"
                                    placeholder="وصف مختصر عن الشركة وأنشطتها..."
                                ></textarea>
                                <InputError
                                    class="mt-2"
                                    :message="form.errors.company_description"
                                />
                            </div>

                            <!-- شعار الشركة -->
                            <div>
                                <InputLabel
                                    for="company_logo"
                                    value="شعار الشركة"
                                />
                                <div
                                    class="mt-1 flex items-center space-x-4 space-x-reverse"
                                >
                                    <div
                                        v-if="logoPreview"
                                        class="flex items-center space-x-4 space-x-reverse"
                                    >
                                        <img
                                            :src="logoPreview"
                                            alt="شعار الشركة"
                                            class="h-16 w-16 object-contain border rounded"
                                        />
                                        <button
                                            type="button"
                                            @click="removeLogo"
                                            class="text-red-600 hover:text-red-800 text-sm"
                                        >
                                            حذف الشعار
                                        </button>
                                    </div>
                                    <input
                                        id="company_logo"
                                        type="file"
                                        accept="image/*"
                                        @change="handleLogoUpload"
                                        class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                                    />
                                </div>
                                <p class="text-sm text-gray-500 mt-1">
                                    PNG, JPG أو GIF. الحد الأقصى 2MB.
                                </p>
                                <InputError
                                    class="mt-2"
                                    :message="form.errors.company_logo"
                                />
                            </div>
                        </div>

                        <!-- تبويب الإعدادات المالية -->
                        <div
                            v-show="activeTab === 'financial'"
                            class="space-y-6"
                        >
                            <h3 class="text-lg font-medium text-gray-900 mb-4">
                                الإعدادات المالية والضريبية
                            </h3>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- معدل الضريبة الافتراضي -->
                                <div>
                                    <InputLabel
                                        for="default_tax_rate"
                                        value="معدل الضريبة الافتراضي (%)"
                                    />
                                    <TextInput
                                        id="default_tax_rate"
                                        type="number"
                                        class="mt-1 block w-full"
                                        v-model="form.default_tax_rate"
                                        min="0"
                                        max="100"
                                        step="0.01"
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.default_tax_rate"
                                    />
                                </div>

                                <!-- العملة الافتراضية -->
                                <div>
                                    <InputLabel
                                        for="default_currency"
                                        value="العملة الافتراضية"
                                    />
                                    <select
                                        id="default_currency"
                                        v-model="form.default_currency"
                                        @change="updateCurrencySymbol"
                                        class="mt-1 block w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-md shadow-sm"
                                    >
                                        <option
                                            v-for="(
                                                currency, code
                                            ) in currencies"
                                            :key="code"
                                            :value="code"
                                        >
                                            {{ currency.name }} ({{
                                                currency.symbol
                                            }})
                                        </option>
                                    </select>
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.default_currency"
                                    />
                                </div>

                                <!-- رمز العملة -->
                                <div>
                                    <InputLabel
                                        for="currency_symbol"
                                        value="رمز العملة"
                                    />
                                    <TextInput
                                        id="currency_symbol"
                                        type="text"
                                        class="mt-1 block w-full"
                                        v-model="form.currency_symbol"
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.currency_symbol"
                                    />
                                </div>

                                <!-- موضع العملة -->
                                <div>
                                    <InputLabel
                                        for="currency_position"
                                        value="موضع رمز العملة"
                                    />
                                    <select
                                        id="currency_position"
                                        v-model="form.currency_position"
                                        class="mt-1 block w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-md shadow-sm"
                                    >
                                        <option value="before">
                                            قبل الرقم ($100)
                                        </option>
                                        <option value="after">
                                            بعد الرقم (100$)
                                        </option>
                                    </select>
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.currency_position"
                                    />
                                </div>

                                <!-- عدد المنازل العشرية -->
                                <div>
                                    <InputLabel
                                        for="decimal_places"
                                        value="عدد المنازل العشرية"
                                    />
                                    <select
                                        id="decimal_places"
                                        v-model="form.decimal_places"
                                        class="mt-1 block w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-md shadow-sm"
                                    >
                                        <option :value="0">0 (100)</option>
                                        <option :value="1">1 (100.0)</option>
                                        <option :value="2">2 (100.00)</option>
                                        <option :value="3">3 (100.000)</option>
                                        <option :value="4">4 (100.0000)</option>
                                    </select>
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.decimal_places"
                                    />
                                </div>
                            </div>

                            <!-- معاينة تنسيق العملة -->
                            <div class="bg-gray-50 p-4 rounded-md">
                                <h4
                                    class="text-sm font-medium text-gray-700 mb-2"
                                >
                                    معاينة تنسيق العملة:
                                </h4>
                                <p class="text-lg font-semibold text-gray-900">
                                    {{ formatCurrency(1234.56) }}
                                </p>
                            </div>
                        </div>

                        <!-- تبويب المستندات -->
                        <div
                            v-show="activeTab === 'documents'"
                            class="space-y-6"
                        >
                            <h3 class="text-lg font-medium text-gray-900 mb-4">
                                إعدادات المستندات والفواتير
                            </h3>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <!-- بادئة الفواتير -->
                                <div>
                                    <InputLabel
                                        for="invoice_prefix"
                                        value="بادئة الفواتير"
                                    />
                                    <TextInput
                                        id="invoice_prefix"
                                        type="text"
                                        class="mt-1 block w-full"
                                        v-model="form.invoice_prefix"
                                    />
                                    <p class="text-sm text-gray-500 mt-1">
                                        مثال: INV-001
                                    </p>
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.invoice_prefix"
                                    />
                                </div>

                                <!-- بادئة عروض الأسعار -->
                                <div>
                                    <InputLabel
                                        for="quotation_prefix"
                                        value="بادئة عروض الأسعار"
                                    />
                                    <TextInput
                                        id="quotation_prefix"
                                        type="text"
                                        class="mt-1 block w-full"
                                        v-model="form.quotation_prefix"
                                    />
                                    <p class="text-sm text-gray-500 mt-1">
                                        مثال: QUO-001
                                    </p>
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.quotation_prefix"
                                    />
                                </div>

                                <!-- بادئة فواتير الشراء -->
                                <div>
                                    <InputLabel
                                        for="purchase_prefix"
                                        value="بادئة فواتير الشراء"
                                    />
                                    <TextInput
                                        id="purchase_prefix"
                                        type="text"
                                        class="mt-1 block w-full"
                                        v-model="form.purchase_prefix"
                                    />
                                    <p class="text-sm text-gray-500 mt-1">
                                        مثال: PUR-001
                                    </p>
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.purchase_prefix"
                                    />
                                </div>
                            </div>

                            <!-- ترقيم تلقائي -->
                            <div class="flex items-center">
                                <input
                                    id="auto_invoice_number"
                                    type="checkbox"
                                    v-model="form.auto_invoice_number"
                                    class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                />
                                <label
                                    for="auto_invoice_number"
                                    class="mr-2 rtl:ml-2 rtl:mr-0 block text-sm text-gray-900"
                                >
                                    ترقيم تلقائي للمستندات
                                </label>
                            </div>

                            <!-- تذييل الفاتورة -->
                            <div>
                                <InputLabel
                                    for="invoice_footer"
                                    value="تذييل الفاتورة"
                                />
                                <textarea
                                    id="invoice_footer"
                                    class="mt-1 block w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-md shadow-sm"
                                    v-model="form.invoice_footer"
                                    rows="3"
                                    placeholder="نص يظهر في أسفل كل فاتورة..."
                                ></textarea>
                                <InputError
                                    class="mt-2"
                                    :message="form.errors.invoice_footer"
                                />
                            </div>

                            <!-- شروط وأحكام -->
                            <div>
                                <InputLabel
                                    for="invoice_terms"
                                    value="الشروط والأحكام"
                                />
                                <textarea
                                    id="invoice_terms"
                                    class="mt-1 block w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-md shadow-sm"
                                    v-model="form.invoice_terms"
                                    rows="4"
                                    placeholder="شروط وأحكام البيع والدفع..."
                                ></textarea>
                                <InputError
                                    class="mt-2"
                                    :message="form.errors.invoice_terms"
                                />
                            </div>
                        </div>

                        <!-- تبويب المخزون -->
                        <div
                            v-show="activeTab === 'inventory'"
                            class="space-y-6"
                        >
                            <h3 class="text-lg font-medium text-gray-900 mb-4">
                                إعدادات المخزون والتنبيهات
                            </h3>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- حد التنبيه للمخزون المنخفض -->
                                <div>
                                    <InputLabel
                                        for="low_stock_threshold"
                                        value="حد التنبيه للمخزون المنخفض"
                                    />
                                    <TextInput
                                        id="low_stock_threshold"
                                        type="number"
                                        class="mt-1 block w-full"
                                        v-model="form.low_stock_threshold"
                                        min="1"
                                    />
                                    <p class="text-sm text-gray-500 mt-1">
                                        تنبيه عندما تصل الكمية لهذا الحد أو أقل
                                    </p>
                                    <InputError
                                        class="mt-2"
                                        :message="
                                            form.errors.low_stock_threshold
                                        "
                                    />
                                </div>
                            </div>

                            <!-- إعدادات التنبيهات -->
                            <div class="space-y-4">
                                <div class="flex items-center">
                                    <input
                                        id="enable_stock_alerts"
                                        type="checkbox"
                                        v-model="form.enable_stock_alerts"
                                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                    />
                                    <label
                                        for="enable_stock_alerts"
                                        class="mr-2 rtl:ml-2 rtl:mr-0 block text-sm text-gray-900"
                                    >
                                        تفعيل تنبيهات المخزون المنخفض
                                    </label>
                                </div>

                                <div class="flex items-center">
                                    <input
                                        id="auto_reduce_stock"
                                        type="checkbox"
                                        v-model="form.auto_reduce_stock"
                                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                    />
                                    <label
                                        for="auto_reduce_stock"
                                        class="mr-2 rtl:ml-2 rtl:mr-0 block text-sm text-gray-900"
                                    >
                                        تقليل المخزون تلقائياً عند البيع
                                    </label>
                                </div>

                                <div class="flex items-center">
                                    <input
                                        id="allow_negative_stock"
                                        type="checkbox"
                                        v-model="form.allow_negative_stock"
                                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                    />
                                    <label
                                        for="allow_negative_stock"
                                        class="mr-2 rtl:ml-2 rtl:mr-0 block text-sm text-gray-900"
                                    >
                                        السماح بالمخزون السالب
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- تبويب النظام -->
                        <div v-show="activeTab === 'system'" class="space-y-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">
                                إعدادات النظام والواجهة
                            </h3>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- اللغة الافتراضية -->
                                <div>
                                    <InputLabel
                                        for="default_language"
                                        value="اللغة الافتراضية"
                                    />
                                    <select
                                        id="default_language"
                                        v-model="form.default_language"
                                        class="mt-1 block w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-md shadow-sm"
                                    >
                                        <option
                                            v-for="(
                                                language, code
                                            ) in languages"
                                            :key="code"
                                            :value="code"
                                        >
                                            {{ language }}
                                        </option>
                                    </select>
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.default_language"
                                    />
                                </div>

                                <!-- المنطقة الزمنية -->
                                <div>
                                    <InputLabel
                                        for="timezone"
                                        value="المنطقة الزمنية"
                                    />
                                    <select
                                        id="timezone"
                                        v-model="form.timezone"
                                        class="mt-1 block w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-md shadow-sm"
                                    >
                                        <option
                                            v-for="(
                                                timezone, code
                                            ) in timezones"
                                            :key="code"
                                            :value="code"
                                        >
                                            {{ timezone }}
                                        </option>
                                    </select>
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.timezone"
                                    />
                                </div>

                                <!-- تنسيق التاريخ -->
                                <div>
                                    <InputLabel
                                        for="date_format"
                                        value="تنسيق التاريخ"
                                    />
                                    <select
                                        id="date_format"
                                        v-model="form.date_format"
                                        class="mt-1 block w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-md shadow-sm"
                                    >
                                        <option
                                            v-for="(
                                                format, code
                                            ) in dateFormats"
                                            :key="code"
                                            :value="code"
                                        >
                                            {{ format }}
                                        </option>
                                    </select>
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.date_format"
                                    />
                                </div>

                                <!-- تنسيق الوقت -->
                                <div>
                                    <InputLabel
                                        for="time_format"
                                        value="تنسيق الوقت"
                                    />
                                    <select
                                        id="time_format"
                                        v-model="form.time_format"
                                        class="mt-1 block w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-md shadow-sm"
                                    >
                                        <option value="H:i">
                                            24 ساعة (14:30)
                                        </option>
                                        <option value="h:i A">
                                            12 ساعة (2:30 PM)
                                        </option>
                                    </select>
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.time_format"
                                    />
                                </div>
                            </div>

                            <!-- وضع RTL -->
                            <div class="flex items-center">
                                <input
                                    id="rtl_mode"
                                    type="checkbox"
                                    v-model="form.rtl_mode"
                                    class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                />
                                <label
                                    for="rtl_mode"
                                    class="mr-2 rtl:ml-2 rtl:mr-0 block text-sm text-gray-900"
                                >
                                    تفعيل وضع RTL (من اليمين إلى اليسار)
                                </label>
                            </div>

                            <!-- معلومات النظام -->
                            <div class="bg-gray-50 p-4 rounded-md">
                                <h4
                                    class="text-sm font-medium text-gray-700 mb-3"
                                >
                                    معلومات النظام:
                                </h4>
                                <div class="grid grid-cols-2 gap-4 text-sm">
                                    <div
                                        v-for="(value, key) in systemInfo"
                                        :key="key"
                                    >
                                        <span class="font-medium text-gray-600"
                                            >{{ key }}:</span
                                        >
                                        <span
                                            class="text-gray-900 mr-2 rtl:ml-2 rtl:mr-0"
                                            >{{ value }}</span
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- تبويب الإشعارات -->
                        <div
                            v-show="activeTab === 'notifications'"
                            class="space-y-6"
                        >
                            <h3 class="text-lg font-medium text-gray-900 mb-4">
                                إعدادات الإشعارات والتقارير
                            </h3>

                            <!-- إعدادات الإشعارات -->
                            <div class="space-y-4">
                                <div class="flex items-center">
                                    <input
                                        id="email_notifications"
                                        type="checkbox"
                                        v-model="form.email_notifications"
                                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                    />
                                    <label
                                        for="email_notifications"
                                        class="mr-2 rtl:ml-2 rtl:mr-0 block text-sm text-gray-900"
                                    >
                                        تفعيل إشعارات البريد الإلكتروني
                                    </label>
                                </div>

                                <div class="flex items-center">
                                    <input
                                        id="sms_notifications"
                                        type="checkbox"
                                        v-model="form.sms_notifications"
                                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                    />
                                    <label
                                        for="sms_notifications"
                                        class="mr-2 rtl:ml-2 rtl:mr-0 block text-sm text-gray-900"
                                    >
                                        تفعيل إشعارات الرسائل النصية
                                    </label>
                                </div>
                            </div>

                            <!-- بريد الإشعارات -->
                            <div>
                                <InputLabel
                                    for="notification_email"
                                    value="بريد الإشعارات"
                                />
                                <TextInput
                                    id="notification_email"
                                    type="email"
                                    class="mt-1 block w-full"
                                    v-model="form.notification_email"
                                    placeholder="admin@company.com"
                                />
                                <p class="text-sm text-gray-500 mt-1">
                                    البريد الذي ستصل إليه إشعارات النظام
                                </p>
                                <InputError
                                    class="mt-2"
                                    :message="form.errors.notification_email"
                                />
                            </div>

                            <!-- إعدادات التقارير -->
                            <div class="space-y-4">
                                <h4 class="text-sm font-medium text-gray-700">
                                    التقارير التلقائية:
                                </h4>

                                <div class="flex items-center">
                                    <input
                                        id="daily_reports"
                                        type="checkbox"
                                        v-model="form.daily_reports"
                                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                    />
                                    <label
                                        for="daily_reports"
                                        class="mr-2 rtl:ml-2 rtl:mr-0 block text-sm text-gray-900"
                                    >
                                        تقارير يومية تلقائية
                                    </label>
                                </div>

                                <div class="flex items-center">
                                    <input
                                        id="weekly_reports"
                                        type="checkbox"
                                        v-model="form.weekly_reports"
                                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                    />
                                    <label
                                        for="weekly_reports"
                                        class="mr-2 rtl:ml-2 rtl:mr-0 block text-sm text-gray-900"
                                    >
                                        تقارير أسبوعية تلقائية
                                    </label>
                                </div>
                            </div>

                            <!-- اختبار الإيميل -->
                            <div class="bg-gray-50 p-4 rounded-md">
                                <h4
                                    class="text-sm font-medium text-gray-700 mb-3"
                                >
                                    اختبار الإيميل:
                                </h4>
                                <div class="flex space-x-2 space-x-reverse">
                                    <TextInput
                                        type="email"
                                        class="flex-1"
                                        v-model="testEmailForm.test_email"
                                        placeholder="test@example.com"
                                    />
                                    <button
                                        type="button"
                                        @click="testEmail"
                                        :disabled="testEmailForm.processing"
                                        class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:opacity-50"
                                    >
                                        إرسال
                                    </button>
                                </div>
                                <InputError
                                    class="mt-2"
                                    :message="testEmailForm.errors.test_email"
                                />
                            </div>
                        </div>

                        <!-- تبويب النسخ الاحتياطي -->
                        <div v-show="activeTab === 'backup'" class="space-y-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">
                                إدارة البيانات والنسخ الاحتياطي
                            </h3>

                            <!-- إعدادات النسخ الاحتياطي -->
                            <div class="space-y-4">
                                <div class="flex items-center">
                                    <input
                                        id="auto_backup"
                                        type="checkbox"
                                        v-model="form.auto_backup"
                                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                    />
                                    <label
                                        for="auto_backup"
                                        class="mr-2 rtl:ml-2 rtl:mr-0 block text-sm text-gray-900"
                                    >
                                        تفعيل النسخ الاحتياطي التلقائي
                                    </label>
                                </div>

                                <div>
                                    <InputLabel
                                        for="backup_retention_days"
                                        value="مدة الاحتفاظ بالنسخ الاحتياطية (بالأيام)"
                                    />
                                    <TextInput
                                        id="backup_retention_days"
                                        type="number"
                                        class="mt-1 block w-full"
                                        v-model="form.backup_retention_days"
                                        min="1"
                                        max="365"
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="
                                            form.errors.backup_retention_days
                                        "
                                    />
                                </div>
                            </div>

                            <!-- إعدادات سجل الأنشطة -->
                            <div class="space-y-4">
                                <div class="flex items-center">
                                    <input
                                        id="activity_logging"
                                        type="checkbox"
                                        v-model="form.activity_logging"
                                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                    />
                                    <label
                                        for="activity_logging"
                                        class="mr-2 rtl:ml-2 rtl:mr-0 block text-sm text-gray-900"
                                    >
                                        تفعيل تسجيل الأنشطة
                                    </label>
                                </div>

                                <div>
                                    <InputLabel
                                        for="activity_log_retention_days"
                                        value="مدة الاحتفاظ بسجل الأنشطة (بالأيام)"
                                    />
                                    <TextInput
                                        id="activity_log_retention_days"
                                        type="number"
                                        class="mt-1 block w-full"
                                        v-model="
                                            form.activity_log_retention_days
                                        "
                                        min="1"
                                        max="365"
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="
                                            form.errors
                                                .activity_log_retention_days
                                        "
                                    />
                                </div>
                            </div>

                            <!-- إحصائيات القرص -->
                            <div class="bg-gray-50 p-4 rounded-md">
                                <h4
                                    class="text-sm font-medium text-gray-700 mb-3"
                                >
                                    مساحة القرص:
                                </h4>
                                <div class="space-y-2">
                                    <div class="flex justify-between text-sm">
                                        <span>المساحة المستخدمة:</span>
                                        <span>{{ diskUsage.used }}</span>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <span>المساحة المتاحة:</span>
                                        <span>{{ diskUsage.free }}</span>
                                    </div>
                                    <div
                                        class="flex justify-between text-sm font-medium"
                                    >
                                        <span>إجمالي المساحة:</span>
                                        <span>{{ diskUsage.total }}</span>
                                    </div>
                                    <div
                                        class="w-full bg-gray-200 rounded-full h-2"
                                    >
                                        <div
                                            class="bg-blue-600 h-2 rounded-full"
                                            :style="`width: ${diskUsage.usage_percentage}%`"
                                        ></div>
                                    </div>
                                    <p
                                        class="text-xs text-gray-500 text-center"
                                    >
                                        {{ diskUsage.usage_percentage }}% مستخدم
                                    </p>
                                </div>
                            </div>

                            <!-- إجراءات النسخ الاحتياطي -->
                            <div class="bg-gray-50 p-4 rounded-md">
                                <h4
                                    class="text-sm font-medium text-gray-700 mb-3"
                                >
                                    إجراءات سريعة:
                                </h4>
                                <div class="flex space-x-2 space-x-reverse">
                                    <button
                                        type="button"
                                        @click="generateBackup"
                                        class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700"
                                    >
                                        إنشاء نسخة احتياطية الآن
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- تبويب الأمان -->
                        <div
                            v-show="activeTab === 'security'"
                            class="space-y-6"
                        >
                            <h3 class="text-lg font-medium text-gray-900 mb-4">
                                إعدادات الأمان والحماية
                            </h3>

                            <!-- إعدادات الأمان العامة -->
                            <div class="space-y-4">
                                <div class="flex items-center">
                                    <input
                                        id="force_https"
                                        type="checkbox"
                                        v-model="form.force_https"
                                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                    />
                                    <label
                                        for="force_https"
                                        class="mr-2 rtl:ml-2 rtl:mr-0 block text-sm text-gray-900"
                                    >
                                        فرض استخدام HTTPS
                                    </label>
                                </div>

                                <div class="flex items-center">
                                    <input
                                        id="two_factor_auth"
                                        type="checkbox"
                                        v-model="form.two_factor_auth"
                                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                    />
                                    <label
                                        for="two_factor_auth"
                                        class="mr-2 rtl:ml-2 rtl:mr-0 block text-sm text-gray-900"
                                    >
                                        تفعيل المصادقة الثنائية
                                    </label>
                                </div>

                                <div class="flex items-center">
                                    <input
                                        id="login_attempts_limit"
                                        type="checkbox"
                                        v-model="form.login_attempts_limit"
                                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                    />
                                    <label
                                        for="login_attempts_limit"
                                        class="mr-2 rtl:ml-2 rtl:mr-0 block text-sm text-gray-900"
                                    >
                                        تحديد محاولات تسجيل الدخول
                                    </label>
                                </div>
                            </div>

                            <!-- إعدادات الجلسة -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <InputLabel
                                        for="session_timeout"
                                        value="انتهاء الجلسة (بالدقائق)"
                                    />
                                    <TextInput
                                        id="session_timeout"
                                        type="number"
                                        class="mt-1 block w-full"
                                        v-model="form.session_timeout"
                                        min="5"
                                        max="1440"
                                    />
                                    <p class="text-sm text-gray-500 mt-1">
                                        الحد الأقصى 24 ساعة (1440 دقيقة)
                                    </p>
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.session_timeout"
                                    />
                                </div>

                                <div v-if="form.login_attempts_limit">
                                    <InputLabel
                                        for="max_login_attempts"
                                        value="عدد محاولات تسجيل الدخول المسموحة"
                                    />
                                    <TextInput
                                        id="max_login_attempts"
                                        type="number"
                                        class="mt-1 block w-full"
                                        v-model="form.max_login_attempts"
                                        min="3"
                                        max="10"
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="
                                            form.errors.max_login_attempts
                                        "
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- تبويب متقدم -->
                        <div
                            v-show="activeTab === 'advanced'"
                            class="space-y-6"
                        >
                            <h3 class="text-lg font-medium text-gray-900 mb-4">
                                إعدادات متقدمة
                            </h3>

                            <!-- إعدادات الأداء -->
                            <div
                                class="bg-yellow-50 border border-yellow-200 rounded-md p-4"
                            >
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <svg
                                            class="h-5 w-5 text-yellow-400"
                                            fill="currentColor"
                                            viewBox="0 0 20 20"
                                        >
                                            <path
                                                fill-rule="evenodd"
                                                d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                                clip-rule="evenodd"
                                            />
                                        </svg>
                                    </div>
                                    <div class="mr-3 rtl:ml-3 rtl:mr-0">
                                        <h3
                                            class="text-sm font-medium text-yellow-800"
                                        >
                                            تحذير
                                        </h3>
                                        <div
                                            class="mt-2 text-sm text-yellow-700"
                                        >
                                            <p>
                                                هذه الإعدادات للمستخدمين
                                                المتقدمين فقط. التغيير الخاطئ قد
                                                يؤثر على أداء النظام.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- إجراءات الصيانة -->
                            <div class="bg-gray-50 p-4 rounded-md">
                                <h4
                                    class="text-sm font-medium text-gray-700 mb-3"
                                >
                                    إجراءات الصيانة:
                                </h4>
                                <div class="space-y-2">
                                    <button
                                        type="button"
                                        @click="clearCache"
                                        class="block w-full text-left px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700"
                                    >
                                        مسح جميع الكاش
                                    </button>
                                    <button
                                        type="button"
                                        @click="generateBackup"
                                        class="block w-full text-left px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700"
                                    >
                                        إنشاء نسخة احتياطية
                                    </button>
                                    <button
                                        type="button"
                                        @click="resetToDefaults"
                                        class="block w-full text-left px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700"
                                    >
                                        إعادة تعيين جميع الإعدادات
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- أزرار الحفظ -->
                        <div
                            class="flex items-center justify-end pt-6 border-t border-gray-200"
                        >
                            <PrimaryButton
                                :disabled="form.processing"
                                class="text-lg px-8 py-3"
                            >
                                <span v-if="form.processing"
                                    >جاري الحفظ...</span
                                >
                                <span v-else>حفظ الإعدادات</span>
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
/* تحسينات CSS إضافية */
.transition-all {
    transition: all 0.3s ease;
}

.tab-content {
    animation: fadeIn 0.3s ease-in-out;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* تحسين شكل التبويبات */
nav button {
    transition: all 0.2s ease;
}

nav button:hover {
    background-color: rgba(59, 130, 246, 0.05);
}

/* تحسين المظهر العام */
.grid > div {
    transition: transform 0.2s ease;
}

.grid > div:hover {
    transform: translateY(-1px);
}
</style>
