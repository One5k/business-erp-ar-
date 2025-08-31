<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link } from "@inertiajs/vue3";

const props = defineProps({
    purchase: Object,
});

const formatCurrency = (value) => {
    return value != null ? parseFloat(value).toFixed(2) : "0.00";
};
</script>

<template>
    <Head :title="`فاتورة شراء #${purchase.purchase_number}`" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    تفاصيل فاتورة الشراء: {{ purchase.purchase_number }}
                </h2>
                <Link
                    :href="route('purchases.index')"
                    class="px-4 py-2 bg-white border rounded-md text-xs uppercase"
                    >العودة</Link
                >
            </div>
        </template>
        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white p-8 sm:p-10 rounded-lg shadow-sm">
                    <div class="flex justify-between items-start pb-8 border-b">
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900">
                                فاتورة شراء
                            </h1>
                            <p class="text-gray-500">
                                {{ purchase.purchase_number }}
                            </p>
                        </div>
                        <div class="text-right">
                            <h2 class="text-2xl font-bold text-gray-800">
                                {{ $page.props.settings.company_name }}
                            </h2>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4 mt-8">
                        <div>
                            <p class="font-bold text-gray-700">المورد:</p>
                            <p class="text-gray-900 font-semibold">
                                {{ purchase.supplier.name }}
                            </p>
                        </div>
                        <div class="text-right">
                            <p>
                                <strong class="font-semibold text-gray-700"
                                    >تاريخ الشراء:</strong
                                >
                                {{ purchase.purchase_date }}
                            </p>
                        </div>
                    </div>
                    <div class="mt-10">
                        <table class="w-full text-right">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="p-3 font-semibold text-sm">
                                        المنتج
                                    </th>
                                    <th
                                        class="p-3 font-semibold text-sm text-center"
                                    >
                                        الكمية
                                    </th>
                                    <th class="p-3 font-semibold text-sm">
                                        سعر الشراء
                                    </th>
                                    <th class="p-3 font-semibold text-sm">
                                        الإجمالي
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="item in purchase.items"
                                    :key="item.id"
                                    class="border-b"
                                >
                                    <td class="p-3">{{ item.product.name }}</td>
                                    <td class="p-3 text-center">
                                        {{ item.quantity }}
                                    </td>
                                    <td class="p-3 font-mono">
                                        {{ formatCurrency(item.unit_price) }}
                                    </td>
                                    <td class="p-3 font-semibold font-mono">
                                        {{ formatCurrency(item.total) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="flex justify-between mt-8">
                        <div class="w-1/2 text-gray-600">
                            <strong class="text-gray-700">ملاحظات:</strong>
                            <p>{{ purchase.notes || "لا توجد ملاحظات." }}</p>
                        </div>
                        <div class="w-2/5">
                            <div class="space-y-2">
                                <div
                                    class="flex justify-between text-xl font-bold pt-2 border-t-2 border-gray-300"
                                >
                                    <span>الإجمالي النهائي:</span>
                                    <span class="font-mono">{{
                                        formatCurrency(purchase.total)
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
