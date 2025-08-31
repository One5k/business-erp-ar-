<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link } from "@inertiajs/vue3";
import { reactive, watch } from "vue";
import { router } from "@inertiajs/vue3";
import debounce from "lodash/debounce";

const props = defineProps({
    filters: Object,
    reports: Object,
});

// نموذج الفلاتر
const form = reactive({
    start_date: props.filters.start_date,
    end_date: props.filters.end_date,
});

// مراقبة التغييرات في الفلاتر وإرسال الطلب بعد تأخير بسيط
watch(
    form,
    debounce(() => {
        router.get(route("reports.index"), form, {
            preserveState: true,
            replace: true,
        });
    }, 300)
);

const formatCurrency = (value) => {
    return new Intl.NumberFormat("ar-SA", {
        style: "currency",
        currency: "SAR",
    }).format(value);
};
</script>

<template>
    <Head title="التقارير" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                التقارير المالية
            </h2>
        </template>
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- /// 1. قسم الفلاتر /// -->
                <div class="bg-white p-4 rounded-lg shadow-sm">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <h3
                            class="md:col-span-1 flex items-center text-lg font-semibold"
                        >
                            تصفية النتائج
                        </h3>
                        <div>
                            <label
                                for="start_date"
                                class="block text-sm font-medium text-gray-700"
                                >من تاريخ</label
                            >
                            <input
                                type="date"
                                id="start_date"
                                v-model="form.start_date"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"
                            />
                        </div>
                        <div>
                            <label
                                for="end_date"
                                class="block text-sm font-medium text-gray-700"
                                >إلى تاريخ</label
                            >
                            <input
                                type="date"
                                id="end_date"
                                v-model="form.end_date"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"
                            />
                        </div>
                    </div>
                </div>

                <!-- /// 2. بطاقات الملخص /// -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div
                        class="bg-white overflow-hidden shadow-sm rounded-lg p-6 text-center"
                    >
                        <h3 class="text-gray-500 text-sm font-medium uppercase">
                            إجمالي الإيرادات
                        </h3>
                        <p class="text-3xl font-bold mt-2 text-green-600">
                            {{ formatCurrency(reports.summary.totalRevenue) }}
                        </p>
                    </div>
                    <div
                        class="bg-white overflow-hidden shadow-sm rounded-lg p-6 text-center"
                    >
                        <h3 class="text-gray-500 text-sm font-medium uppercase">
                            إجمالي المصروفات
                        </h3>
                        <p class="text-3xl font-bold mt-2 text-red-600">
                            {{ formatCurrency(reports.summary.totalExpenses) }}
                        </p>
                    </div>
                    <div
                        class="bg-white overflow-hidden shadow-sm rounded-lg p-6 text-center"
                    >
                        <h3 class="text-gray-500 text-sm font-medium uppercase">
                            صافي الربح
                        </h3>
                        <p
                            class="text-3xl font-bold mt-2"
                            :class="
                                reports.summary.netProfit >= 0
                                    ? 'text-indigo-600'
                                    : 'text-red-600'
                            "
                        >
                            {{ formatCurrency(reports.summary.netProfit) }}
                        </p>
                    </div>
                </div>

                <!-- /// 3. الجداول التفصيلية /// -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- جدول الإيرادات -->
                    <div class="bg-white p-6 rounded-lg shadow-sm">
                        <h3 class="text-lg font-semibold mb-4">
                            تفاصيل الإيرادات (الفواتير المدفوعة)
                        </h3>
                        <div class="overflow-y-auto h-96">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="p-2 text-right">التاريخ</th>
                                        <th class="p-2 text-right">العميل</th>
                                        <th class="p-2 text-right">المبلغ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="invoice in reports.invoices"
                                        :key="invoice.id"
                                        class="border-t"
                                    >
                                        <td class="p-2">
                                            {{ invoice.invoice_date }}
                                        </td>
                                        <td class="p-2">
                                            {{ invoice.customer.name }}
                                        </td>
                                        <td class="p-2 font-mono">
                                            {{ formatCurrency(invoice.total) }}
                                        </td>
                                    </tr>
                                    <tr v-if="reports.invoices.length === 0">
                                        <td
                                            colspan="3"
                                            class="p-4 text-center text-gray-400"
                                        >
                                            لا توجد إيرادات في هذه الفترة.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <!-- جدول المصروفات -->
                    <div class="bg-white p-6 rounded-lg shadow-sm">
                        <h3 class="text-lg font-semibold mb-4">
                            تفاصيل المصروفات
                        </h3>
                        <div class="overflow-y-auto h-96">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="p-2 text-right">التاريخ</th>
                                        <th class="p-2 text-right">الوصف</th>
                                        <th class="p-2 text-right">المبلغ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="expense in reports.expenses"
                                        :key="expense.id"
                                        class="border-t"
                                    >
                                        <td class="p-2">
                                            {{ expense.expense_date }}
                                        </td>
                                        <td class="p-2">
                                            {{ expense.description }}
                                        </td>
                                        <td class="p-2 font-mono">
                                            {{ formatCurrency(expense.amount) }}
                                        </td>
                                    </tr>
                                    <tr v-if="reports.expenses.length === 0">
                                        <td
                                            colspan="3"
                                            class="p-4 text-center text-gray-400"
                                        >
                                            لا توجد مصروفات في هذه الفترة.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
