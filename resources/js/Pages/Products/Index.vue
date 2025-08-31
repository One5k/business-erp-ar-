<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ref } from "vue";
import ConfirmDeleteModal from "@/Components/ConfirmDeleteModal.vue";
import { formatCurrency, formatNumber } from "@/Utils/formatters.js";
import { useSettings } from "@/Composables/useSettings.js";

const props = defineProps({
    products: Object,
});

// استخدام الإعدادات
const { currencySettings, inventorySettings } = useSettings();

const form = useForm({});
const confirmingDeletion = ref(false);
const itemToDelete = ref(null);

const openConfirmModal = (product) => {
    itemToDelete.value = product;
    confirmingDeletion.value = true;
};

const closeModal = () => {
    confirmingDeletion.value = false;
    itemToDelete.value = null;
};

const destroy = () => {
    form.delete(route("products.destroy", itemToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => closeModal(),
    });
};

// تنسيق الأسعار باستخدام إعدادات النظام
const formatAmount = (amount) => {
    return formatCurrency(amount, {
        default_currency: currencySettings.value.currency,
        currency_symbol: currencySettings.value.symbol,
        currency_position: currencySettings.value.position,
        decimal_places: currencySettings.value.decimals,
    });
};

// فحص المخزون المنخفض حسب الإعدادات
const isLowStock = (quantity) => {
    return quantity <= inventorySettings.value.lowStockThreshold;
};

// تنسيق نوع المنتج
const getProductType = (type) => {
    return type === "product" ? "منتج" : "خدمة";
};

// لون حالة المخزون
const getStockStatusColor = (product) => {
    if (product.type === "service") {
        return "bg-blue-100 text-blue-800";
    }

    if (product.quantity === 0) {
        return "bg-red-100 text-red-800";
    }

    if (isLowStock(product.quantity)) {
        return "bg-yellow-100 text-yellow-800";
    }

    return "bg-green-100 text-green-800";
};

// نص حالة المخزون
const getStockStatusText = (product) => {
    if (product.type === "service") {
        return "خدمة";
    }

    if (product.quantity === 0) {
        return "نفذ المخزون";
    }

    if (isLowStock(product.quantity)) {
        return "مخزون منخفض";
    }

    return "متوفر";
};
</script>

<template>
    <Head title="المنتجات والخدمات" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                إدارة المنتجات والخدمات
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

                <!-- إحصائيات سريعة -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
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
                                                d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1 rtl:mr-5 rtl:ml-0">
                                    <dl>
                                        <dt
                                            class="text-sm font-medium text-gray-500 truncate"
                                        >
                                            إجمالي المنتجات
                                        </dt>
                                        <dd
                                            class="text-lg font-semibold text-gray-900"
                                        >
                                            {{ formatNumber(products.total) }}
                                        </dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- عدد المنتجات منخفضة المخزون -->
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
                                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1 rtl:mr-5 rtl:ml-0">
                                    <dl>
                                        <dt
                                            class="text-sm font-medium text-gray-500 truncate"
                                        >
                                            مخزون منخفض
                                        </dt>
                                        <dd
                                            class="text-lg font-semibold text-yellow-600"
                                        >
                                            {{
                                                formatNumber(
                                                    products.data.filter(
                                                        (p) =>
                                                            p.type ===
                                                                "product" &&
                                                            isLowStock(
                                                                p.quantity
                                                            )
                                                    ).length
                                                )
                                            }}
                                        </dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- إجمالي قيمة المخزون -->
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
                                            قيمة المخزون
                                        </dt>
                                        <dd
                                            class="text-lg font-semibold text-green-600"
                                        >
                                            {{
                                                formatAmount(
                                                    products.data
                                                        .filter(
                                                            (p) =>
                                                                p.type ===
                                                                "product"
                                                        )
                                                        .reduce(
                                                            (sum, p) =>
                                                                sum +
                                                                p.purchase_price *
                                                                    p.quantity,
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

                    <!-- عتبة التنبيه -->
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
                                                d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"
                                            ></path>
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1 rtl:mr-5 rtl:ml-0">
                                    <dl>
                                        <dt
                                            class="text-sm font-medium text-gray-500 truncate"
                                        >
                                            عتبة التنبيه
                                        </dt>
                                        <dd
                                            class="text-lg font-semibold text-gray-900"
                                        >
                                            {{
                                                formatNumber(
                                                    inventorySettings.lowStockThreshold
                                                )
                                            }}
                                            قطعة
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
                        v-if="$page.props.auth.can.includes('products_create')"
                        :href="route('products.create')"
                        class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700"
                    >
                        إضافة منتج/خدمة جديدة
                    </Link>
                </div>

                <!-- جدول المنتجات -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead class="bg-gray-50 border-b">
                                <tr>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        المنتج/الخدمة
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        النوع
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        سعر الشراء
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        سعر البيع
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        المخزون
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
                                    v-for="product in products.data"
                                    :key="product.id"
                                    class="hover:bg-gray-50"
                                    :class="{
                                        'bg-red-50':
                                            product.type === 'product' &&
                                            product.quantity === 0,
                                    }"
                                >
                                    <td class="px-6 py-4 text-right">
                                        <div>
                                            <div
                                                class="text-sm font-medium text-gray-900"
                                            >
                                                {{ product.name }}
                                            </div>
                                            <div
                                                v-if="product.description"
                                                class="text-sm text-gray-500 truncate max-w-xs"
                                            >
                                                {{ product.description }}
                                            </div>
                                        </div>
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-900"
                                    >
                                        <span
                                            :class="[
                                                'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                                product.type === 'product'
                                                    ? 'bg-blue-100 text-blue-800'
                                                    : 'bg-purple-100 text-purple-800',
                                            ]"
                                        >
                                            {{ getProductType(product.type) }}
                                        </span>
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-900"
                                    >
                                        {{
                                            formatAmount(product.purchase_price)
                                        }}
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-900"
                                    >
                                        <span
                                            class="font-medium text-green-600"
                                        >
                                            {{
                                                formatAmount(product.sale_price)
                                            }}
                                        </span>
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-900"
                                    >
                                        <span v-if="product.type === 'product'">
                                            {{ formatNumber(product.quantity) }}
                                        </span>
                                        <span v-else class="text-gray-400"
                                            >-</span
                                        >
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm"
                                    >
                                        <span
                                            :class="[
                                                'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                                getStockStatusColor(product),
                                            ]"
                                        >
                                            {{ getStockStatusText(product) }}
                                        </span>
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium"
                                    >
                                        <div
                                            class="flex items-center justify-center space-x-4 space-x-reverse"
                                        >
                                            <Link
                                                v-if="
                                                    $page.props.auth.can.includes(
                                                        'products_edit'
                                                    )
                                                "
                                                :href="
                                                    route(
                                                        'products.edit',
                                                        product.id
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
                                            <button
                                                v-if="
                                                    $page.props.auth.can.includes(
                                                        'products_delete'
                                                    )
                                                "
                                                @click="
                                                    openConfirmModal(product)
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
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="products.data.length === 0">
                                    <td
                                        colspan="7"
                                        class="px-6 py-4 whitespace-nowrap text-center text-gray-500"
                                    >
                                        لا يوجد منتجات/خدمات لعرضها.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div
                        v-if="products.links.length > 3"
                        class="px-6 py-3 bg-gray-50 border-t flex items-center justify-between"
                    >
                        <p class="text-sm text-gray-700">
                            عرض
                            <span class="font-medium">{{ products.from }}</span>
                            إلى
                            <span class="font-medium">{{ products.to }}</span>
                            من
                            <span class="font-medium">{{
                                products.total
                            }}</span>
                            نتائج
                        </p>
                        <div class="flex flex-wrap -mb-1">
                            <template
                                v-for="(link, key) in products.links"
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
            :title="
                'حذف ' +
                (itemToDelete?.type === 'product' ? 'المنتج' : 'الخدمة')
            "
            :message="`هل أنت متأكد من حذف ${
                itemToDelete?.type === 'product' ? 'المنتج' : 'الخدمة'
            } '${itemToDelete?.name}'؟`"
            @close="closeModal"
            @confirm="destroy"
        />
    </AuthenticatedLayout>
</template>
