<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ref } from "vue";
import ConfirmDeleteModal from "@/Components/ConfirmDeleteModal.vue";

const props = defineProps({
    expenses: Object,
});

const form = useForm({});
const confirmingDeletion = ref(false);
const itemToDelete = ref(null);

const openConfirmModal = (expense) => {
    itemToDelete.value = expense;
    confirmingDeletion.value = true;
};

const closeModal = () => {
    confirmingDeletion.value = false;
    itemToDelete.value = null;
};

const destroy = () => {
    form.delete(route("expenses.destroy", itemToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
    });
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat("ar-SA", {
        style: "currency",
        currency: "SAR",
    }).format(value);
};
</script>

<template>
    <Head title="المصروفات" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                إدارة المصروفات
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
                        v-if="$page.props.auth.can.includes('expenses_create')"
                        :href="route('expenses.create')"
                        class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700"
                    >
                        تسجيل مصروف جديد
                    </Link>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead class="bg-gray-50 border-b">
                                <tr>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        التاريخ
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        الوصف
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        التصنيف
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        المبلغ
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider"
                                    >
                                        الإيصال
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
                                    v-for="expense in expenses.data"
                                    :key="expense.id"
                                    class="hover:bg-gray-50"
                                >
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-500"
                                    >
                                        {{ expense.expense_date }}
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium text-gray-900"
                                    >
                                        {{ expense.description }}
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-500"
                                    >
                                        {{ expense.category.name }}
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-500 font-mono"
                                    >
                                        {{ formatCurrency(expense.amount) }}
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-center"
                                    >
                                        <a
                                            v-if="expense.receipt_path"
                                            :href="`/storage/${expense.receipt_path}`"
                                            target="_blank"
                                            class="text-blue-600 hover:underline"
                                            >عرض</a
                                        >
                                        <span v-else>-</span>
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
                                                        'expenses_edit'
                                                    )
                                                "
                                                :href="
                                                    route(
                                                        'expenses.edit',
                                                        expense.id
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
                                                        'expenses_delete'
                                                    )
                                                "
                                                @click="
                                                    openConfirmModal(expense)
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
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <ConfirmDeleteModal
            :show="confirmingDeletion"
            :title="'حذف المصروف'"
            :message="`هل أنت متأكد من حذف المصروف '${
                itemToDelete ? itemToDelete.description : ''
            }'؟`"
            @close="closeModal"
            @confirm="destroy"
        />
    </AuthenticatedLayout>
</template>
