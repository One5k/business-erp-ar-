<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ref } from "vue";
import ConfirmDeleteModal from "@/Components/ConfirmDeleteModal.vue";
import {
    formatCurrency,
    formatDate,
    formatInvoiceStatus,
} from "@/Utils/formatters.js";
import { useSettings } from "@/Composables/useSettings.js";

const props = defineProps({
    invoices: Object,
});

// استخدام الإعدادات
const { currencySettings, dateTimeSettings } = useSettings();

const form = useForm({});
const confirmingDeletion = ref(false);
const confirmingVoid = ref(false);
const itemToDelete = ref(null);
const itemToVoid = ref(null);
const voidReason = ref("");

const openConfirmModal = (invoice) => {
    itemToDelete.value = invoice;
    confirmingDeletion.value = true;
};

const openVoidModal = (invoice) => {
    itemToVoid.value = invoice;
    voidReason.value = "";
    confirmingVoid.value = true;
};

const closeModal = () => {
    confirmingDeletion.value = false;
    confirmingVoid.value = false;
    itemToDelete.value = null;
    itemToVoid.value = null;
    voidReason.value = "";
};

const destroy = () => {
    form.delete(route("invoices.destroy", itemToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => closeModal(),
    });
};

const voidInvoice = () => {
    if (!voidReason.value.trim()) {
        alert("يرجى إدخال سبب الإلغاء");
        return;
    }

    form.post(route("invoices.void", itemToVoid.value.id), {
        data: { void_reason: voidReason.value },
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => closeModal(),
    });
};

const sendInvoice = (invoice) => {
    if (
        confirm(
            "هل أنت متأكد من إرسال هذه الفاتورة؟ لن تتمكن من تعديلها بعد الإرسال."
        )
    ) {
        form.post(route("invoices.send", invoice.id), {
            preserveScroll: true,
        });
    }
};

// تنسيق المبالغ باستخدام إعدادات النظام
const formatAmount = (amount) => {
    return formatCurrency(amount, {
        default_currency: currencySettings.value.currency,
        currency_symbol: currencySettings.value.symbol,
        currency_position: currencySettings.value.position,
        decimal_places: currencySettings.value.decimals,
    });
};

// تنسيق التاريخ باستخدام إعدادات النظام
const formatDateField = (date) => {
    return formatDate(date, {
        date_format: dateTimeSettings.value.dateFormat,
    });
};

// ألوان حالات الفواتير المحسّنة
const getStatusColor = (status) => {
    const colors = {
        draft: "bg-gray-100 text-gray-800",
        sent: "bg-blue-100 text-blue-800",
        paid: "bg-green-100 text-green-800",
        partial: "bg-yellow-100 text-yellow-800",
        overdue: "bg-red-100 text-red-800",
        void: "bg-red-100 text-red-800",
        cancelled: "bg-gray-100 text-gray-800",
    };
    return colors[status] || "bg-gray-100 text-gray-800";
};

// نصوص حالات الفواتير
const getStatusText = (status) => {
    const texts = {
        draft: "مسودة",
        sent: "مرسلة",
        paid: "مدفوعة",
        partial: "مدفوعة جزئياً",
        overdue: "متأخرة",
        void: "ملغية",
        cancelled: "محذوفة",
    };
    return texts[status] || status;
};
</script>

<template>
    <Head title="الفواتير" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                إدارة الفواتير
            </h2>
        </template>
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- رسالة النجاح -->
                <div
                    v-if="$page.props.flash && $page.props.flash.success"
                    class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-md"
                >
                    {{ $page.props.flash.success }}
                </div>

                <!-- رسالة الخطأ -->
                <div
                    v-if="$page.props.flash && $page.props.flash.error"
                    class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-md"
                >
                    {{ $page.props.flash.error }}
                </div>

                <!-- إحصائيات سريعة -->
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div
                                        class="w-8 h-8 bg-gray-500 rounded-md flex items-center justify-center"
                                    >
                                        <svg
                                            class="w-5 h-5 text-white"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1 rtl:mr-5 rtl:ml-0">
                                    <dl>
                                        <dt
                                            class="text-sm font-medium text-gray-500 truncate"
                                        >
                                            مسودات
                                        </dt>
                                        <dd
                                            class="text-lg font-semibold text-gray-600"
                                        >
                                            {{
                                                invoices.data.filter(
                                                    (i) => i.status === "draft"
                                                ).length
                                            }}
                                        </dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div
                                        class="w-8 h-8 bg-blue-500 rounded-md flex items-center justify-center"
                                    >
                                        <svg
                                            class="w-5 h-5 text-white"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1 rtl:mr-5 rtl:ml-0">
                                    <dl>
                                        <dt
                                            class="text-sm font-medium text-gray-500 truncate"
                                        >
                                            مرسلة
                                        </dt>
                                        <dd
                                            class="text-lg font-semibold text-blue-600"
                                        >
                                            {{
                                                invoices.data.filter(
                                                    (i) => i.status === "sent"
                                                ).length
                                            }}
                                        </dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div
                                        class="w-8 h-8 bg-green-500 rounded-md flex items-center justify-center"
                                    >
                                        <svg
                                            class="w-5 h-5 text-white"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M5 13l4 4L19 7"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1 rtl:mr-5 rtl:ml-0">
                                    <dl>
                                        <dt
                                            class="text-sm font-medium text-gray-500 truncate"
                                        >
                                            مدفوعة
                                        </dt>
                                        <dd
                                            class="text-lg font-semibold text-green-600"
                                        >
                                            {{
                                                invoices.data.filter(
                                                    (i) => i.status === "paid"
                                                ).length
                                            }}
                                        </dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div
                                        class="w-8 h-8 bg-red-500 rounded-md flex items-center justify-center"
                                    >
                                        <svg
                                            class="w-5 h-5 text-white"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1 rtl:mr-5 rtl:ml-0">
                                    <dl>
                                        <dt
                                            class="text-sm font-medium text-gray-500 truncate"
                                        >
                                            معلقة
                                        </dt>
                                        <dd
                                            class="text-lg font-semibold text-red-600"
                                        >
                                            {{
                                                invoices.data.filter((i) =>
                                                    [
                                                        "sent",
                                                        "partial",
                                                        "overdue",
                                                    ].includes(i.status)
                                                ).length
                                            }}
                                        </dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div
                                        class="w-8 h-8 bg-yellow-500 rounded-md flex items-center justify-center"
                                    >
                                        <svg
                                            class="w-5 h-5 text-white"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1 rtl:mr-5 rtl:ml-0">
                                    <dl>
                                        <dt
                                            class="text-sm font-medium text-gray-500 truncate"
                                        >
                                            إجمالي القيمة
                                        </dt>
                                        <dd
                                            class="text-lg font-semibold text-yellow-600"
                                        >
                                            {{
                                                formatAmount(
                                                    invoices.data
                                                        .filter(
                                                            (i) =>
                                                                i.status !==
                                                                "void"
                                                        )
                                                        .reduce(
                                                            (sum, i) =>
                                                                sum +
                                                                parseFloat(
                                                                    i.total
                                                                ),
                                                            0
                                                        )
                                                )
                                            }}
                                        </dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- زر إضافة جديد -->
                <div class="flex justify-end mb-4">
                    <Link
                        v-if="$page.props.auth.can.includes('invoices_create')"
                        :href="route('invoices.create')"
                        class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700"
                    >
                        إنشاء فاتورة جديدة
                    </Link>
                </div>

                <!-- جدول الفواتير -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead class="bg-gray-50 border-b">
                                <tr>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        رقم الفاتورة
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        العميل
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        تاريخ الفاتورة
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        المبلغ الإجمالي
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        المبلغ المدفوع
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        الحالة
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        الإجراءات
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr
                                    v-for="invoice in invoices.data"
                                    :key="invoice.id"
                                    class="hover:bg-gray-50"
                                    :class="{
                                        'bg-red-50': invoice.status === 'void',
                                    }"
                                >
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium text-blue-600"
                                    >
                                        <Link
                                            :href="
                                                route(
                                                    'invoices.show',
                                                    invoice.id
                                                )
                                            "
                                            class="hover:text-blue-800 hover:underline"
                                        >
                                            {{ invoice.invoice_number }}
                                        </Link>
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-900"
                                    >
                                        {{ invoice.customer.name }}
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-500"
                                    >
                                        {{
                                            formatDateField(
                                                invoice.invoice_date
                                            )
                                        }}
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium text-gray-900"
                                    >
                                        {{ formatAmount(invoice.total) }}
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-500"
                                    >
                                        {{
                                            formatAmount(
                                                invoice.paid_amount || 0
                                            )
                                        }}
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm"
                                    >
                                        <span
                                            :class="[
                                                'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                                getStatusColor(invoice.status),
                                            ]"
                                        >
                                            {{ getStatusText(invoice.status) }}
                                        </span>
                                        <div
                                            v-if="invoice.voided_at"
                                            class="text-xs text-gray-500 mt-1"
                                        >
                                            ملغاة:
                                            {{
                                                formatDateField(
                                                    invoice.voided_at
                                                )
                                            }}
                                        </div>
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium"
                                    >
                                        <div
                                            class="flex items-center justify-center space-x-2 space-x-reverse"
                                        >
                                            <!-- عرض -->
                                            <Link
                                                :href="
                                                    route(
                                                        'invoices.show',
                                                        invoice.id
                                                    )
                                                "
                                                class="text-blue-600 hover:text-blue-900"
                                                title="عرض"
                                            >
                                                <svg
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    class="h-5 w-5"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        d="M10 12a2 2 0 100-4 2 2 0 000 4z"
                                                    />
                                                    <path
                                                        fill-rule="evenodd"
                                                        d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z"
                                                        clip-rule="evenodd"
                                                    />
                                                </svg>
                                            </Link>

                                            <!-- إرسال (للمسودات فقط) -->
                                            <button
                                                v-if="
                                                    invoice.status === 'draft'
                                                "
                                                @click="sendInvoice(invoice)"
                                                class="text-green-600 hover:text-green-900"
                                                title="إرسال وتأكيد"
                                            >
                                                <svg
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    class="h-5 w-5"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z"
                                                    />
                                                </svg>
                                            </button>

                                            <!-- تعديل (للمسودات غير المدفوعة فقط) -->
                                            <Link
                                                v-if="
                                                    $page.props.auth.can.includes(
                                                        'invoices_edit'
                                                    ) &&
                                                    invoice.status ===
                                                        'draft' &&
                                                    invoice.paid_amount == 0
                                                "
                                                :href="
                                                    route(
                                                        'invoices.edit',
                                                        invoice.id
                                                    )
                                                "
                                                class="text-indigo-600 hover:text-indigo-900"
                                                title="تعديل"
                                            >
                                                <svg
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    class="h-5 w-5"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        d="M17.414 2.586a2 2 0 00-2.828 0L7 10.172V13h2.828l7.586-7.586a2 2 0 000-2.828z"
                                                    />
                                                    <path
                                                        fill-rule="evenodd"
                                                        d="M2 6a2 2 0 012-2h4a1 1 0 010 2H4v10h10v-4a1 1 0 112 0v4a2 2 0 01-2 2H4a2 2 0 01-2-2V6z"
                                                        clip-rule="evenodd"
                                                    />
                                                </svg>
                                            </Link>

                                            <!-- إلغاء (للفواتير المرسلة) -->
                                            <button
                                                v-if="
                                                    $page.props.auth.can.includes(
                                                        'invoices_edit'
                                                    ) &&
                                                    [
                                                        'sent',
                                                        'paid',
                                                        'partial',
                                                        'overdue',
                                                    ].includes(invoice.status)
                                                "
                                                @click="openVoidModal(invoice)"
                                                class="text-orange-600 hover:text-orange-900"
                                                title="إلغاء الفاتورة"
                                            >
                                                <svg
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    class="h-5 w-5"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        fill-rule="evenodd"
                                                        d="M13.477 14.89A6 6 0 015.11 6.524l8.367 8.368zm1.414-1.414L6.524 5.11a6 6 0 018.367 8.367zM18 10a8 8 0 11-16 0 8 8 0 0116 0z"
                                                        clip-rule="evenodd"
                                                    />
                                                </svg>
                                            </button>

                                            <!-- حذف (للمسودات غير المرسلة وغير المدفوعة فقط) -->
                                            <button
                                                v-if="
                                                    $page.props.auth.can.includes(
                                                        'invoices_delete'
                                                    ) &&
                                                    invoice.status ===
                                                        'draft' &&
                                                    invoice.paid_amount == 0 &&
                                                    !invoice.sent_at
                                                "
                                                @click="
                                                    openConfirmModal(invoice)
                                                "
                                                class="text-red-600 hover:text-red-900"
                                                title="حذف"
                                            >
                                                <svg
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    class="h-5 w-5"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        fill-rule="evenodd"
                                                        d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm4 0a1 1 0 012 0v6a1 1 0 11-2 0V8z"
                                                        clip-rule="evenodd"
                                                    />
                                                </svg>
                                            </button>

                                            <!-- إنشاء Credit Note (للفواتير المدفوعة) -->
                                            <Link
                                                v-if="invoice.status === 'paid'"
                                                :href="
                                                    route(
                                                        'invoices.createCreditNote',
                                                        invoice.id
                                                    )
                                                "
                                                class="text-purple-600 hover:text-purple-900"
                                                title="إنشاء إشعار دائن"
                                            >
                                                <svg
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    class="h-5 w-5"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"
                                                    />
                                                    <path
                                                        fill-rule="evenodd"
                                                        d="M4 5a2 2 0 012-2v1a1 1 0 102 0V3h8V3a1 1 0 102 0v1a2 2 0 012 2v6a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm2.5 6a1.5 1.5 0 100-3 1.5 1.5 0 000 3zm5 0a1.5 1.5 0 100-3 1.5 1.5 0 000 3zm-5 4a1.5 1.5 0 100-3 1.5 1.5 0 000 3zm5 0a1.5 1.5 0 100-3 1.5 1.5 0 000 3z"
                                                        clip-rule="evenodd"
                                                    />
                                                </svg>
                                            </Link>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="invoices.data.length === 0">
                                    <td
                                        colspan="7"
                                        class="px-6 py-4 whitespace-nowrap text-center text-gray-500"
                                    >
                                        لا توجد فواتير لعرضها.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div
                        v-if="invoices.links.length > 3"
                        class="px-6 py-3 bg-gray-50 border-t flex items-center justify-between"
                    >
                        <p class="text-sm text-gray-700">
                            عرض
                            <span class="font-medium">{{ invoices.from }}</span>
                            إلى
                            <span class="font-medium">{{ invoices.to }}</span>
                            من
                            <span class="font-medium">{{
                                invoices.total
                            }}</span>
                            نتائج
                        </p>
                        <div class="flex flex-wrap -mb-1">
                            <template
                                v-for="(link, key) in invoices.links"
                                :key="key"
                            >
                                <div
                                    v-if="link.url === null"
                                    class="mr-1 mb-1 px-4 py-3 text-sm leading-4 text-gray-400 border rounded"
                                    v-html="link.label"
                                />
                                <Link
                                    v-else
                                    class="mr-1 mb-1 px-4 py-3 text-sm leading-4 border rounded hover:bg-white focus:border-indigo-500 focus:text-indigo-500"
                                    :class="{
                                        'bg-blue-700 text-white': link.active,
                                    }"
                                    :href="link.url"
                                    v-html="link.label"
                                />
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- مودال تأكيد الحذف -->
        <ConfirmDeleteModal
            :show="confirmingDeletion"
            :title="'حذف الفاتورة'"
            :message="`هل أنت متأكد من حذف الفاتورة '${itemToDelete?.invoice_number}'؟ هذا الإجراء لا يمكن التراجع عنه.`"
            @close="closeModal"
            @confirm="destroy"
        />

        <!-- مودال تأكيد الإلغاء -->
        <div
            v-if="confirmingVoid"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
        >
            <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
                <h3 class="text-lg font-semibold mb-4">إلغاء الفاتورة</h3>
                <p class="text-gray-600 mb-4">
                    هل أنت متأكد من إلغاء الفاتورة
                    <strong>{{ itemToVoid?.invoice_number }}</strong
                    >؟ سيتم إرجاع المخزون تلقائياً.
                </p>

                <div class="mb-4">
                    <label class="block text-sm font-medium mb-2"
                        >سبب الإلغاء (مطلوب):</label
                    >
                    <textarea
                        v-model="voidReason"
                        rows="3"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md"
                        placeholder="أدخل سبب إلغاء الفاتورة..."
                        required
                    ></textarea>
                </div>

                <div class="flex justify-end space-x-2 space-x-reverse">
                    <button
                        @click="closeModal"
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400"
                    >
                        إلغاء
                    </button>
                    <button
                        @click="voidInvoice"
                        :disabled="!voidReason.trim()"
                        class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 disabled:bg-gray-400"
                    >
                        تأكيد الإلغاء
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
