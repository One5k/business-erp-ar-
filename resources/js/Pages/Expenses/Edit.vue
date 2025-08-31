<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import { Head, useForm, Link } from "@inertiajs/vue3";
import { router } from "@inertiajs/vue3";

const props = defineProps({
    expense: Object,
    categories: Array,
});

const form = useForm({
    expense_category_id: props.expense.expense_category_id,
    expense_date: props.expense.expense_date,
    amount: props.expense.amount,
    description: props.expense.description,
    receipt: null, // حقل لرفع صورة جديدة
    _method: "put", // تزييف الطلب
});

// للتعامل مع رفع الملفات في التعديل، نستخدم طلب POST
function submit() {
    router.post(route("expenses.update", props.expense.id), form, {
        forceFormData: true, // مهم جداً لإجبار Inertia على استخدام FormData
    });
}
</script>

<template>
    <Head title="تعديل مصروف" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                تعديل مصروف
            </h2>
        </template>
        <div class="py-12">
            <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 bg-white border-b border-gray-200">
                        <form @submit.prevent="submit" class="space-y-4">
                            <!-- ... نفس حقول نموذج الإنشاء ... -->
                            <div class="mt-4" v-if="expense.receipt_path">
                                <p class="mb-2">الإيصال الحالي:</p>
                                <a
                                    :href="`/storage/${expense.receipt_path}`"
                                    target="_blank"
                                >
                                    <img
                                        :src="`/storage/${expense.receipt_path}`"
                                        alt="Receipt"
                                        class="w-32 h-32 object-cover rounded-md border"
                                    />
                                </a>
                            </div>
                            <div>
                                <InputLabel
                                    for="receipt"
                                    value="رفع إيصال جديد (سيقوم باستبدال القديم)"
                                />
                                <input
                                    id="receipt"
                                    type="file"
                                    @input="
                                        form.receipt = $event.target.files[0]
                                    "
                                    class="mt-1 block w-full text-sm ..."
                                />
                                <progress
                                    v-if="form.progress"
                                    :value="form.progress.percentage"
                                    max="100"
                                    class="w-full mt-2"
                                >
                                    {{ form.progress.percentage }}%
                                </progress>
                                <InputError
                                    class="mt-2"
                                    :message="form.errors.receipt"
                                />
                            </div>
                            <div class="flex items-center justify-end mt-4">
                                <Link
                                    :href="route('expenses.index')"
                                    class="text-sm text-gray-600 hover:text-gray-900 ml-4"
                                    >إلغاء</Link
                                >
                                <PrimaryButton :disabled="form.processing"
                                    >حفظ التعديلات</PrimaryButton
                                >
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
