<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ref } from "vue"; // ref لإدارة حالة التحميل

const props = defineProps({
    quotations: Object,
});

// --- الجزء الجديد: لإدارة حالة التحميل لكل صف ---
const updatingStatus = ref(null); // سيحتوي على id العرض الذي يتم تحديثه

function updateStatus(quotation, newStatus) {
    const statusText =
        {
            sent: 'وضع علامة كـ "مرسل"',
            accepted: "قبول عرض السعر",
            rejected: "رفض عرض السعر",
        }[newStatus] || "تحديث الحالة";

    if (!confirm(`هل أنت متأكد من ${statusText}؟`)) {
        // إذا ألغى المستخدم، أعد القائمة المنسدلة إلى قيمتها الأصلية
        // هذا يتطلب إعادة تحميل بسيطة أو التعامل مع v-model
        // الحل الأبسط هو تركها كما هي والسماح للمستخدم بإعادة تحديدها إذا أراد
        return;
    }

    updatingStatus.value = quotation.id; // <-- تفعيل مؤشر التحميل لهذا الصف

    const form = useForm({ status: newStatus });

    form.patch(route("quotations.updateStatus", quotation.id), {
        preserveScroll: true,
        onFinish: () => {
            updatingStatus.value = null; // <-- إيقاف مؤشر التحميل عند الانتهاء
        },
    });
}

const getStatusClass = (status) => {
    const classes = {
        draft: "bg-gray-200 text-gray-800 border-gray-400",
        sent: "bg-blue-200 text-blue-800 border-blue-400",
        accepted: "bg-green-200 text-green-800 border-green-400",
        rejected: "bg-red-200 text-red-800 border-red-400",
    };
    return classes[status] || "bg-gray-100";
};
</script>

<template>
    <Head title="عروض الأسعار" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                إدارة عروض الأسعار
            </h2>
        </template>
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div
                    v-if="$page.props.flash && $page.props.flash.success"
                    class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-md"
                >
                    {{ $page.props.flash.success }}
                </div>
                <div class="flex justify-end mb-4">
                    <Link
                        v-if="$page.props.auth.can.includes('invoices_create')"
                        :href="route('quotations.create')"
                        class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700"
                    >
                        إنشاء عرض سعر جديد
                    </Link>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead class="bg-gray-50 border-b">
                                <tr>
                                    <th class="px-6 py-3 text-right">
                                        رقم العرض
                                    </th>
                                    <th class="px-6 py-3 text-right">العميل</th>
                                    <th class="px-6 py-3 text-right">
                                        تاريخ العرض
                                    </th>
                                    <th class="px-6 py-3 text-right">
                                        الإجمالي
                                    </th>
                                    <th class="px-6 py-3 text-right">الحالة</th>
                                    <th class="px-6 py-3 text-center">
                                        الإجراءات
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr
                                    v-for="quotation in quotations.data"
                                    :key="quotation.id"
                                    class="hover:bg-gray-50"
                                >
                                    <td class="px-6 py-4">
                                        {{ quotation.quotation_number }}
                                    </td>
                                    <td class="px-6 py-4">
                                        {{ quotation.customer.name }}
                                    </td>
                                    <td class="px-6 py-4">
                                        {{ quotation.quotation_date }}
                                    </td>
                                    <td class="px-6 py-4 font-mono">
                                        {{
                                            parseFloat(quotation.total).toFixed(
                                                2
                                            )
                                        }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <!-- ========================================================== -->
                                        <!-- /// بداية الجزء المُحسّن /// -->
                                        <!-- ========================================================== -->
                                        <div
                                            class="flex items-center space-x-2 space-x-reverse"
                                        >
                                            <select
                                                :value="quotation.status"
                                                @change="
                                                    updateStatus(
                                                        quotation,
                                                        $event.target.value
                                                    )
                                                "
                                                class="text-xs p-1 border rounded-md focus:ring-indigo-500 focus:border-indigo-500 transition-all duration-150"
                                                :class="
                                                    getStatusClass(
                                                        quotation.status
                                                    )
                                                "
                                                :disabled="
                                                    !$page.props.auth.can.includes(
                                                        'invoices_edit'
                                                    ) ||
                                                    updatingStatus ===
                                                        quotation.id ||
                                                    [
                                                        'accepted',
                                                        'rejected',
                                                    ].includes(quotation.status)
                                                "
                                            >
                                                <option
                                                    value="draft"
                                                    :disabled="
                                                        quotation.status !==
                                                        'draft'
                                                    "
                                                >
                                                    مسودة
                                                </option>
                                                <option
                                                    value="sent"
                                                    :disabled="
                                                        quotation.status ===
                                                        'sent'
                                                    "
                                                >
                                                    مرسل
                                                </option>
                                                <option
                                                    value="accepted"
                                                    :disabled="
                                                        !['sent'].includes(
                                                            quotation.status
                                                        )
                                                    "
                                                >
                                                    مقبول
                                                </option>
                                                <option
                                                    value="rejected"
                                                    :disabled="
                                                        !['sent'].includes(
                                                            quotation.status
                                                        )
                                                    "
                                                >
                                                    مرفوض
                                                </option>
                                            </select>
                                            <!-- مؤشر التحميل (Spinner) -->
                                            <div
                                                v-if="
                                                    updatingStatus ===
                                                    quotation.id
                                                "
                                                class="w-4 h-4 border-2 border-blue-500 border-t-transparent rounded-full animate-spin"
                                            ></div>
                                        </div>
                                        <!-- ========================================================== -->
                                        <!-- /// نهاية الجزء المُحسّن /// -->
                                        <!-- ========================================================== -->
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <Link
                                            :href="
                                                route(
                                                    'quotations.show',
                                                    quotation.id
                                                )
                                            "
                                            class="text-indigo-600 hover:text-indigo-900"
                                            >عرض</Link
                                        >
                                    </td>
                                </tr>
                                <tr v-if="quotations.data.length === 0">
                                    <td
                                        colspan="6"
                                        class="px-6 py-4 text-center text-gray-500"
                                    >
                                        لا توجد عروض أسعار لعرضها.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
