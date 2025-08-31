<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import { Head, useForm } from "@inertiajs/vue3";

// 1. تعريف النموذج باستخدام useForm
// سيحتوي هذا الكائن على بيانات النموذج وسيتتبع الأخطاء وحالة الإرسال
const form = useForm({
    name: "",
    email: "",
    phone: "",
    address: "",
});

// 2. تعريف دالة الإرسال
// عندما يتم الضغط على زر الحفظ، ستقوم هذه الدالة بإرسال بيانات النموذج
// إلى المسار 'customers.store' كطلب POST
const submit = () => {
    form.post(route("customers.store"), {
        // يمكننا إضافة خيارات هنا، على سبيل المثال، عند النجاح
        onFinish: () => form.reset("name", "email", "phone", "address"), // تفريغ الحقول بعد الإرسال
    });
};
</script>

<template>
    <Head title="إضافة عميل جديد" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                إضافة عميل جديد
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <!-- 3. بناء النموذج وربطه بالدالة submit -->
                        <form @submit.prevent="submit" class="space-y-6">
                            <!-- حقل الاسم -->
                            <div>
                                <InputLabel for="name" value="اسم العميل" />
                                <TextInput
                                    id="name"
                                    type="text"
                                    class="mt-1 block w-full"
                                    v-model="form.name"
                                    required
                                    autofocus
                                    autocomplete="name"
                                />
                                <InputError
                                    class="mt-2"
                                    :message="form.errors.name"
                                />
                            </div>

                            <!-- حقل البريد الإلكتروني -->
                            <div>
                                <InputLabel
                                    for="email"
                                    value="البريد الإلكتروني"
                                />
                                <TextInput
                                    id="email"
                                    type="email"
                                    class="mt-1 block w-full"
                                    v-model="form.email"
                                    autocomplete="email"
                                />
                                <InputError
                                    class="mt-2"
                                    :message="form.errors.email"
                                />
                            </div>

                            <!-- حقل الهاتف -->
                            <div>
                                <InputLabel for="phone" value="الهاتف" />
                                <TextInput
                                    id="phone"
                                    type="text"
                                    class="mt-1 block w-full"
                                    v-model="form.phone"
                                    autocomplete="tel"
                                />
                                <InputError
                                    class="mt-2"
                                    :message="form.errors.phone"
                                />
                            </div>

                            <!-- حقل العنوان -->
                            <div>
                                <InputLabel for="address" value="العنوان" />
                                <textarea
                                    id="address"
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                    v-model="form.address"
                                    rows="3"
                                ></textarea>
                                <InputError
                                    class="mt-2"
                                    :message="form.errors.address"
                                />
                            </div>

                            <!-- زر الحفظ -->
                            <div class="flex items-center gap-4">
                                <PrimaryButton :disabled="form.processing"
                                    >حفظ</PrimaryButton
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
