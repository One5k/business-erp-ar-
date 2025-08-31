<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, router } from "@inertiajs/vue3";
import { ref, computed, onMounted, nextTick } from "vue";
import axios from "axios";

const props = defineProps({
    products: Array,
    todayStats: Object,
    frequentCustomers: Array,
    topProducts: Array,
    filters: Object,
});

// حالة البيع
const cart = ref([]);
const searchQuery = ref(props.filters.search || "");
const selectedCustomer = ref(null);
const customerSearchQuery = ref("");
const customerResults = ref([]);
const productResults = ref(props.products);
const showCustomerModal = ref(false);
const showPaymentModal = ref(false);
const showCalculator = ref(false);

// معلومات العميل الجديد
const newCustomer = ref({
    name: "",
    phone: "",
});

// معلومات الدفع
const payment = ref({
    method: "cash",
    amountPaid: 0,
    notes: "",
});

// إعدادات الضرائب والخصم
const settings = ref({
    taxRate: 15, // يمكن جلبها من الإعدادات
    discountType: "amount", // amount or percentage
    discountValue: 0,
});

// حاسبة الفواتير
const calculatedTotals = computed(() => {
    const subtotal = cart.value.reduce(
        (sum, item) => sum + item.quantity * item.unit_price,
        0
    );

    let discountAmount = 0;
    if (settings.value.discountType === "percentage") {
        discountAmount = (subtotal * settings.value.discountValue) / 100;
    } else {
        discountAmount = settings.value.discountValue;
    }

    const afterDiscount = subtotal - discountAmount;
    const taxAmount = (afterDiscount * settings.value.taxRate) / 100;
    const total = afterDiscount + taxAmount;

    return {
        subtotal: subtotal,
        discountAmount: discountAmount,
        taxAmount: taxAmount,
        total: total,
    };
});

// إضافة منتج للسلة
const addToCart = (product) => {
    const existingItem = cart.value.find(
        (item) => item.product_id === product.id
    );

    if (existingItem) {
        if (
            product.type === "product" &&
            existingItem.quantity >= product.quantity
        ) {
            alert("الكمية المطلوبة غير متوفرة في المخزون");
            return;
        }
        existingItem.quantity++;
    } else {
        cart.value.push({
            product_id: product.id,
            name: product.name,
            unit_price: product.sale_price,
            quantity: 1,
            type: product.type,
            available_quantity: product.quantity,
        });
    }

    // تشغيل صوت إضافة
    playSound("add");
};

// تحديث كمية في السلة
const updateQuantity = (index, newQuantity) => {
    if (newQuantity <= 0) {
        removeFromCart(index);
        return;
    }

    const item = cart.value[index];
    if (item.type === "product" && newQuantity > item.available_quantity) {
        alert("الكمية المطلوبة غير متوفرة في المخزون");
        return;
    }

    cart.value[index].quantity = newQuantity;
};

// إزالة من السلة
const removeFromCart = (index) => {
    cart.value.splice(index, 1);
    playSound("remove");
};

// مسح السلة
const clearCart = () => {
    if (confirm("هل تريد مسح جميع العناصر؟")) {
        cart.value = [];
        selectedCustomer.value = null;
        settings.value.discountValue = 0;
        payment.value.amountPaid = 0;
        payment.value.notes = "";
    }
};

// البحث عن المنتجات
const searchProducts = async () => {
    if (searchQuery.value.length >= 2) {
        try {
            const response = await axios.get("/pos/search-products", {
                params: { q: searchQuery.value },
            });
            productResults.value = response.data;
        } catch (error) {
            console.error("خطأ في البحث:", error);
        }
    } else {
        productResults.value = props.products;
    }
};

// البحث عن العملاء
const searchCustomers = async () => {
    if (customerSearchQuery.value.length >= 2) {
        try {
            const response = await axios.get("/pos/search-customers", {
                params: { q: customerSearchQuery.value },
            });
            customerResults.value = response.data;
        } catch (error) {
            console.error("خطأ في البحث:", error);
        }
    }
};

// اختيار عميل
const selectCustomer = (customer) => {
    selectedCustomer.value = customer;
    showCustomerModal.value = false;
    customerSearchQuery.value = "";
    customerResults.value = [];
};

// إنشاء عميل جديد
const createNewCustomer = () => {
    if (!newCustomer.value.name.trim()) {
        alert("يرجى إدخال اسم العميل");
        return;
    }

    selectedCustomer.value = {
        id: null,
        name: newCustomer.value.name,
        phone: newCustomer.value.phone,
    };

    newCustomer.value = { name: "", phone: "" };
    showCustomerModal.value = false;
};

// فتح نافذة الدفع
const openPaymentModal = () => {
    if (cart.value.length === 0) {
        alert("يرجى إضافة منتجات للسلة أولاً");
        return;
    }

    payment.value.amountPaid = calculatedTotals.value.total;
    showPaymentModal.value = true;
};

// معالجة البيع
const processSale = async () => {
    if (cart.value.length === 0) {
        alert("السلة فارغة");
        return;
    }

    if (!selectedCustomer.value) {
        alert("يرجى اختيار عميل");
        return;
    }

    const saleData = {
        customer_id: selectedCustomer.value.id,
        customer_name: selectedCustomer.value.name,
        customer_phone: selectedCustomer.value.phone,
        items: cart.value,
        subtotal: calculatedTotals.value.subtotal,
        discount_value: calculatedTotals.value.discountAmount,
        tax_value: calculatedTotals.value.taxAmount,
        total: calculatedTotals.value.total,
        payment_method: payment.value.method,
        amount_paid: payment.value.amountPaid,
        notes: payment.value.notes,
    };

    try {
        router.post("/pos/quick-sale", saleData, {
            onSuccess: () => {
                clearCart();
                showPaymentModal.value = false;
                playSound("success");
            },
            onError: (errors) => {
                console.error("خطأ في البيع:", errors);
            },
        });
    } catch (error) {
        console.error("خطأ في معالجة البيع:", error);
    }
};

// حفظ البيع المؤجل
const holdSale = async () => {
    if (cart.value.length === 0) {
        alert("السلة فارغة");
        return;
    }

    try {
        const response = await axios.post("/pos/hold", {
            items: cart.value,
            customer_id: selectedCustomer.value?.id,
            notes: payment.value.notes,
        });

        alert("تم حفظ البيع المؤجل");
        clearCart();
    } catch (error) {
        console.error("خطأ في حفظ البيع المؤجل:", error);
    }
};

// تشغيل الأصوات
const playSound = (type) => {
    // يمكن إضافة ملفات صوتية
    const audio = new Audio();
    switch (type) {
        case "add":
            // audio.src = '/sounds/beep.mp3';
            break;
        case "remove":
            // audio.src = '/sounds/remove.mp3';
            break;
        case "success":
            // audio.src = '/sounds/success.mp3';
            break;
    }
    // audio.play().catch(() => {});
};

// اختصارات لوحة المفاتيح
const handleKeyPress = (event) => {
    if (event.ctrlKey) {
        switch (event.key) {
            case "n": // Ctrl+N - عميل جديد
                event.preventDefault();
                showCustomerModal.value = true;
                break;
            case "p": // Ctrl+P - دفع
                event.preventDefault();
                openPaymentModal();
                break;
            case "h": // Ctrl+H - حفظ مؤجل
                event.preventDefault();
                holdSale();
                break;
            case "r": // Ctrl+R - مسح السلة
                event.preventDefault();
                clearCart();
                break;
        }
    }

    if (event.key === "F1") {
        // F1 - بحث المنتجات
        event.preventDefault();
        document.getElementById("product-search").focus();
    }
};

// تنسيق الأرقام
const formatCurrency = (amount) => {
    return new Intl.NumberFormat("ar-SA", {
        style: "currency",
        currency: "SAR",
    }).format(amount);
};

const formatNumber = (number) => {
    return new Intl.NumberFormat("ar-SA").format(number);
};

// تحميل الصفحة
onMounted(() => {
    document.addEventListener("keydown", handleKeyPress);

    // تركيز على حقل البحث
    nextTick(() => {
        document.getElementById("product-search")?.focus();
    });
});
</script>

<template>
    <Head title="نقاط البيع" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    نقاط البيع
                </h2>
                <div class="flex items-center space-x-4 space-x-reverse">
                    <!-- إحصائيات سريعة -->
                    <div class="bg-green-100 px-3 py-1 rounded-md text-sm">
                        مبيعات اليوم:
                        {{ formatCurrency(todayStats.sales_amount) }}
                    </div>
                    <div class="bg-blue-100 px-3 py-1 rounded-md text-sm">
                        {{ todayStats.sales_count }} فاتورة
                    </div>
                </div>
            </div>
        </template>

        <div class="py-6">
            <div class="max-w-full mx-auto sm:px-6 lg:px-8">
                <!-- الإشعارات -->
                <div
                    v-if="$page.props.flash?.success"
                    class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-md"
                >
                    {{ $page.props.flash.success }}
                </div>
                <div
                    v-if="$page.props.flash?.error"
                    class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-md"
                >
                    {{ $page.props.flash.error }}
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- قسم المنتجات والبحث (يسار) -->
                    <div class="lg:col-span-2 space-y-6">
                        <!-- شريط البحث والأزرار السريعة -->
                        <div class="bg-white p-4 rounded-lg shadow">
                            <div class="flex flex-wrap gap-4 items-center">
                                <!-- بحث المنتجات -->
                                <div class="flex-1 min-w-64">
                                    <input
                                        id="product-search"
                                        type="text"
                                        v-model="searchQuery"
                                        @input="searchProducts"
                                        placeholder="ابحث عن المنتجات... (F1)"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500"
                                    />
                                </div>

                                <!-- أزرار سريعة -->
                                <div class="flex space-x-2 space-x-reverse">
                                    <button
                                        @click="showCustomerModal = true"
                                        class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700"
                                        title="Ctrl+N"
                                    >
                                        عميل (Ctrl+N)
                                    </button>
                                    <button
                                        @click="holdSale"
                                        class="px-4 py-2 bg-yellow-600 text-white rounded-md hover:bg-yellow-700"
                                        title="Ctrl+H"
                                    >
                                        حفظ مؤجل
                                    </button>
                                    <button
                                        @click="clearCart"
                                        class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700"
                                        title="Ctrl+R"
                                    >
                                        مسح
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- شبكة المنتجات -->
                        <div class="bg-white p-4 rounded-lg shadow">
                            <h3 class="text-lg font-semibold mb-4">
                                المنتجات المتاحة
                            </h3>
                            <div
                                class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 max-h-96 overflow-y-auto"
                            >
                                <div
                                    v-for="product in productResults"
                                    :key="product.id"
                                    @click="addToCart(product)"
                                    class="p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-blue-50 hover:border-blue-300 transition-all"
                                >
                                    <div
                                        class="text-sm font-semibold text-gray-900 mb-1"
                                    >
                                        {{ product.name }}
                                    </div>
                                    <div
                                        class="text-lg font-bold text-blue-600 mb-2"
                                    >
                                        {{ formatCurrency(product.sale_price) }}
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        <span v-if="product.type === 'product'">
                                            المخزون: {{ product.quantity }}
                                        </span>
                                        <span v-else class="text-green-600"
                                            >خدمة</span
                                        >
                                    </div>
                                </div>
                                <div
                                    v-if="productResults.length === 0"
                                    class="col-span-full text-center text-gray-500 py-8"
                                >
                                    لا توجد منتجات متاحة
                                </div>
                            </div>
                        </div>

                        <!-- المنتجات الأكثر مبيعاً اليوم -->
                        <div
                            v-if="topProducts.length > 0"
                            class="bg-white p-4 rounded-lg shadow"
                        >
                            <h3 class="text-lg font-semibold mb-4">
                                الأكثر مبيعاً اليوم
                            </h3>
                            <div class="space-y-2">
                                <div
                                    v-for="product in topProducts"
                                    :key="product.name"
                                    class="flex justify-between items-center p-2 bg-gray-50 rounded"
                                >
                                    <span class="font-medium">{{
                                        product.name
                                    }}</span>
                                    <span class="text-sm text-gray-600"
                                        >{{ product.total_sold }} قطعة</span
                                    >
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- قسم السلة والمجموع (يمين) -->
                    <div class="space-y-6">
                        <!-- معلومات العميل -->
                        <div class="bg-white p-4 rounded-lg shadow">
                            <h3 class="text-lg font-semibold mb-3">العميل</h3>
                            <div
                                v-if="selectedCustomer"
                                class="p-3 bg-green-50 rounded-md"
                            >
                                <div class="font-semibold">
                                    {{ selectedCustomer.name }}
                                </div>
                                <div
                                    v-if="selectedCustomer.phone"
                                    class="text-sm text-gray-600"
                                >
                                    {{ selectedCustomer.phone }}
                                </div>
                                <button
                                    @click="selectedCustomer = null"
                                    class="text-xs text-red-600 hover:text-red-800 mt-1"
                                >
                                    إزالة العميل
                                </button>
                            </div>
                            <div v-else class="text-center">
                                <button
                                    @click="showCustomerModal = true"
                                    class="w-full px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700"
                                >
                                    اختيار عميل
                                </button>
                            </div>
                        </div>

                        <!-- سلة التسوق -->
                        <div class="bg-white p-4 rounded-lg shadow">
                            <h3 class="text-lg font-semibold mb-3">
                                سلة التسوق
                            </h3>
                            <div class="space-y-3 max-h-64 overflow-y-auto">
                                <div
                                    v-for="(item, index) in cart"
                                    :key="index"
                                    class="flex items-center justify-between p-3 bg-gray-50 rounded-md"
                                >
                                    <div class="flex-1">
                                        <div class="font-semibold text-sm">
                                            {{ item.name }}
                                        </div>
                                        <div class="text-xs text-gray-600">
                                            {{
                                                formatCurrency(item.unit_price)
                                            }}
                                            × {{ item.quantity }}
                                        </div>
                                    </div>
                                    <div
                                        class="flex items-center space-x-2 space-x-reverse"
                                    >
                                        <button
                                            @click="
                                                updateQuantity(
                                                    index,
                                                    item.quantity - 1
                                                )
                                            "
                                            class="w-6 h-6 bg-red-500 text-white rounded text-xs hover:bg-red-600"
                                        >
                                            -
                                        </button>
                                        <input
                                            type="number"
                                            :value="item.quantity"
                                            @input="
                                                updateQuantity(
                                                    index,
                                                    parseInt(
                                                        $event.target.value
                                                    ) || 0
                                                )
                                            "
                                            class="w-12 text-center text-xs border rounded"
                                            min="1"
                                        />
                                        <button
                                            @click="
                                                updateQuantity(
                                                    index,
                                                    item.quantity + 1
                                                )
                                            "
                                            class="w-6 h-6 bg-green-500 text-white rounded text-xs hover:bg-green-600"
                                        >
                                            +
                                        </button>
                                        <button
                                            @click="removeFromCart(index)"
                                            class="w-6 h-6 bg-red-500 text-white rounded text-xs hover:bg-red-600"
                                        >
                                            ×
                                        </button>
                                    </div>
                                </div>
                                <div
                                    v-if="cart.length === 0"
                                    class="text-center text-gray-500 py-8"
                                >
                                    السلة فارغة
                                </div>
                            </div>
                        </div>

                        <!-- الخصومات والضرائب -->
                        <div class="bg-white p-4 rounded-lg shadow">
                            <h3 class="text-lg font-semibold mb-3">
                                الخصومات والضرائب
                            </h3>
                            <div class="space-y-3">
                                <!-- نوع الخصم -->
                                <div class="flex space-x-2 space-x-reverse">
                                    <select
                                        v-model="settings.discountType"
                                        class="flex-1 text-sm border rounded px-2 py-1"
                                    >
                                        <option value="amount">
                                            خصم بالمبلغ
                                        </option>
                                        <option value="percentage">
                                            خصم بالنسبة
                                        </option>
                                    </select>
                                    <input
                                        type="number"
                                        v-model="settings.discountValue"
                                        :placeholder="
                                            settings.discountType ===
                                            'percentage'
                                                ? '%'
                                                : 'ر.س'
                                        "
                                        class="w-20 text-sm border rounded px-2 py-1"
                                        min="0"
                                        step="0.01"
                                    />
                                </div>

                                <!-- معدل الضريبة -->
                                <div
                                    class="flex items-center space-x-2 space-x-reverse"
                                >
                                    <label class="text-sm">الضريبة:</label>
                                    <input
                                        type="number"
                                        v-model="settings.taxRate"
                                        class="w-20 text-sm border rounded px-2 py-1"
                                        min="0"
                                        max="100"
                                        step="0.1"
                                    />
                                    <span class="text-sm">%</span>
                                </div>
                            </div>
                        </div>

                        <!-- ملخص الفاتورة -->
                        <div class="bg-white p-4 rounded-lg shadow">
                            <h3 class="text-lg font-semibold mb-3">
                                ملخص الفاتورة
                            </h3>
                            <div class="space-y-2 text-sm">
                                <div class="flex justify-between">
                                    <span>المجموع الفرعي:</span>
                                    <span>{{
                                        formatCurrency(
                                            calculatedTotals.subtotal
                                        )
                                    }}</span>
                                </div>
                                <div
                                    v-if="calculatedTotals.discountAmount > 0"
                                    class="flex justify-between text-red-600"
                                >
                                    <span>الخصم:</span>
                                    <span
                                        >-{{
                                            formatCurrency(
                                                calculatedTotals.discountAmount
                                            )
                                        }}</span
                                    >
                                </div>
                                <div class="flex justify-between text-blue-600">
                                    <span
                                        >الضريبة ({{
                                            settings.taxRate
                                        }}%):</span
                                    >
                                    <span>{{
                                        formatCurrency(
                                            calculatedTotals.taxAmount
                                        )
                                    }}</span>
                                </div>
                                <hr />
                                <div
                                    class="flex justify-between text-lg font-bold"
                                >
                                    <span>الإجمالي:</span>
                                    <span>{{
                                        formatCurrency(calculatedTotals.total)
                                    }}</span>
                                </div>
                            </div>

                            <!-- أزرار الإجراءات -->
                            <div class="mt-4 space-y-2">
                                <button
                                    @click="openPaymentModal"
                                    :disabled="
                                        cart.length === 0 || !selectedCustomer
                                    "
                                    class="w-full py-3 bg-green-600 text-white rounded-md hover:bg-green-700 disabled:bg-gray-400 disabled:cursor-not-allowed font-semibold"
                                >
                                    دفع (Ctrl+P)
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- نافذة اختيار العميل -->
        <div
            v-if="showCustomerModal"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
        >
            <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
                <h3 class="text-lg font-semibold mb-4">اختيار العميل</h3>

                <!-- بحث العملاء -->
                <div class="mb-4">
                    <input
                        type="text"
                        v-model="customerSearchQuery"
                        @input="searchCustomers"
                        placeholder="ابحث عن عميل..."
                        class="w-full px-3 py-2 border border-gray-300 rounded-md"
                    />
                </div>

                <!-- نتائج البحث -->
                <div
                    v-if="customerResults.length > 0"
                    class="mb-4 max-h-32 overflow-y-auto border rounded-md"
                >
                    <div
                        v-for="customer in customerResults"
                        :key="customer.id"
                        @click="selectCustomer(customer)"
                        class="p-2 hover:bg-gray-100 cursor-pointer border-b"
                    >
                        <div class="font-semibold">{{ customer.name }}</div>
                        <div class="text-sm text-gray-600">
                            {{ customer.phone || customer.email }}
                        </div>
                    </div>
                </div>

                <!-- العملاء المتكررين -->
                <div v-if="frequentCustomers.length > 0" class="mb-4">
                    <h4 class="text-sm font-semibold mb-2">
                        العملاء المتكررين
                    </h4>
                    <div
                        class="grid grid-cols-1 gap-2 max-h-32 overflow-y-auto"
                    >
                        <button
                            v-for="customer in frequentCustomers"
                            :key="customer.id"
                            @click="selectCustomer(customer)"
                            class="text-left p-2 bg-gray-50 rounded hover:bg-gray-100"
                        >
                            <div class="font-semibold">{{ customer.name }}</div>
                            <div class="text-sm text-gray-600">
                                {{ customer.phone }}
                            </div>
                        </button>
                    </div>
                </div>

                <!-- إنشاء عميل جديد -->
                <div class="border-t pt-4">
                    <h4 class="text-sm font-semibold mb-2">عميل جديد</h4>
                    <div class="space-y-2">
                        <input
                            type="text"
                            v-model="newCustomer.name"
                            placeholder="اسم العميل"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md"
                        />
                        <input
                            type="text"
                            v-model="newCustomer.phone"
                            placeholder="رقم الهاتف (اختياري)"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md"
                        />
                    </div>
                </div>

                <!-- أزرار التحكم -->
                <div class="flex justify-end space-x-2 space-x-reverse mt-4">
                    <button
                        @click="showCustomerModal = false"
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400"
                    >
                        إلغاء
                    </button>
                    <button
                        @click="createNewCustomer"
                        :disabled="!newCustomer.name.trim()"
                        class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:bg-gray-400"
                    >
                        إنشاء عميل
                    </button>
                </div>
            </div>
        </div>

        <!-- نافذة الدفع -->
        <div
            v-if="showPaymentModal"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
        >
            <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
                <h3 class="text-lg font-semibold mb-4">معالجة الدفع</h3>

                <!-- ملخص المبلغ -->
                <div class="bg-gray-50 p-4 rounded-md mb-4">
                    <div class="text-2xl font-bold text-center">
                        {{ formatCurrency(calculatedTotals.total) }}
                    </div>
                    <div class="text-sm text-center text-gray-600">
                        إجمالي المبلغ المستحق
                    </div>
                </div>

                <!-- طريقة الدفع -->
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-2"
                        >طريقة الدفع</label
                    >
                    <select
                        v-model="payment.method"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md"
                    >
                        <option value="cash">نقدي</option>
                        <option value="card">بطاقة ائتمان</option>
                        <option value="bank_transfer">تحويل بنكي</option>
                        <option value="wallet">محفظة رقمية</option>
                    </select>
                </div>

                <!-- المبلغ المدفوع -->
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-2"
                        >المبلغ المدفوع</label
                    >
                    <input
                        type="number"
                        v-model="payment.amountPaid"
                        :min="0"
                        :max="calculatedTotals.total"
                        step="0.01"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md"
                    />
                </div>

                <!-- حساب الباقي -->
                <div
                    v-if="payment.amountPaid !== calculatedTotals.total"
                    class="mb-4 p-3 rounded-md"
                    :class="
                        payment.amountPaid > calculatedTotals.total
                            ? 'bg-green-50 text-green-800'
                            : 'bg-red-50 text-red-800'
                    "
                >
                    <div v-if="payment.amountPaid > calculatedTotals.total">
                        الباقي للعميل:
                        {{
                            formatCurrency(
                                payment.amountPaid - calculatedTotals.total
                            )
                        }}
                    </div>
                    <div v-else>
                        المبلغ المتبقي:
                        {{
                            formatCurrency(
                                calculatedTotals.total - payment.amountPaid
                            )
                        }}
                    </div>
                </div>

                <!-- ملاحظات -->
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-2"
                        >ملاحظات (اختياري)</label
                    >
                    <textarea
                        v-model="payment.notes"
                        rows="2"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md"
                        placeholder="ملاحظات على عملية البيع..."
                    ></textarea>
                </div>

                <!-- أزرار التحكم -->
                <div class="flex justify-end space-x-2 space-x-reverse">
                    <button
                        @click="showPaymentModal = false"
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400"
                    >
                        إلغاء
                    </button>
                    <button
                        @click="processSale"
                        :disabled="payment.amountPaid < 0"
                        class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 disabled:bg-gray-400"
                    >
                        تأكيد البيع
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
