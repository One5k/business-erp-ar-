<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";

const props = defineProps({
    categories: Object, // <-- 'categories' هو كائن ترقيم الصفحات
});

const form = useForm({});

function destroy(id) {
    if (confirm("هل أنت متأكد من حذف هذا التصنيف؟")) {
        form.delete(route("expense-categories.destroy", id), {
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <Head title="تصنيفات المصروفات" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                إدارة تصنيفات المصروفات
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
                        :href="route('expense-categories.create')"
                        class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700"
                    >
                        إضافة تصنيف جديد
                    </Link>
                </div>
                <!-- ========================================================== -->
                <!-- /// بداية الجزء المعدل (تصميم الجدول) /// -->
                <!-- ========================================================== -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead class="bg-gray-50 border-b">
                                <tr>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        الاسم
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        الوصف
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
                                    v-for="category in categories.data"
                                    :key="category.id"
                                    class="hover:bg-gray-50"
                                >
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium text-gray-900"
                                    >
                                        {{ category.name }}
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-500"
                                    >
                                        {{ category.description || "-" }}
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium"
                                    >
                                        <div
                                            class="flex items-center justify-center space-x-4 space-x-reverse"
                                        >
                                            <Link
                                                :href="
                                                    route(
                                                        'expense-categories.edit',
                                                        category.id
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
                                                @click="destroy(category.id)"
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
                                <tr v-if="categories.data.length === 0">
                                    <td
                                        colspan="3"
                                        class="px-6 py-4 whitespace-nowrap text-center text-gray-500"
                                    >
                                        لا توجد تصنيفات لعرضها.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <!-- Pagination -->
                    <div
                        v-if="categories.links.length > 3"
                        class="px-6 py-3 bg-gray-50 border-t flex items-center justify-between"
                    >
                        <p class="text-sm text-gray-700">
                            عرض
                            <span class="font-medium">{{
                                categories.from
                            }}</span>
                            إلى
                            <span class="font-medium">{{ categories.to }}</span>
                            من
                            <span class="font-medium">{{
                                categories.total
                            }}</span>
                            نتائج
                        </p>
                        <div class="flex flex-wrap -mb-1">
                            <template
                                v-for="(link, key) in categories.links"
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
                <!-- ========================================================== -->
                <!-- /// نهاية الجزء المعدل /// -->
                <!-- ========================================================== -->
            </div>
        </div>
    </AuthenticatedLayout>
</template>
