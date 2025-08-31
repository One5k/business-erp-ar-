<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { ref, onMounted, nextTick } from "vue";
import Chart from "chart.js/auto";
import {
    formatCurrency,
    formatNumber,
    formatDate,
    formatInvoiceStatus,
} from "@/Utils/formatters.js";
import { useSettings } from "@/Composables/useSettings.js";

const props = defineProps({
    stats: Object,
    charts: Object,
    lists: Object,
    notifications: Array,
    filters: Object,
});

// استخدام الإعدادات
const { currencySettings, inventorySettings } = useSettings();

const weeklyChartRef = ref(null);
const monthlyChartRef = ref(null);
const profitChartRef = ref(null);
const productsChartRef = ref(null);

const selectedPeriod = ref(props.filters.period);

// تحديث الفترة الزمنية
const updatePeriod = () => {
    router.get(
        route("dashboard"),
        { period: selectedPeriod.value },
        {
            preserveState: true,
            preserveScroll: true,
        }
    );
};

// إعداد الرسوم البيانية
onMounted(() => {
    // رسم بياني أسبوعي
    if (weeklyChartRef.value) {
        new Chart(weeklyChartRef.value, {
            type: "line",
            data: {
                labels: props.charts.weekly.map((item) => item.date),
                datasets: [
                    {
                        label: "الإيرادات",
                        data: props.charts.weekly.map((item) => item.revenue),
                        borderColor: "#10B981",
                        backgroundColor: "rgba(16, 185, 129, 0.1)",
                        tension: 0.4,
                        fill: true,
                    },
                    {
                        label: "المصروفات",
                        data: props.charts.weekly.map((item) => item.expenses),
                        borderColor: "#EF4444",
                        backgroundColor: "rgba(239, 68, 68, 0.1)",
                        tension: 0.4,
                        fill: true,
                    },
                ],
            },
            options: {
                responsive: true,
                interaction: {
                    intersect: false,
                },
                plugins: {
                    legend: {
                        position: "top",
                    },
                    title: {
                        display: true,
                        text: "الأداء الأسبوعي (آخر 7 أيام)",
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function (value) {
                                return formatCurrency(value);
                            },
                        },
                    },
                },
            },
        });
    }

    // رسم بياني شهري
    if (monthlyChartRef.value) {
        new Chart(monthlyChartRef.value, {
            type: "bar",
            data: {
                labels: props.charts.monthly.map((item) => item.month),
                datasets: [
                    {
                        label: "الإيرادات",
                        data: props.charts.monthly.map((item) => item.revenue),
                        backgroundColor: "#10B981",
                    },
                    {
                        label: "المصروفات",
                        data: props.charts.monthly.map((item) => item.expenses),
                        backgroundColor: "#EF4444",
                    },
                    {
                        label: "صافي الربح",
                        data: props.charts.monthly.map((item) => item.profit),
                        backgroundColor: "#3B82F6",
                    },
                ],
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: "top",
                    },
                    title: {
                        display: true,
                        text: "الأداء الشهري (آخر 6 أشهر)",
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function (value) {
                                return formatCurrency(value);
                            },
                        },
                    },
                },
            },
        });
    }

    // رسم بياني دائري للربحية
    if (profitChartRef.value) {
        new Chart(profitChartRef.value, {
            type: "doughnut",
            data: {
                labels: ["الإيرادات", "المصروفات"],
                datasets: [
                    {
                        data: [
                            props.stats.totalRevenue,
                            props.stats.totalExpenses,
                        ],
                        backgroundColor: ["#10B981", "#EF4444"],
                        borderWidth: 0,
                    },
                ],
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: "bottom",
                    },
                    title: {
                        display: true,
                        text: "نسبة الإيرادات والمصروفات",
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return (
                                    context.label +
                                    ": " +
                                    formatCurrency(context.parsed)
                                );
                            },
                        },
                    },
                },
            },
        });
    }

    // رسم بياني للمنتجات الأكثر مبيعاً
    if (productsChartRef.value && props.lists.topProducts.length > 0) {
        new Chart(productsChartRef.value, {
            type: "bar",
            data: {
                labels: props.lists.topProducts.map((item) => item.name),
                datasets: [
                    {
                        label: "الكمية المباعة",
                        data: props.lists.topProducts.map(
                            (item) => item.total_sold
                        ),
                        backgroundColor: "#6366F1",
                    },
                ],
            },
            options: {
                responsive: true,
                indexAxis: "y",
                plugins: {
                    legend: {
                        display: false,
                    },
                    title: {
                        display: true,
                        text: "أفضل المنتجات مبيعاً",
                    },
                },
                scales: {
                    x: {
                        beginAtZero: true,
                    },
                },
            },
        });
    }
});

// فحص إنذار المخزون
const isLowStock = (quantity) => {
    return quantity <= inventorySettings.value.lowStockThreshold;
};
</script>

<template>
    <Head title="لوحة التحكم" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    لوحة التحكم
                </h2>
                <div class="flex items-center space-x-4 space-x-reverse">
                    <select
                        v-model="selectedPeriod"
                        @change="updatePeriod"
                        class="rounded-md border-gray-300 text-sm"
                    >
                        <option value="today">اليوم</option>
                        <option value="last_7_days">آخر 7 أيام</option>
                        <option value="last_30_days">آخر 30 يوم</option>
                        <option value="this_month">هذا الشهر</option>
                        <option value="this_year">هذا العام</option>
                    </select>
                </div>
            </div>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- الإشعارات -->
                <div v-if="notifications.length > 0" class="mb-6">
                    <div
                        class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"
                    >
                        <div
                            v-for="notification in notifications"
                            :key="notification.title"
                            :class="[
                                'p-4 rounded-lg border-l-4',
                                notification.type === 'success'
                                    ? 'bg-green-50 border-green-400'
                                    : '',
                                notification.type === 'warning'
                                    ? 'bg-yellow-50 border-yellow-400'
                                    : '',
                                notification.type === 'danger'
                                    ? 'bg-red-50 border-red-400'
                                    : '',
                            ]"
                        >
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg
                                        v-if="notification.type === 'success'"
                                        class="h-5 w-5 text-green-400"
                                        fill="currentColor"
                                        viewBox="0 0 20 20"
                                    >
                                        <path
                                            fill-rule="evenodd"
                                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                    <svg
                                        v-else-if="
                                            notification.type === 'warning'
                                        "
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
                                    <svg
                                        v-else
                                        class="h-5 w-5 text-red-400"
                                        fill="currentColor"
                                        viewBox="0 0 20 20"
                                    >
                                        <path
                                            fill-rule="evenodd"
                                            d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                </div>
                                <div class="ml-3 rtl:mr-3 rtl:ml-0">
                                    <h3
                                        class="text-sm font-medium text-gray-800"
                                    >
                                        {{ notification.title }}
                                    </h3>
                                    <div class="mt-1 text-sm text-gray-600">
                                        {{ notification.message }}
                                    </div>
                                    <div
                                        v-if="notification.action"
                                        class="mt-2"
                                    >
                                        <Link
                                            :href="notification.link"
                                            class="text-sm font-medium text-blue-600 hover:text-blue-500"
                                        >
                                            {{ notification.action }}
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- KPIs الرئيسية -->
                <div
                    class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8"
                >
                    <!-- إجمالي الإيرادات -->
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
                                            إجمالي الإيرادات
                                        </dt>
                                        <dd class="flex items-baseline">
                                            <div
                                                class="text-2xl font-semibold text-gray-900"
                                            >
                                                {{
                                                    formatCurrency(
                                                        stats.totalRevenue
                                                    )
                                                }}
                                            </div>
                                            <div
                                                v-if="stats.revenueGrowth !== 0"
                                                :class="[
                                                    'ml-2 rtl:mr-2 rtl:ml-0 flex items-baseline text-sm font-semibold',
                                                    stats.revenueGrowth > 0
                                                        ? 'text-green-600'
                                                        : 'text-red-600',
                                                ]"
                                            >
                                                <svg
                                                    v-if="
                                                        stats.revenueGrowth > 0
                                                    "
                                                    class="self-center flex-shrink-0 h-4 w-4 text-green-500"
                                                    fill="currentColor"
                                                    viewBox="0 0 20 20"
                                                >
                                                    <path d="M3 3l7 7 7-7" />
                                                </svg>
                                                <svg
                                                    v-else
                                                    class="self-center flex-shrink-0 h-4 w-4 text-red-500"
                                                    fill="currentColor"
                                                    viewBox="0 0 20 20"
                                                >
                                                    <path
                                                        d="M17 17L10 10 3 17"
                                                    />
                                                </svg>
                                                {{
                                                    Math.abs(
                                                        stats.revenueGrowth
                                                    ).toFixed(1)
                                                }}%
                                            </div>
                                        </dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- إجمالي المصروفات -->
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
                                                d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1 rtl:mr-5 rtl:ml-0">
                                    <dl>
                                        <dt
                                            class="text-sm font-medium text-gray-500 truncate"
                                        >
                                            إجمالي المصروفات
                                        </dt>
                                        <dd
                                            class="text-2xl font-semibold text-gray-900"
                                        >
                                            {{
                                                formatCurrency(
                                                    stats.totalExpenses
                                                )
                                            }}
                                        </dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- صافي الربح -->
                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div
                                        :class="[
                                            'w-8 h-8 rounded-md flex items-center justify-center',
                                            stats.netProfit >= 0
                                                ? 'bg-blue-500'
                                                : 'bg-red-500',
                                        ]"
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
                                                d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1 rtl:mr-5 rtl:ml-0">
                                    <dl>
                                        <dt
                                            class="text-sm font-medium text-gray-500 truncate"
                                        >
                                            صافي الربح
                                        </dt>
                                        <dd
                                            :class="[
                                                'text-2xl font-semibold',
                                                stats.netProfit >= 0
                                                    ? 'text-blue-600'
                                                    : 'text-red-600',
                                            ]"
                                        >
                                            {{
                                                formatCurrency(stats.netProfit)
                                            }}
                                        </dd>
                                        <dd class="text-sm text-gray-500">
                                            هامش الربح:
                                            {{ stats.profitMargin }}%
                                        </dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- العملاء الجدد -->
                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div
                                        class="w-8 h-8 bg-purple-500 rounded-md flex items-center justify-center"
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
                                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1 rtl:mr-5 rtl:ml-0">
                                    <dl>
                                        <dt
                                            class="text-sm font-medium text-gray-500 truncate"
                                        >
                                            العملاء الجدد
                                        </dt>
                                        <dd
                                            class="text-2xl font-semibold text-gray-900"
                                        >
                                            {{
                                                formatNumber(stats.newCustomers)
                                            }}
                                        </dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- إحصائيات الفواتير -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div
                                        class="w-8 h-8 bg-indigo-500 rounded-md flex items-center justify-center"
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
                                            إجمالي الفواتير
                                        </dt>
                                        <dd
                                            class="text-2xl font-semibold text-gray-900"
                                        >
                                            {{
                                                formatNumber(stats.newInvoices)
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
                                            الفواتير المدفوعة
                                        </dt>
                                        <dd
                                            class="text-2xl font-semibold text-green-600"
                                        >
                                            {{
                                                formatNumber(stats.paidInvoices)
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
                                            الفواتير غير المدفوعة
                                        </dt>
                                        <dd
                                            class="text-2xl font-semibold text-red-600"
                                        >
                                            {{
                                                formatNumber(
                                                    stats.unpaidInvoices
                                                )
                                            }}
                                        </dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- الرسوم البيانية -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                    <!-- الرسم البياني الأسبوعي -->
                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-6">
                            <canvas ref="weeklyChartRef"></canvas>
                        </div>
                    </div>

                    <!-- الرسم البياني الشهري -->
                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-6">
                            <canvas ref="monthlyChartRef"></canvas>
                        </div>
                    </div>
                </div>

                <!-- الرسوم البيانية الإضافية -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                    <!-- رسم بياني للربحية -->
                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-6">
                            <canvas ref="profitChartRef"></canvas>
                        </div>
                    </div>

                    <!-- رسم بياني للمنتجات -->
                    <div
                        v-if="lists.topProducts.length > 0"
                        class="bg-white overflow-hidden shadow rounded-lg"
                    >
                        <div class="p-6">
                            <canvas ref="productsChartRef"></canvas>
                        </div>
                    </div>
                </div>

                <!-- القوائم والجداول -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- آخر الفواتير مع الروابط -->
                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="px-4 py-5 sm:p-6">
                            <h3
                                class="text-lg leading-6 font-medium text-gray-900 mb-4"
                            >
                                آخر الفواتير
                            </h3>
                            <div class="flow-root">
                                <ul class="-my-3 divide-y divide-gray-200">
                                    <li
                                        v-for="invoice in lists.recentInvoices"
                                        :key="invoice.id"
                                        class="py-3"
                                    >
                                        <div
                                            class="flex items-center space-x-4 space-x-reverse"
                                        >
                                            <div class="flex-1 min-w-0">
                                                <!-- رقم الفاتورة مع رابط -->
                                                <p
                                                    class="text-sm font-medium text-gray-900 truncate"
                                                >
                                                    <Link
                                                        :href="invoice.show_url"
                                                        class="text-blue-600 hover:text-blue-800 hover:underline"
                                                    >
                                                        {{
                                                            invoice.invoice_number
                                                        }}
                                                    </Link>
                                                </p>
                                                <p
                                                    class="text-sm text-gray-500 truncate"
                                                >
                                                    {{ invoice.customer_name }}
                                                </p>
                                            </div>
                                            <div class="text-right">
                                                <p
                                                    class="text-sm font-medium text-gray-900"
                                                >
                                                    {{
                                                        formatCurrency(
                                                            invoice.total
                                                        )
                                                    }}
                                                </p>
                                                <span
                                                    :class="[
                                                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                                        formatInvoiceStatus(
                                                            invoice.status
                                                        ).class,
                                                    ]"
                                                >
                                                    {{
                                                        formatInvoiceStatus(
                                                            invoice.status
                                                        ).text
                                                    }}
                                                </span>
                                            </div>
                                        </div>
                                    </li>
                                </ul>
                            </div>
                            <div class="mt-6">
                                <Link
                                    :href="route('invoices.index')"
                                    class="w-full flex justify-center items-center px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                                >
                                    عرض جميع الفواتير
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- المنتجات منخفضة المخزون -->
                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="px-4 py-5 sm:p-6">
                            <h3
                                class="text-lg leading-6 font-medium text-gray-900 mb-4"
                            >
                                منتجات منخفضة المخزون
                            </h3>
                            <div class="flow-root">
                                <ul class="-my-3 divide-y divide-gray-200">
                                    <li
                                        v-for="product in lists.lowStockProducts"
                                        :key="product.id"
                                        class="py-3"
                                    >
                                        <div
                                            class="flex items-center justify-between"
                                        >
                                            <div class="flex-1 min-w-0">
                                                <p
                                                    class="text-sm font-medium text-gray-900 truncate"
                                                >
                                                    {{ product.name }}
                                                </p>
                                            </div>
                                            <div class="text-right">
                                                <span
                                                    :class="[
                                                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                                        isLowStock(
                                                            product.quantity
                                                        )
                                                            ? 'bg-red-100 text-red-800'
                                                            : 'bg-yellow-100 text-yellow-800',
                                                    ]"
                                                >
                                                    {{
                                                        formatNumber(
                                                            product.quantity
                                                        )
                                                    }}
                                                    قطعة
                                                </span>
                                            </div>
                                        </div>
                                    </li>
                                    <li
                                        v-if="
                                            lists.lowStockProducts.length === 0
                                        "
                                        class="py-3"
                                    >
                                        <p
                                            class="text-center text-gray-500 text-sm"
                                        >
                                            لا توجد منتجات منخفضة المخزون
                                        </p>
                                    </li>
                                </ul>
                            </div>
                            <div class="mt-6">
                                <Link
                                    :href="route('products.index')"
                                    class="w-full flex justify-center items-center px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                                >
                                    إدارة المخزون
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- أهم العملاء وأفضل المنتجات -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mt-8">
                    <!-- أهم العملاء -->
                    <div
                        v-if="lists.topCustomers.length > 0"
                        class="bg-white overflow-hidden shadow rounded-lg"
                    >
                        <div class="px-4 py-5 sm:p-6">
                            <h3
                                class="text-lg leading-6 font-medium text-gray-900 mb-4"
                            >
                                أهم العملاء
                            </h3>
                            <div class="flow-root">
                                <ul class="-my-3 divide-y divide-gray-200">
                                    <li
                                        v-for="customer in lists.topCustomers"
                                        :key="customer.customer_name"
                                        class="py-3"
                                    >
                                        <div
                                            class="flex items-center justify-between"
                                        >
                                            <div class="flex-1 min-w-0">
                                                <p
                                                    class="text-sm font-medium text-gray-900 truncate"
                                                >
                                                    {{ customer.customer_name }}
                                                </p>
                                            </div>
                                            <div class="text-right">
                                                <p
                                                    class="text-sm font-medium text-gray-900"
                                                >
                                                    {{
                                                        formatCurrency(
                                                            customer.total_spent
                                                        )
                                                    }}
                                                </p>
                                            </div>
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- أفضل المنتجات -->
                    <div
                        v-if="lists.topProducts.length > 0"
                        class="bg-white overflow-hidden shadow rounded-lg"
                    >
                        <div class="px-4 py-5 sm:p-6">
                            <h3
                                class="text-lg leading-6 font-medium text-gray-900 mb-4"
                            >
                                أفضل المنتجات مبيعاً
                            </h3>
                            <div class="flow-root">
                                <ul class="-my-3 divide-y divide-gray-200">
                                    <li
                                        v-for="product in lists.topProducts"
                                        :key="product.name"
                                        class="py-3"
                                    >
                                        <div
                                            class="flex items-center justify-between"
                                        >
                                            <div class="flex-1 min-w-0">
                                                <p
                                                    class="text-sm font-medium text-gray-900 truncate"
                                                >
                                                    {{ product.name }}
                                                </p>
                                            </div>
                                            <div class="text-right">
                                                <p
                                                    class="text-sm font-medium text-gray-900"
                                                >
                                                    {{
                                                        formatNumber(
                                                            product.total_sold
                                                        )
                                                    }}
                                                    قطعة
                                                </p>
                                            </div>
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
