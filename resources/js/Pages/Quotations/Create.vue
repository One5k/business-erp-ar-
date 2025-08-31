<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import { Head, useForm, usePage } from "@inertiajs/vue3"; // <-- تم التأكد من وجود usePage
import vSelect from "vue-select";
import "vue-select/dist/vue-select.css";
import { ref, computed, watch } from "vue";
import { router } from "@inertiajs/vue3";
import debounce from "lodash/debounce";

const props = defineProps({
    customers: Array,
    products: Array,
});

const settings = usePage().props.settings; // <-- الوصول للإعدادات

const form = useForm({
    customer_id: null,
    quotation_date: new Date().toISOString().slice(0, 10),
    expiry_date: new Date(new Date().setDate(new Date().getDate() + 14))
        .toISOString()
        .slice(0, 10),
    notes: "",
    items: [],
    discount_type: "percentage",
    discount_value: 0,
    tax_percentage: settings.default_tax_rate, // <-- تم التعديل
});

const selectedProduct = ref(null);

const search = debounce((term, type) => {
    router.get(
        route("quotations.create"),
        { [type]: term },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
}, 300);

function addItem() {
    if (!selectedProduct.value) return;

    const productToAdd = selectedProduct.value;
    const existingItem = form.items.find(
        (item) => item.product_id === productToAdd.id
    );

    if (existingItem) {
        // لا نتحقق من المخزون في عرض السعر، فقط في الفاتورة
        existingItem.quantity++;
    } else {
        form.items.push({
            product_id: productToAdd.id,
            name: productToAdd.name,
            quantity: 1,
            unit_price: productToAdd.sale_price,
            type: productToAdd.type,
        });
    }
    selectedProduct.value = null; // تفريغ حقل البحث
}

function removeItem(index) {
    form.items.splice(index, 1);
}

const subtotal = computed(() =>
    form.items.reduce((acc, item) => acc + item.quantity * item.unit_price, 0)
);
const discountAmount = computed(() =>
    form.discount_type === "percentage"
        ? (subtotal.value * form.discount_value) / 100
        : parseFloat(form.discount_value) || 0
);
const subtotalAfterDiscount = computed(
    () => subtotal.value - discountAmount.value
);
const taxAmount = computed(
    () => (subtotalAfterDiscount.value * form.tax_percentage) / 100
);
const total = computed(() => {
    const finalTotal = subtotalAfterDiscount.value + taxAmount.value;
    return finalTotal < 0 ? 0 : finalTotal;
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        customer_id:
            typeof data.customer_id === "object" && data.customer_id !== null
                ? data.customer_id.id
                : data.customer_id,
        subtotal: subtotal.value,
        total: total.value,
        tax_value: taxAmount.value,
        discount_value: discountAmount.value, // هذه هي قيمة الخصم الفعلية
    })).post(route("quotations.store"));
};
</script>

<template>
    <Head title="إنشاء عرض سعر جديد" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                إنشاء عرض سعر جديد
            </h2>
        </template>
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <form
                    @submit.prevent="submit"
                    class="bg-white p-8 rounded-lg shadow-sm"
                >
                    <!-- رأس عرض السعر -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                        <div>
                            <InputLabel for="customer" value="العميل" />
                            <v-select
                                :options="customers"
                                label="name"
                                v-model="form.customer_id"
                                placeholder="ابحث عن عميل..."
                                :filterable="false"
                                @search="
                                    (query) => search(query, 'search_customer')
                                "
                                dir="rtl"
                                class="mt-1"
                                required
                            >
                                <template #no-options
                                    >اكتب للبحث عن عميل...</template
                                >
                            </v-select>
                            <InputError
                                class="mt-2"
                                :message="form.errors.customer_id"
                            />
                        </div>
                        <div>
                            <InputLabel
                                for="quotation_date"
                                value="تاريخ عرض السعر"
                            />
                            <TextInput
                                id="quotation_date"
                                type="date"
                                class="mt-1 block w-full"
                                v-model="form.quotation_date"
                                required
                            />
                            <InputError
                                class="mt-2"
                                :message="form.errors.quotation_date"
                            />
                        </div>
                        <div>
                            <InputLabel
                                for="expiry_date"
                                value="تاريخ انتهاء الصلاحية"
                            />
                            <TextInput
                                id="expiry_date"
                                type="date"
                                class="mt-1 block w-full"
                                v-model="form.expiry_date"
                                required
                            />
                            <InputError
                                class="mt-2"
                                :message="form.errors.expiry_date"
                            />
                        </div>
                    </div>

                    <!-- بنود عرض السعر (نفس تصميم جدول الفواتير) -->
                    <div class="border-t border-b py-6">
                        <h3 class="text-lg font-medium mb-4">بنود عرض السعر</h3>
                        <div class="w-full">
                            <div
                                class="grid grid-cols-12 gap-4 font-bold text-sm text-gray-600 border-b pb-2"
                            >
                                <div class="col-span-5">المنتج/الخدمة</div>
                                <div class="col-span-2 text-center">الكمية</div>
                                <div class="col-span-2 text-right">
                                    سعر الوحدة
                                </div>
                                <div class="col-span-2 text-right">
                                    الإجمالي
                                </div>
                                <div class="col-span-1"></div>
                            </div>
                            <div
                                v-for="(item, index) in form.items"
                                :key="index"
                                class="grid grid-cols-12 gap-4 items-center border-b py-2"
                            >
                                <div class="col-span-5">{{ item.name }}</div>
                                <div class="col-span-2">
                                    <TextInput
                                        type="number"
                                        v-model="item.quantity"
                                        min="1"
                                        class="w-full text-center p-1"
                                    />
                                </div>
                                <div class="col-span-2 text-right">
                                    {{ parseFloat(item.unit_price).toFixed(2) }}
                                </div>
                                <div
                                    class="col-span-2 text-right font-semibold"
                                >
                                    {{
                                        (
                                            item.quantity * item.unit_price
                                        ).toFixed(2)
                                    }}
                                </div>
                                <div class="col-span-1 text-center">
                                    <button
                                        @click.prevent="removeItem(index)"
                                        class="text-red-500 hover:text-red-700 font-bold text-lg"
                                    >
                                        ×
                                    </button>
                                </div>
                            </div>
                            <div
                                v-if="form.items.length === 0"
                                class="text-center py-4 text-gray-500"
                            >
                                لم يتم إضافة أي بنود بعد.
                            </div>
                            <div
                                class="grid grid-cols-12 gap-4 items-start pt-4"
                            >
                                <div class="col-span-10">
                                    <v-select
                                        :options="products"
                                        label="name"
                                        v-model="selectedProduct"
                                        placeholder="ابحث وأضف منتج أو خدمة..."
                                        :filterable="false"
                                        @search="
                                            (query) =>
                                                search(query, 'search_product')
                                        "
                                        dir="rtl"
                                    >
                                        <template #option="product">
                                            <div
                                                class="flex justify-between w-full"
                                            >
                                                <div class="font-semibold">
                                                    {{ product.name }}
                                                </div>
                                                <div
                                                    class="text-sm text-gray-500"
                                                >
                                                    السعر:
                                                    {{ product.sale_price }}
                                                </div>
                                            </div>
                                        </template>
                                        <template #no-options
                                            >اكتب للبحث عن منتج...</template
                                        >
                                    </v-select>
                                </div>
                                <div class="col-span-2">
                                    <button
                                        @click.prevent="addItem"
                                        class="w-full px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:bg-blue-300"
                                        :disabled="!selectedProduct"
                                    >
                                        + إضافة
                                    </button>
                                </div>
                            </div>
                            <InputError
                                class="mt-2"
                                :message="form.errors.items"
                            />
                        </div>
                    </div>

                    <!-- إجماليات عرض السعر -->
                    <div class="grid grid-cols-1 md:grid-cols-2 mt-6 gap-6">
                        <div>
                            <InputLabel for="notes" value="ملاحظات" />
                            <textarea
                                v-model="form.notes"
                                id="notes"
                                rows="6"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"
                            ></textarea>
                        </div>
                        <div class="space-y-2">
                            <div class="flex justify-between items-center p-2">
                                <span class="text-md font-medium text-gray-600"
                                    >المجموع الفرعي:</span
                                >
                                <span class="text-md font-semibold">{{
                                    subtotal.toFixed(2)
                                }}</span>
                            </div>
                            <div
                                class="flex justify-between items-center p-2 border-t"
                            >
                                <div class="flex items-center">
                                    <span
                                        class="text-md font-medium text-gray-600"
                                        >الخصم:</span
                                    >
                                    <select
                                        v-model="form.discount_type"
                                        class="mx-2 text-sm border-gray-300 rounded-md p-1"
                                    >
                                        <option value="percentage">%</option>
                                        <option value="fixed">مبلغ ثابت</option>
                                    </select>
                                    <TextInput
                                        type="number"
                                        v-model="form.discount_value"
                                        min="0"
                                        class="w-24 text-center p-1"
                                    />
                                </div>
                                <span class="text-md font-semibold text-red-600"
                                    >-{{ discountAmount.toFixed(2) }}</span
                                >
                            </div>
                            <InputError
                                class="mt-1"
                                :message="form.errors.discount_value"
                            />
                            <div
                                class="flex justify-between items-center p-2 border-t"
                            >
                                <div class="flex items-center">
                                    <span
                                        class="text-md font-medium text-gray-600"
                                        >الضريبة (%):</span
                                    >
                                    <TextInput
                                        type="number"
                                        v-model="form.tax_percentage"
                                        min="0"
                                        class="w-24 text-center p-1 mx-2"
                                    />
                                </div>
                                <span
                                    class="text-md font-semibold text-green-600"
                                    >+{{ taxAmount.toFixed(2) }}</span
                                >
                            </div>
                            <InputError
                                class="mt-1"
                                :message="form.errors.tax_percentage"
                            />
                            <div
                                class="flex justify-between items-center p-4 bg-gray-100 rounded-lg border-t-2 border-gray-300"
                            >
                                <span class="text-xl font-bold"
                                    >الإجمالي النهائي:</span
                                >
                                <span class="text-xl font-bold">{{
                                    total.toFixed(2)
                                }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end mt-8">
                        <PrimaryButton
                            :disabled="
                                form.processing || form.items.length === 0
                            "
                            >حفظ عرض السعر</PrimaryButton
                        >
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
