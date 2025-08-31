<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import Checkbox from "@/Components/Checkbox.vue";
import { Head, useForm } from "@inertiajs/vue3";
import vSelect from "vue-select";
import "vue-select/dist/vue-select.css";
import { ref, computed } from "vue";
import { router } from "@inertiajs/vue3";
import debounce from "lodash/debounce";

const props = defineProps({
    suppliers: Array,
    products: Array,
});

const form = useForm({
    supplier_id: null,
    purchase_date: new Date().toISOString().slice(0, 10),
    notes: "",
    items: [],
    update_purchase_price: true,
});

const selectedProduct = ref(null);

const search = debounce((term, type) => {
    router.get(
        route("purchases.create"),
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
        existingItem.quantity++;
    } else {
        form.items.push({
            product_id: productToAdd.id,
            name: productToAdd.name,
            quantity: 1,
            unit_price: productToAdd.purchase_price,
        });
    }
    selectedProduct.value = null;
}

function removeItem(index) {
    form.items.splice(index, 1);
}

const total = computed(() => {
    return form.items.reduce(
        (acc, item) => acc + item.quantity * item.unit_price,
        0
    );
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        supplier_id:
            typeof data.supplier_id === "object" && data.supplier_id !== null
                ? data.supplier_id.id
                : data.supplier_id,
        total: total.value,
    })).post(route("purchases.store"));
};
</script>

<template>
    <Head title="إضافة فاتورة شراء" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                إضافة فاتورة شراء جديدة
            </h2>
        </template>
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <form
                    @submit.prevent="submit"
                    class="bg-white p-8 rounded-lg shadow-sm"
                >
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                        <div>
                            <InputLabel for="supplier" value="المورد" />
                            <v-select
                                :options="suppliers"
                                label="name"
                                v-model="form.supplier_id"
                                placeholder="ابحث عن مورد..."
                                :filterable="false"
                                @search="
                                    (query) => search(query, 'search_supplier')
                                "
                                dir="rtl"
                                class="mt-1"
                                required
                            >
                                <template #no-options
                                    >اكتب للبحث عن مورد...</template
                                >
                            </v-select>
                            <InputError
                                class="mt-2"
                                :message="form.errors.supplier_id"
                            />
                        </div>
                        <div>
                            <InputLabel
                                for="purchase_date"
                                value="تاريخ الشراء"
                            />
                            <TextInput
                                id="purchase_date"
                                type="date"
                                class="mt-1 block w-full"
                                v-model="form.purchase_date"
                                required
                            />
                            <InputError
                                class="mt-2"
                                :message="form.errors.purchase_date"
                            />
                        </div>
                    </div>

                    <!-- ========================================================== -->
                    <!-- /// بداية الجزء المُعدّل (تصميم الجدول) /// -->
                    <!-- ========================================================== -->
                    <div class="border-t border-b py-6">
                        <h3 class="text-lg font-medium mb-4">بنود الفاتورة</h3>
                        <div class="w-full">
                            <div
                                class="grid grid-cols-12 gap-4 font-bold text-sm text-gray-600 border-b pb-2"
                            >
                                <div class="col-span-5">المنتج</div>
                                <div class="col-span-2 text-center">الكمية</div>
                                <div class="col-span-2 text-right">
                                    سعر الشراء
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
                                    <TextInput
                                        type="number"
                                        step="0.01"
                                        v-model="item.unit_price"
                                        min="0"
                                        class="w-full text-center p-1"
                                    />
                                </div>
                                <div
                                    class="col-span-2 text-right font-semibold font-mono"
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
                                        placeholder="ابحث وأضف منتج..."
                                        :filterable="false"
                                        @search="
                                            (query) =>
                                                search(query, 'search_product')
                                        "
                                        dir="rtl"
                                    >
                                        <template #option="product">
                                            <div class="font-semibold">
                                                {{ product.name }}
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
                    <!-- ========================================================== -->
                    <!-- /// نهاية الجزء المُعدّل /// -->
                    <!-- ========================================================== -->

                    <div class="grid grid-cols-1 md:grid-cols-2 mt-6 gap-6">
                        <div>
                            <InputLabel for="notes" value="ملاحظات" />
                            <textarea
                                v-model="form.notes"
                                id="notes"
                                rows="4"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"
                            ></textarea>
                            <label class="flex items-center mt-4">
                                <Checkbox
                                    name="update_purchase_price"
                                    v-model:checked="form.update_purchase_price"
                                />
                                <span class="ms-2 text-sm text-gray-600"
                                    >تحديث سعر الشراء الافتراضي للمنتجات في هذه
                                    الفاتورة</span
                                >
                            </label>
                            <InputError
                                class="mt-2"
                                :message="form.errors.update_purchase_price"
                            />
                        </div>
                        <div class="flex justify-end items-end">
                            <div class="w-full max-w-xs space-y-2">
                                <div
                                    class="flex justify-between items-center p-4 bg-gray-100 rounded-lg border-t-2 border-gray-300"
                                >
                                    <span class="text-xl font-bold"
                                        >الإجمالي:</span
                                    >
                                    <span class="text-xl font-bold font-mono">{{
                                        total.toFixed(2)
                                    }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end mt-8">
                        <PrimaryButton
                            :disabled="
                                form.processing || form.items.length === 0
                            "
                            >حفظ الفاتورة</PrimaryButton
                        >
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
