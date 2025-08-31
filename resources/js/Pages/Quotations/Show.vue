<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";

const props = defineProps({
    quotation: Object,
});

const formatCurrency = (value) => {
    return value != null ? parseFloat(value).toFixed(2) : "0.00";
};

// --- دوال الإجراءات ---
function convertToInvoice() {
    if (
        confirm(
            "هل أنت متأكد من تحويل عرض السعر هذا إلى فاتورة؟ سيتم خصم الكميات من المخزون ولا يمكن التراجع عن هذه العملية."
        )
    ) {
        useForm({}).post(
            route("quotations.convertToInvoice", props.quotation.id)
        );
    }
}

function updateStatus(status) {
    const statusText =
        {
            sent: 'وضع علامة كـ "مرسل"',
            accepted: "قبول عرض السعر",
            rejected: "رفض عرض السعر",
        }[status] || "تحديث الحالة";

    if (confirm(`هل أنت متأكد من ${statusText}؟`)) {
        useForm({ status }).patch(
            route("quotations.updateStatus", props.quotation.id),
            {
                preserveScroll: true,
            }
        );
    }
}

// دالة مساعدة للحالة (Status)
const getStatusClass = (status) => {
    const classes = {
        draft: "bg-gray-100 text-gray-800",
        sent: "bg-blue-100 text-blue-800",
        accepted: "bg-green-100 text-green-800",
        rejected: "bg-red-100 text-red-800",
    };
    return classes[status] || "bg-gray-100";
};
const getStatusText = (status) => {
    const texts = {
        draft: "مسودة",
        sent: "مرسل",
        accepted: "مقبول",
        rejected: "مرفوض",
    };
    return texts[status] || "غير معروف";
};
</script>

<template>
    <Head :title="`عرض السعر #${quotation.quotation_number}`" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    تفاصيل عرض السعر: {{ quotation.quotation_number }}
                </h2>
                <!-- /// أزرار الإجراءات /// -->
                <div class="flex items-center space-x-2 space-x-reverse">
                    <button
                        @click="updateStatus('sent')"
                        v-if="
                            quotation.status === 'draft' &&
                            $page.props.auth.can.includes('invoices_edit')
                        "
                        class="px-4 py-2 bg-blue-600 text-white rounded-md text-xs uppercase hover:bg-blue-700"
                    >
                        وضع علامة كـ مرسل
                    </button>
                    <button
                        @click="updateStatus('accepted')"
                        v-if="
                            quotation.status === 'sent' &&
                            $page.props.auth.can.includes('invoices_edit')
                        "
                        class="px-4 py-2 bg-green-600 text-white rounded-md text-xs uppercase hover:bg-green-700"
                    >
                        قبول
                    </button>
                    <button
                        @click="updateStatus('rejected')"
                        v-if="
                            quotation.status === 'sent' &&
                            $page.props.auth.can.includes('invoices_edit')
                        "
                        class="px-4 py-2 bg-red-600 text-white rounded-md text-xs uppercase hover:bg-red-700"
                    >
                        رفض
                    </button>
                    <button
                        @click="convertToInvoice"
                        v-if="
                            quotation.status === 'accepted' &&
                            $page.props.auth.can.includes('invoices_create')
                        "
                        class="px-4 py-2 bg-indigo-600 text-white rounded-md text-xs uppercase hover:bg-indigo-700"
                    >
                        تحويل إلى فاتورة
                    </button>
                    <Link
                        :href="route('quotations.index')"
                        class="px-4 py-2 bg-white border rounded-md text-xs uppercase"
                        >العودة</Link
                    >
                </div>
            </div>
        </template>
        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div
                    v-if="
                        $page.props.flash &&
                        ($page.props.flash.success || $page.props.flash.error)
                    "
                    class="mb-4 p-4 rounded-md"
                    :class="
                        $page.props.flash.success
                            ? 'bg-green-100 text-green-700'
                            : 'bg-red-100 text-red-700'
                    "
                >
                    {{ $page.props.flash.success || $page.props.flash.error }}
                </div>
                <div class="bg-white p-8 sm:p-10 rounded-lg shadow-sm">
                    <div class="flex justify-between items-start pb-8 border-b">
                        <div class="flex items-center">
                            <img
                                v-if="$page.props.settings.company_logo"
                                :src="`/storage/${$page.props.settings.company_logo}`"
                                alt="Company Logo"
                                class="h-16 w-auto mr-4 rtl:ml-4 rtl:mr-0"
                            />
                            <div>
                                <h1 class="text-2xl font-bold text-gray-900">
                                    {{ $page.props.settings.company_name }}
                                </h1>
                                <p class="text-sm text-gray-600">
                                    {{ $page.props.settings.company_address }}
                                </p>
                                <p class="text-sm text-gray-600">
                                    {{ $page.props.settings.company_email }}
                                </p>
                                <p class="text-sm text-gray-600">
                                    {{ $page.props.settings.company_phone }}
                                </p>
                            </div>
                        </div>
                        <div class="text-right">
                            <h2 class="text-3xl font-bold text-gray-800">
                                عرض سعر
                            </h2>
                            <p class="text-gray-500">
                                {{ quotation.quotation_number }}
                            </p>
                            <div class="mt-2">
                                <span
                                    class="px-3 py-1 text-sm font-semibold rounded-full"
                                    :class="getStatusClass(quotation.status)"
                                >
                                    {{ getStatusText(quotation.status) }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4 mt-8">
                        <div>
                            <p class="font-bold text-gray-700">عرض سعر إلى:</p>
                            <p class="text-gray-900 font-semibold">
                                {{ quotation.customer.name }}
                            </p>
                            <p
                                v-if="quotation.customer.address"
                                class="text-gray-600"
                            >
                                {{ quotation.customer.address }}
                            </p>
                        </div>
                        <div class="text-right">
                            <p>
                                <strong class="font-semibold text-gray-700"
                                    >تاريخ العرض:</strong
                                >
                                {{ quotation.quotation_date }}
                            </p>
                            <p>
                                <strong class="font-semibold text-gray-700"
                                    >تاريخ الصلاحية:</strong
                                >
                                {{ quotation.expiry_date }}
                            </p>
                        </div>
                    </div>
                    <div class="mt-10">
                        <table class="w-full text-right">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="p-3 font-semibold text-sm">
                                        المنتج/الخدمة
                                    </th>
                                    <th
                                        class="p-3 font-semibold text-sm text-center"
                                    >
                                        الكمية
                                    </th>
                                    <th class="p-3 font-semibold text-sm">
                                        سعر الوحدة
                                    </th>
                                    <th class="p-3 font-semibold text-sm">
                                        الإجمالي
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="item in quotation.items"
                                    :key="item.id"
                                    class="border-b"
                                >
                                    <td class="p-3">{{ item.product.name }}</td>
                                    <td class="p-3 text-center">
                                        {{ item.quantity }}
                                    </td>
                                    <td class="p-3">
                                        {{ formatCurrency(item.unit_price) }}
                                    </td>
                                    <td class="p-3 font-semibold">
                                        {{ formatCurrency(item.total) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="flex justify-between mt-8">
                        <div class="w-1/2 text-gray-600">
                            <strong class="text-gray-700">ملاحظات:</strong>
                            <p>{{ quotation.notes || "لا توجد ملاحظات." }}</p>
                        </div>
                        <div class="w-2/5">
                            <div class="space-y-2">
                                <div class="flex justify-between">
                                    <span>المجموع الفرعي:</span>
                                    <span>{{
                                        formatCurrency(quotation.subtotal)
                                    }}</span>
                                </div>
                                <div class="flex justify-between text-red-600">
                                    <span>الخصم:</span>
                                    <span
                                        >-{{
                                            formatCurrency(
                                                quotation.discount_value
                                            )
                                        }}</span
                                    >
                                </div>
                                <div
                                    class="flex justify-between text-green-600"
                                >
                                    <span>الضريبة:</span>
                                    <span
                                        >+{{
                                            formatCurrency(quotation.tax_value)
                                        }}</span
                                    >
                                </div>
                                <div
                                    class="flex justify-between text-xl font-bold pt-2 border-t-2 border-gray-300"
                                >
                                    <span>الإجمالي النهائي:</span>
                                    <span>{{
                                        formatCurrency(quotation.total)
                                    }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
