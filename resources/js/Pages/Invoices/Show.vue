<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import { onMounted, onUnmounted } from "vue";

const props = defineProps({
    invoice: Object,
});

const formatCurrency = (value) => {
    return value != null ? parseFloat(value).toFixed(2) : "0.00";
};

const paymentForm = useForm({
    amount:
        props.invoice.remaining_amount > 0
            ? props.invoice.remaining_amount.toFixed(2)
            : "0.00",
    payment_date: new Date().toISOString().slice(0, 10),
    payment_method: "bank_transfer",
    notes: "",
});

const submitPayment = () => {
    paymentForm.post(route("payments.store", props.invoice.id), {
        preserveScroll: true,
        onSuccess: () => {
            paymentForm.amount =
                props.invoice.remaining_amount > 0
                    ? props.invoice.remaining_amount.toFixed(2)
                    : "0.00";
            paymentForm.reset("notes");
        },
    });
};

const printStyles = `
    @media print {
        body * { visibility: hidden; }
        .print-container, .print-container * { visibility: visible; }
        .print-container { position: absolute; left: 0; top: 0; width: 100%; margin: 0; padding: 0; box-shadow: none !important; border: none !important; }
        .print-hide { display: none !important; }
    }
`;

onMounted(() => {
    const styleEl = document.createElement("style");
    styleEl.id = "dynamic-print-styles";
    styleEl.innerHTML = printStyles;
    document.head.appendChild(styleEl);
});

onUnmounted(() => {
    const styleEl = document.getElementById("dynamic-print-styles");
    if (styleEl) {
        document.head.removeChild(styleEl);
    }
});
</script>
<template>
    <Head :title="`فاتورة #${invoice.invoice_number}`" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center print-hide">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    تفاصيل الفاتورة: {{ invoice.invoice_number }}
                </h2>
                <div class="space-x-2 space-x-reverse">
                    <button
                        @click="window.print()"
                        class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700"
                    >
                        طباعة / PDF
                    </button>
                    <Link
                        :href="route('invoices.index')"
                        class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50"
                    >
                        العودة للفواتير
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <div
                    v-if="$page.props.flash && $page.props.flash.success"
                    class="p-4 bg-green-100 border border-green-400 text-green-700 rounded-md print-hide"
                >
                    {{ $page.props.flash.success }}
                </div>

                <div
                    class="bg-white p-8 sm:p-10 rounded-lg shadow-sm print-container"
                >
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
                                فاتورة
                            </h2>
                            <p class="text-gray-500">
                                {{ invoice.invoice_number }}
                            </p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4 mt-8">
                        <div>
                            <p class="font-bold text-gray-700">فاتورة إلى:</p>
                            <p class="text-gray-900 font-semibold">
                                {{ invoice.customer.name }}
                            </p>
                            <p
                                v-if="invoice.customer.address"
                                class="text-gray-600"
                            >
                                {{ invoice.customer.address }}
                            </p>
                        </div>
                        <div class="text-right">
                            <p>
                                <strong class="font-semibold text-gray-700"
                                    >تاريخ الفاتورة:</strong
                                >
                                {{ invoice.invoice_date }}
                            </p>
                            <p>
                                <strong class="font-semibold text-gray-700"
                                    >تاريخ الاستحقاق:</strong
                                >
                                {{ invoice.due_date }}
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
                                    v-for="item in invoice.items"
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
                            <p>{{ invoice.notes || "لا توجد ملاحظات." }}</p>
                        </div>
                        <div class="w-2/5">
                            <div class="space-y-2">
                                <div class="flex justify-between">
                                    <span>المجموع الفرعي:</span>
                                    <span>{{
                                        formatCurrency(invoice.subtotal)
                                    }}</span>
                                </div>
                                <div class="flex justify-between text-red-600">
                                    <span>الخصم:</span>
                                    <span
                                        >-{{
                                            formatCurrency(
                                                invoice.discount_value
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
                                            formatCurrency(invoice.tax_value)
                                        }}</span
                                    >
                                </div>
                                <div
                                    class="flex justify-between font-semibold border-t pt-2 mt-2"
                                >
                                    <span>المبلغ المدفوع:</span>
                                    <span class="text-green-700">{{
                                        formatCurrency(invoice.paid_amount)
                                    }}</span>
                                </div>
                                <div
                                    class="flex justify-between text-xl font-bold pt-2 border-t-2 border-gray-300"
                                >
                                    <span>المبلغ المتبقي:</span>
                                    <span>{{
                                        formatCurrency(invoice.remaining_amount)
                                    }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- /// بداية قسم سجل المدفوعات /// -->
                <div
                    v-if="invoice.payments && invoice.payments.length > 0"
                    class="bg-white p-8 rounded-lg shadow-sm print-hide"
                >
                    <h3 class="text-lg font-bold mb-4">سجل المدفوعات</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="p-3 text-right font-semibold">
                                        تاريخ الدفع
                                    </th>
                                    <th class="p-3 text-right font-semibold">
                                        المبلغ
                                    </th>
                                    <th class="p-3 text-right font-semibold">
                                        طريقة الدفع
                                    </th>
                                    <th class="p-3 text-right font-semibold">
                                        ملاحظات
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="payment in invoice.payments"
                                    :key="payment.id"
                                    class="border-b"
                                >
                                    <td class="p-3">
                                        {{ payment.payment_date }}
                                    </td>
                                    <td class="p-3 font-mono">
                                        {{ formatCurrency(payment.amount) }}
                                    </td>
                                    <td class="p-3">
                                        {{
                                            {
                                                bank_transfer: "تحويل بنكي",
                                                cash: "نقداً",
                                                credit_card: "بطاقة ائتمان",
                                                other: "أخرى",
                                            }[payment.payment_method]
                                        }}
                                    </td>
                                    <td class="p-3">
                                        {{ payment.notes || "-" }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- /// نهاية قسم سجل المدفوعات /// -->

                <div
                    class="bg-white p-8 rounded-lg shadow-sm print-hide"
                    v-if="
                        invoice.status !== 'paid' &&
                        invoice.remaining_amount > 0
                    "
                >
                    <h3 class="text-lg font-bold mb-4">تسجيل دفعة جديدة</h3>
                    <form @submit.prevent="submitPayment" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <InputLabel for="amount" value="المبلغ" />
                                <TextInput
                                    id="amount"
                                    type="number"
                                    step="0.01"
                                    class="mt-1 block w-full"
                                    v-model="paymentForm.amount"
                                    required
                                />
                                <InputError
                                    class="mt-2"
                                    :message="paymentForm.errors.amount"
                                />
                            </div>
                            <div>
                                <InputLabel
                                    for="payment_date"
                                    value="تاريخ الدفع"
                                />
                                <TextInput
                                    id="payment_date"
                                    type="date"
                                    class="mt-1 block w-full"
                                    v-model="paymentForm.payment_date"
                                    required
                                />
                                <InputError
                                    class="mt-2"
                                    :message="paymentForm.errors.payment_date"
                                />
                            </div>
                            <div>
                                <InputLabel
                                    for="payment_method"
                                    value="طريقة الدفع"
                                />
                                <select
                                    id="payment_method"
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                    v-model="paymentForm.payment_method"
                                >
                                    <option value="bank_transfer">
                                        تحويل بنكي
                                    </option>
                                    <option value="cash">نقداً</option>
                                    <option value="credit_card">
                                        بطاقة ائتمان
                                    </option>
                                    <option value="other">أخرى</option>
                                </select>
                                <InputError
                                    class="mt-2"
                                    :message="paymentForm.errors.payment_method"
                                />
                            </div>
                        </div>
                        <div>
                            <InputLabel for="notes" value="ملاحظات الدفعة" />
                            <textarea
                                id="notes"
                                v-model="paymentForm.notes"
                                rows="2"
                                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                            ></textarea>
                            <InputError
                                class="mt-2"
                                :message="paymentForm.errors.notes"
                            />
                        </div>
                        <div class="flex justify-end">
                            <PrimaryButton
                                :disabled="
                                    paymentForm.processing ||
                                    paymentForm.amount <= 0
                                "
                                >تسجيل الدفعة</PrimaryButton
                            >
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
