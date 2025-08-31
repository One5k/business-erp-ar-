<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link } from "@inertiajs/vue3";
import moment from "moment";
import "moment/dist/locale/ar";

moment.locale("ar");

const props = defineProps({
    activities: Object,
});

const formatDate = (date) => {
    return moment(date).fromNow();
};

const getEventIcon = (eventName) => {
    const icons = {
        created: `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-green-500" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v2H7a1 1 0 100 2h2v2a1 1 0 102 0v-2h2a1 1 0 100-2h-2V7z" clip-rule="evenodd" /></svg>`,
        updated: `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-500" viewBox="0 0 20 20" fill="currentColor"><path d="M17.414 2.586a2 2 0 00-2.828 0L7 10.172V13h2.828l7.586-7.586a2 2 0 000-2.828z" /><path fill-rule="evenodd" d="M2 6a2 2 0 012-2h4a1 1 0 010 2H4v10h10v-4a1 1 0 112 0v4a2 2 0 01-2 2H4a2 2 0 01-2-2V6z" clip-rule="evenodd" /></svg>`,
        deleted: `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-red-500" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" /></svg>`,
    };
    return (
        icons[eventName] ||
        `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-500" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>`
    );
};

const getLogDescription = (activity) => {
    const eventNameAr =
        {
            created: "أنشأ",
            updated: "حدّث",
            deleted: "حذف",
        }[activity.event] || activity.event;

    const modelNameAr =
        {
            Customer: "العميل",
            Product: "المنتج/الخدمة",
            Invoice: "الفاتورة",
            Purchase: "فاتورة الشراء",
            Expense: "المصروف",
            User: "المستخدم",
            Supplier: "المورد",
        }[activity.subject_type.split("\\").pop()] ||
        activity.subject_type.split("\\").pop();

    const attributes =
        activity.properties.attributes || activity.properties.old || {};
    const itemName =
        attributes.name ||
        attributes.description ||
        attributes.invoice_number ||
        attributes.purchase_number ||
        "";

    return `${eventNameAr} ${modelNameAr} ${itemName ? `: '${itemName}'` : ""}`;
};

const getChanges = (properties) => {
    if (!properties.attributes || !properties.old) {
        return null;
    }
    const changes = [];
    for (const key in properties.attributes) {
        if (properties.attributes[key] !== properties.old[key]) {
            changes.push({
                field: key,
                old: properties.old[key],
                new: properties.attributes[key],
            });
        }
    }
    return changes.length > 0 ? changes : null;
};
</script>

<template>
    <Head title="سجل الأنشطة" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                سجل تدقيق الأنشطة
            </h2>
        </template>
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead class="bg-gray-50 border-b">
                                <tr>
                                    <th
                                        scope="col"
                                        class="w-16 px-6 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    ></th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        النشاط والتفاصيل
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        المنفذ
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        الوقت
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr
                                    v-for="activity in activities.data"
                                    :key="activity.id"
                                    class="hover:bg-gray-50"
                                >
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-center"
                                    >
                                        <div
                                            class="flex items-center justify-center"
                                            v-html="
                                                getEventIcon(activity.event)
                                            "
                                        ></div>
                                    </td>
                                    <td
                                        class="px-6 py-4 text-right text-sm align-top"
                                    >
                                        <p class="font-medium text-gray-900">
                                            {{ getLogDescription(activity) }}
                                        </p>

                                        <div
                                            v-if="
                                                getChanges(activity.properties)
                                            "
                                            class="mt-2 text-xs text-gray-600 space-y-1 rtl:pr-4"
                                        >
                                            <div
                                                v-for="change in getChanges(
                                                    activity.properties
                                                )"
                                                :key="change.field"
                                            >
                                                <span class="font-semibold"
                                                    >{{ change.field }}:</span
                                                >
                                                <span
                                                    class="text-red-600 line-through mx-1"
                                                    >{{ change.old }}</span
                                                >
                                                <span>→</span>
                                                <span
                                                    class="text-green-600 mx-1"
                                                    >{{ change.new }}</span
                                                >
                                            </div>
                                        </div>
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-500 align-top"
                                    >
                                        {{
                                            activity.causer
                                                ? activity.causer.name
                                                : "النظام"
                                        }}
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-500 align-top"
                                    >
                                        {{ formatDate(activity.created_at) }}
                                    </td>
                                </tr>
                                <tr v-if="activities.data.length === 0">
                                    <td
                                        colspan="4"
                                        class="px-6 py-4 whitespace-nowrap text-center text-gray-500"
                                    >
                                        لا توجد أنشطة مسجلة.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <!-- Pagination -->
                    <div
                        v-if="activities.links.length > 3"
                        class="px-6 py-3 bg-gray-50 border-t flex items-center justify-between"
                    >
                        <p class="text-sm text-gray-700">
                            عرض
                            <span class="font-medium">{{
                                activities.from
                            }}</span>
                            إلى
                            <span class="font-medium">{{ activities.to }}</span>
                            من
                            <span class="font-medium">{{
                                activities.total
                            }}</span>
                            نتائج
                        </p>
                        <div class="flex flex-wrap -mb-1">
                            <template
                                v-for="(link, key) in activities.links"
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
    </AuthenticatedLayout>
</template>
