<!-- المسار: resources/js/Pages/Products/Edit.vue -->
<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import { Head, useForm } from "@inertiajs/vue3";
import { ref } from "vue";

const props = defineProps({
    product: Object,
});

const form = useForm({
    name: props.product.name,
    description: props.product.description,
    type: props.product.type,
    purchase_price: props.product.purchase_price,
    sale_price: props.product.sale_price,
    quantity: props.product.quantity,
});

const isProduct = ref(form.type === "product");

const submit = () => {
    form.put(route("products.update", props.product.id));
};
</script>

<template>
    <Head title="تعديل منتج/خدمة" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                تعديل: {{ product.name }}
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <form @submit.prevent="submit" class="space-y-6">
                            <!-- Type Selection -->
                            <div>
                                <InputLabel value="النوع" />
                                <div class="mt-2 flex items-center space-x-4">
                                    <label class="flex items-center">
                                        <input
                                            type="radio"
                                            v-model="form.type"
                                            value="product"
                                            @change="isProduct = true"
                                            class="text-indigo-600 focus:ring-indigo-500"
                                        />
                                        <span class="ml-2">منتج</span>
                                    </label>
                                    <label class="flex items-center">
                                        <input
                                            type="radio"
                                            v-model="form.type"
                                            value="service"
                                            @change="isProduct = false"
                                            class="text-indigo-600 focus:ring-indigo-500"
                                        />
                                        <span class="ml-2">خدمة</span>
                                    </label>
                                </div>
                                <InputError
                                    class="mt-2"
                                    :message="form.errors.type"
                                />
                            </div>

                            <!-- Name -->
                            <div>
                                <InputLabel for="name" value="الاسم" />
                                <TextInput
                                    id="name"
                                    type="text"
                                    class="mt-1 block w-full"
                                    v-model="form.name"
                                    required
                                />
                                <InputError
                                    class="mt-2"
                                    :message="form.errors.name"
                                />
                            </div>

                            <!-- Description -->
                            <div>
                                <InputLabel for="description" value="الوصف" />
                                <textarea
                                    id="description"
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                    v-model="form.description"
                                    rows="3"
                                ></textarea>
                                <InputError
                                    class="mt-2"
                                    :message="form.errors.description"
                                />
                            </div>

                            <!-- Prices -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <InputLabel
                                        for="purchase_price"
                                        value="سعر الشراء"
                                    />
                                    <TextInput
                                        id="purchase_price"
                                        type="number"
                                        step="0.01"
                                        class="mt-1 block w-full"
                                        v-model="form.purchase_price"
                                        required
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.purchase_price"
                                    />
                                </div>
                                <div>
                                    <InputLabel
                                        for="sale_price"
                                        value="سعر البيع"
                                    />
                                    <TextInput
                                        id="sale_price"
                                        type="number"
                                        step="0.01"
                                        class="mt-1 block w-full"
                                        v-model="form.sale_price"
                                        required
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="form.errors.sale_price"
                                    />
                                </div>
                            </div>

                            <!-- Quantity (conditional) -->
                            <div v-if="isProduct">
                                <InputLabel
                                    for="quantity"
                                    value="الكمية في المخزون"
                                />
                                <TextInput
                                    id="quantity"
                                    type="number"
                                    class="mt-1 block w-full"
                                    v-model="form.quantity"
                                    required
                                />
                                <InputError
                                    class="mt-2"
                                    :message="form.errors.quantity"
                                />
                            </div>

                            <!-- Submit Button -->
                            <div class="flex items-center gap-4">
                                <PrimaryButton :disabled="form.processing"
                                    >حفظ التعديلات</PrimaryButton
                                >
                                <Transition
                                    enter-from-class="opacity-0"
                                    leave-to-class="opacity-0"
                                    class="transition ease-in-out"
                                >
                                    <p
                                        v-if="form.recentlySuccessful"
                                        class="text-sm text-gray-600"
                                    >
                                        تم الحفظ.
                                    </p>
                                </Transition>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
