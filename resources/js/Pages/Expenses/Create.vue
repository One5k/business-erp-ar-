<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import { Head, useForm, Link } from "@inertiajs/vue3";

defineProps({
    categories: Array,
});

const form = useForm({
    expense_category_id: null,
    expense_date: new Date().toISOString().slice(0, 10),
    amount: "",
    description: "",
    receipt: null,
});

// Inertia لا يدعم رفع الملفات مع طلبات PUT/PATCH/DELETE بشكل مباشر
// لذا نستخدم طلب POST ونقوم بتزييفه (spoofing) كطلب POST.
const submit = () => {
    form.post(route("expenses.store"), {
        forceFormData: true,
    });
};
</script>

<template>
    <Head title="تسجيل مصروف جديد" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                تسجيل مصروف جديد
            </h2>
        </template>
        <div class="py-12">
            <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 bg-white border-b border-gray-200">
                        <form @submit.prevent="submit" class="space-y-4">
                            <div>
                                <InputLabel
                                    for="category"
                                    value="تصنيف المصروف"
                                />
                                <select
                                    id="category"
                                    v-model="form.expense_category_id"
                                    class="mt-1 block w-full border-gray-300 rounded-md"
                                    required
                                >
                                    <option :value="null" disabled>
                                        اختر تصنيف
                                    </option>
                                    <option
                                        v-for="category in categories"
                                        :key="category.id"
                                        :value="category.id"
                                    >
                                        {{ category.name }}
                                    </option>
                                </select>
                                <InputError
                                    class="mt-2"
                                    :message="form.errors.expense_category_id"
                                />
                            </div>
                            <div>
                                <InputLabel for="description" value="الوصف" />
                                <TextInput
                                    id="description"
                                    type="text"
                                    class="mt-1 block w-full"
                                    v-model="form.description"
                                    required
                                />
                                <InputError
                                    class="mt-2"
                                    :message="form.errors.description"
                                />
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <InputLabel for="amount" value="المبلغ" />
                                    <TextInput
                                        id="amount"
                                        type="number"
                                        step="0.01"
                                        class="mt-1 block w-full"
                                        v-model="form.amount"
                                        required
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.amount"
                                    />
                                </div>
                                <div>
                                    <InputLabel
                                        for="expense_date"
                                        value="تاريخ المصروف"
                                    />
                                    <TextInput
                                        id="expense_date"
                                        type="date"
                                        class="mt-1 block w-full"
                                        v-model="form.expense_date"
                                        required
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.expense_date"
                                    />
                                </div>
                            </div>
                            <div>
                                <InputLabel
                                    for="receipt"
                                    value="إيصال (اختياري)"
                                />
                                <input
                                    id="receipt"
                                    type="file"
                                    @input="
                                        form.receipt = $event.target.files[0]
                                    "
                                    class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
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
                                    >حفظ</PrimaryButton
                                >
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
