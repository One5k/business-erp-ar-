<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ref, computed } from "vue";
import { router } from "@inertiajs/vue3";
import debounce from "lodash/debounce";
import vSelect from "vue-select";
import "vue-select/dist/vue-select.css";

const props = defineProps({
    filters: Object,
    customers: Array,
    selectedCustomer: Object,
    openingBalance: Number,
    transactions: Array,
});

const form = useForm({
    customer_id: props.filters.customer_id || null,
    start_date:
        props.filters.start_date ||
        new Date(new Date().setMonth(new Date().getMonth() - 1))
            .toISOString()
            .slice(0, 10),
    end_date: props.filters.end_date || new Date().toISOString().slice(0, 10),
});

const searchCustomer = debounce((query, loading) => {
    if (query) {
        router.get(
            route("reports.customerStatement"),
            { search_customer: query },
            {
                preserveState: true,
                preserveScroll: true,
            }
        );
    }
}, 500);

const submitFilter = () => {
    form.get(route("reports.customerStatement"), {
        preserveState: true,
        preserveScroll: true,
    });
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat("ar-SA", {
        style: "currency",
        currency: "SAR",
    }).format(value);
};

let currentBalance = props.openingBalance;
const runningBalance = (transaction) => {
    currentBalance = currentBalance + transaction.debit - transaction.credit;
    return currentBalance;
};

// إعادة تعيين الرصيد عند تغيير الفلاتر
const resetBalance = () => {
    currentBalance = props.openingBalance;
};
</script>

<template>
    <Head title="كشف حساب عميل" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                تقرير كشف حساب عميل
            </h2>
        </template>
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- قسم الفلاتر -->
                <div class="bg-white p-4 rounded-lg shadow-sm">
                    <form
                        @submit.prevent="submitFilter"
                        class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end"
                    >
                        <div class="md:col-span-2">
                            <label
                                class="block text-sm font-medium text-gray-700"
                                >اختر العميل</label
                            >
                            <v-select
                                :options="customers"
                                label="name"
                                :reduce="(customer) => customer.id"
                                v-model="form.customer_id"
                                placeholder="ابحث عن عميل..."
                                :filterable="false"
                                @search="searchCustomer"
                                dir="rtl"
                                class="mt-1"
                            />
                        </div>
                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700"
                                >من تاريخ</label
                            >
                            <input
                                type="date"
                                v-model="form.start_date"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"
                            />
                        </div>
                        <div>
                            <button
                                type="submit"
                                class="w-full inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700"
                            >
                                عرض التقرير
                            </button>
                        </div>
                    </form>
                </div>

                <!-- قسم التقرير -->
                <div
                    v-if="selectedCustomer"
                    class="bg-white p-6 rounded-lg shadow-sm"
                >
                    <h3 class="text-lg font-bold mb-2">
                        كشف حساب للعميل: {{ selectedCustomer.name }}
                    </h3>
                    <p class="text-sm text-gray-600 mb-4">
                        للفترة من {{ form.start_date }} إلى {{ form.end_date }}
                    </p>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="p-2 text-right">التاريخ</th>
                                    <th class="p-2 text-right">البيان</th>
                                    <th class="p-2 text-right">مدين</th>
                                    <th class="p-2 text-right">دائن</th>
                                    <th class="p-2 text-right">الرصيد</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="border-b bg-gray-100 font-bold">
                                    <td colspan="4" class="p-2 text-right">
                                        رصيد افتتاحي
                                    </td>
                                    <td class="p-2 text-right font-mono">
                                        {{ formatCurrency(openingBalance) }}
                                    </td>
                                </tr>
                                <tr
                                    v-for="(transaction, index) in transactions"
                                    :key="index"
                                    class="border-b"
                                >
                                    <td class="p-2">{{ transaction.date }}</td>
                                    <td class="p-2">
                                        {{ transaction.description }}
                                    </td>
                                    <td class="p-2 text-green-600 font-mono">
                                        {{
                                            transaction.debit > 0
                                                ? formatCurrency(
                                                      transaction.debit
                                                  )
                                                : "-"
                                        }}
                                    </td>
                                    <td class="p-2 text-red-600 font-mono">
                                        {{
                                            transaction.credit > 0
                                                ? formatCurrency(
                                                      transaction.credit
                                                  )
                                                : "-"
                                        }}
                                    </td>
                                    <td class="p-2 font-mono">
                                        {{
                                            formatCurrency(
                                                runningBalance(transaction)
                                            )
                                        }}
                                    </td>
                                </tr>
                                <tr v-if="transactions.length === 0">
                                    <td
                                        colspan="5"
                                        class="p-4 text-center text-gray-400"
                                    >
                                        لا توجد معاملات في هذه الفترة.
                                    </td>
                                </tr>
                                <tr class="border-t-2 bg-gray-100 font-bold">
                                    <td colspan="4" class="p-2 text-right">
                                        رصيد ختامي
                                    </td>
                                    <td class="p-2 text-right font-mono">
                                        {{ formatCurrency(currentBalance) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <!-- إعادة تعيين الرصيد عند انتهاء العرض -->
                        {{ resetBalance() }}
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
