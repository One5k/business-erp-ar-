/**
 * مساعدات التنسيق للعملة والتاريخ والوقت
 */

// الحصول على الإعدادات من صفحة Inertia
const getSettings = () => {
    if (typeof window !== "undefined" && window.page?.props?.settings) {
        return window.page.props.settings;
    }
    // القيم الافتراضية في حالة عدم توفر الإعدادات
    return {
        default_currency: "SAR",
        currency_symbol: "ر.س",
        currency_position: "after",
        decimal_places: 2,
        date_format: "Y-m-d",
        time_format: "H:i",
        timezone: "Asia/Riyadh",
        default_language: "ar",
    };
};

/**
 * تنسيق العملة حسب إعدادات النظام
 */
export const formatCurrency = (amount, customSettings = null) => {
    const settings = customSettings || getSettings();
    const numericAmount = parseFloat(amount) || 0;

    // تنسيق الرقم حسب عدد المنازل العشرية
    const formattedNumber = numericAmount.toLocaleString("ar-SA", {
        minimumFractionDigits: settings.decimal_places,
        maximumFractionDigits: settings.decimal_places,
    });

    // ترتيب رمز العملة حسب الإعدادات
    if (settings.currency_position === "before") {
        return `${settings.currency_symbol}${formattedNumber}`;
    } else {
        return `${formattedNumber} ${settings.currency_symbol}`;
    }
};

/**
 * تنسيق الأرقام العادية
 */
export const formatNumber = (number) => {
    const numericNumber = parseFloat(number) || 0;
    return numericNumber.toLocaleString("ar-SA");
};

/**
 * تنسيق التاريخ حسب إعدادات النظام
 */
export const formatDate = (date, customSettings = null) => {
    if (!date) return "";

    const settings = customSettings || getSettings();
    const dateObj = new Date(date);

    // تحويل تنسيق Laravel إلى تنسيق JavaScript
    const formatMap = {
        "Y-m-d": { year: "numeric", month: "2-digit", day: "2-digit" },
        "d/m/Y": { day: "2-digit", month: "2-digit", year: "numeric" },
        "m/d/Y": { month: "2-digit", day: "2-digit", year: "numeric" },
        "d-m-Y": { day: "2-digit", month: "2-digit", year: "numeric" },
        "M j, Y": { year: "numeric", month: "short", day: "numeric" },
    };

    const formatOptions = formatMap[settings.date_format] || formatMap["Y-m-d"];

    try {
        return dateObj.toLocaleDateString("ar-SA", formatOptions);
    } catch (error) {
        return dateObj.toLocaleDateString("ar-SA");
    }
};

/**
 * تنسيق الوقت حسب إعدادات النظام
 */
export const formatTime = (time, customSettings = null) => {
    if (!time) return "";

    const settings = customSettings || getSettings();
    const timeObj = new Date(`2000-01-01 ${time}`);

    const is24Hour = settings.time_format === "H:i";

    try {
        return timeObj.toLocaleTimeString("ar-SA", {
            hour: "2-digit",
            minute: "2-digit",
            hour12: !is24Hour,
        });
    } catch (error) {
        return time;
    }
};

/**
 * تنسيق التاريخ والوقت معاً
 */
export const formatDateTime = (datetime, customSettings = null) => {
    if (!datetime) return "";

    const dateObj = new Date(datetime);
    const dateString = formatDate(dateObj, customSettings);
    const timeString = formatTime(
        dateObj.toTimeString().split(" ")[0],
        customSettings
    );

    return `${dateString} ${timeString}`;
};

/**
 * تنسيق النسب المئوية
 */
export const formatPercentage = (value, decimals = 1) => {
    const numericValue = parseFloat(value) || 0;
    return `${numericValue.toFixed(decimals)}%`;
};

/**
 * تقصير النصوص الطويلة
 */
export const truncateText = (text, maxLength = 50) => {
    if (!text) return "";
    if (text.length <= maxLength) return text;
    return text.substring(0, maxLength) + "...";
};

/**
 * تنسيق حالة الفاتورة
 */
export const formatInvoiceStatus = (status) => {
    const statusMap = {
        paid: { text: "مدفوعة", class: "bg-green-100 text-green-800" },
        unpaid: { text: "غير مدفوعة", class: "bg-red-100 text-red-800" },
        partial: {
            text: "مدفوعة جزئياً",
            class: "bg-yellow-100 text-yellow-800",
        },
        overdue: { text: "متأخرة", class: "bg-red-100 text-red-800" },
        draft: { text: "مسودة", class: "bg-gray-100 text-gray-800" },
    };

    return (
        statusMap[status] || {
            text: status,
            class: "bg-gray-100 text-gray-800",
        }
    );
};

/**
 * تنسيق حالة عرض السعر
 */
export const formatQuotationStatus = (status) => {
    const statusMap = {
        draft: { text: "مسودة", class: "bg-gray-100 text-gray-800" },
        sent: { text: "مرسل", class: "bg-blue-100 text-blue-800" },
        accepted: { text: "مقبول", class: "bg-green-100 text-green-800" },
        rejected: { text: "مرفوض", class: "bg-red-100 text-red-800" },
    };

    return (
        statusMap[status] || {
            text: status,
            class: "bg-gray-100 text-gray-800",
        }
    );
};
