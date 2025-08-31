<script setup>
import { ref, computed } from "vue";
import ApplicationLogo from "@/Components/ApplicationLogo.vue";
import Dropdown from "@/Components/Dropdown.vue";
import DropdownLink from "@/Components/DropdownLink.vue";
import NavLink from "@/Components/NavLink.vue";
import ResponsiveNavLink from "@/Components/ResponsiveNavLink.vue";
import { Link } from "@inertiajs/vue3";
import { useSettings } from "@/Composables/useSettings.js";

const showingNavigationDropdown = ref(false);

// استخدام الإعدادات
const { companyInfo, systemSettings } = useSettings();

// شعار الشركة أو الشعار الافتراضي
const displayLogo = computed(() => {
    return companyInfo.value.logo || null;
});
</script>

<template>
    <div>
        <div
            class="min-h-screen bg-gray-100"
            :class="{ rtl: systemSettings.rtlMode }"
        >
            <nav class="bg-white border-b border-gray-100">
                <!-- Primary Navigation Menu -->
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex justify-between h-16">
                        <div class="flex">
                            <!-- Logo -->
                            <div class="shrink-0 flex items-center">
                                <Link
                                    :href="route('dashboard')"
                                    class="flex items-center"
                                >
                                    <!-- شعار الشركة إذا كان متوفراً -->
                                    <img
                                        v-if="displayLogo"
                                        :src="displayLogo"
                                        :alt="companyInfo.name"
                                        class="block h-9 w-auto"
                                    />
                                    <!-- الشعار الافتراضي -->
                                    <ApplicationLogo
                                        v-else
                                        class="block h-9 w-auto fill-current text-gray-800"
                                    />
                                    <!-- اسم الشركة -->
                                    <span
                                        v-if="companyInfo.name !== 'شركتي'"
                                        class="ml-3 rtl:mr-3 rtl:ml-0 text-lg font-semibold text-gray-800"
                                    >
                                        {{ companyInfo.name }}
                                    </span>
                                </Link>
                            </div>

                            <!-- Navigation Links -->
                            <div
                                class="hidden space-x-2 sm:-my-px sm:ms-10 sm:flex"
                                :class="
                                    systemSettings.rtlMode
                                        ? 'space-x-reverse'
                                        : ''
                                "
                            >
                                <!-- 1. لوحة التحكم -->
                                <NavLink
                                    v-if="
                                        $page.props.auth.can.includes(
                                            'dashboard_access'
                                        )
                                    "
                                    :href="route('dashboard')"
                                    :active="route().current('dashboard')"
                                >
                                    لوحة التحكم
                                </NavLink>

                                <!-- 2. قائمة المبيعات -->
                                <div
                                    class="hidden sm:flex sm:items-center sm:ms-3"
                                    v-if="
                                        $page.props.auth.can.includes(
                                            'invoices_access'
                                        )
                                    "
                                >
                                    <div class="relative">
                                        <Dropdown align="right" width="48">
                                            <template #trigger>
                                                <span
                                                    class="inline-flex rounded-md"
                                                >
                                                    <button
                                                        type="button"
                                                        class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150"
                                                    >
                                                        المبيعات
                                                        <svg
                                                            class="ms-2 -me-0.5 h-4 w-4"
                                                            xmlns="http://www.w3.org/2000/svg"
                                                            viewBox="0 0 20 20"
                                                            fill="currentColor"
                                                        >
                                                            <path
                                                                fill-rule="evenodd"
                                                                d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                                clip-rule="evenodd"
                                                            />
                                                        </svg>
                                                    </button>
                                                </span>
                                            </template>
                                            <template #content>
                                                <DropdownLink
                                                    :href="route('pos.index')"
                                                    :active="
                                                        route().current('pos.*')
                                                    "
                                                >
                                                    نقاط البيع
                                                </DropdownLink>
                                                <div
                                                    class="border-t border-gray-200"
                                                ></div>
                                                <DropdownLink
                                                    :href="
                                                        route(
                                                            'quotations.index'
                                                        )
                                                    "
                                                    :active="
                                                        route().current(
                                                            'quotations.*'
                                                        )
                                                    "
                                                >
                                                    عروض الأسعار
                                                </DropdownLink>
                                                <DropdownLink
                                                    :href="
                                                        route('invoices.index')
                                                    "
                                                    :active="
                                                        route().current(
                                                            'invoices.*'
                                                        )
                                                    "
                                                >
                                                    الفواتير
                                                </DropdownLink>
                                                <div
                                                    class="border-t border-gray-200"
                                                ></div>
                                                <DropdownLink
                                                    :href="
                                                        route('customers.index')
                                                    "
                                                    :active="
                                                        route().current(
                                                            'customers.*'
                                                        )
                                                    "
                                                >
                                                    العملاء
                                                </DropdownLink>
                                            </template>
                                        </Dropdown>
                                    </div>
                                </div>

                                <!-- 3. قائمة المشتريات -->
                                <div
                                    class="hidden sm:flex sm:items-center sm:ms-3"
                                    v-if="
                                        $page.props.auth.can.includes(
                                            'products_access'
                                        )
                                    "
                                >
                                    <div class="relative">
                                        <Dropdown align="right" width="48">
                                            <template #trigger>
                                                <span
                                                    class="inline-flex rounded-md"
                                                >
                                                    <button
                                                        type="button"
                                                        class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150"
                                                    >
                                                        المشتريات
                                                        <svg
                                                            class="ms-2 -me-0.5 h-4 w-4"
                                                            xmlns="http://www.w3.org/2000/svg"
                                                            viewBox="0 0 20 20"
                                                            fill="currentColor"
                                                        >
                                                            <path
                                                                fill-rule="evenodd"
                                                                d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                                clip-rule="evenodd"
                                                            />
                                                        </svg>
                                                    </button>
                                                </span>
                                            </template>
                                            <template #content>
                                                <DropdownLink
                                                    :href="
                                                        route('purchases.index')
                                                    "
                                                    :active="
                                                        route().current(
                                                            'purchases.*'
                                                        )
                                                    "
                                                >
                                                    فواتير الشراء
                                                </DropdownLink>
                                                <DropdownLink
                                                    :href="
                                                        route('suppliers.index')
                                                    "
                                                    :active="
                                                        route().current(
                                                            'suppliers.*'
                                                        )
                                                    "
                                                >
                                                    الموردين
                                                </DropdownLink>
                                            </template>
                                        </Dropdown>
                                    </div>
                                </div>

                                <!-- 4. رابط المنتجات -->
                                <NavLink
                                    v-if="
                                        $page.props.auth.can.includes(
                                            'products_access'
                                        )
                                    "
                                    :href="route('products.index')"
                                    :active="route().current('products.*')"
                                >
                                    المنتجات
                                </NavLink>

                                <!-- 5. قائمة المحاسبة -->
                                <div
                                    class="hidden sm:flex sm:items-center sm:ms-3"
                                    v-if="
                                        $page.props.auth.can.includes(
                                            'expenses_access'
                                        )
                                    "
                                >
                                    <div class="relative">
                                        <Dropdown align="right" width="48">
                                            <template #trigger>
                                                <span
                                                    class="inline-flex rounded-md"
                                                >
                                                    <button
                                                        type="button"
                                                        class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150"
                                                    >
                                                        المحاسبة
                                                        <svg
                                                            class="ms-2 -me-0.5 h-4 w-4"
                                                            xmlns="http://www.w3.org/2000/svg"
                                                            viewBox="0 0 20 20"
                                                            fill="currentColor"
                                                        >
                                                            <path
                                                                fill-rule="evenodd"
                                                                d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                                clip-rule="evenodd"
                                                            />
                                                        </svg>
                                                    </button>
                                                </span>
                                            </template>
                                            <template #content>
                                                <DropdownLink
                                                    :href="
                                                        route('expenses.index')
                                                    "
                                                    :active="
                                                        route().current(
                                                            'expenses.*'
                                                        )
                                                    "
                                                >
                                                    المصروفات
                                                </DropdownLink>
                                                <DropdownLink
                                                    :href="
                                                        route(
                                                            'expense-categories.index'
                                                        )
                                                    "
                                                    :active="
                                                        route().current(
                                                            'expense-categories.*'
                                                        )
                                                    "
                                                >
                                                    تصنيفات المصروفات
                                                </DropdownLink>
                                            </template>
                                        </Dropdown>
                                    </div>
                                </div>

                                <!-- 6. قائمة التقارير -->
                                <div
                                    class="hidden sm:flex sm:items-center sm:ms-3"
                                    v-if="
                                        $page.props.auth.can.includes(
                                            'dashboard_access'
                                        )
                                    "
                                >
                                    <div class="relative">
                                        <Dropdown align="right" width="48">
                                            <template #trigger>
                                                <span
                                                    class="inline-flex rounded-md"
                                                >
                                                    <button
                                                        type="button"
                                                        class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150"
                                                    >
                                                        التقارير
                                                        <svg
                                                            class="ms-2 -me-0.5 h-4 w-4"
                                                            xmlns="http://www.w3.org/2000/svg"
                                                            viewBox="0 0 20 20"
                                                            fill="currentColor"
                                                        >
                                                            <path
                                                                fill-rule="evenodd"
                                                                d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                                clip-rule="evenodd"
                                                            />
                                                        </svg>
                                                    </button>
                                                </span>
                                            </template>
                                            <template #content>
                                                <DropdownLink
                                                    :href="
                                                        route('reports.index')
                                                    "
                                                    :active="
                                                        route().current(
                                                            'reports.index'
                                                        )
                                                    "
                                                >
                                                    التقرير المالي
                                                </DropdownLink>
                                                <DropdownLink
                                                    :href="
                                                        route(
                                                            'reports.customerStatement'
                                                        )
                                                    "
                                                    :active="
                                                        route().current(
                                                            'reports.customerStatement'
                                                        )
                                                    "
                                                >
                                                    كشف حساب عميل
                                                </DropdownLink>
                                            </template>
                                        </Dropdown>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Settings Dropdown -->
                        <div class="hidden sm:flex sm:items-center sm:ms-6">
                            <div class="ms-3 relative">
                                <Dropdown align="right" width="48">
                                    <template #trigger>
                                        <span class="inline-flex rounded-md">
                                            <button
                                                type="button"
                                                class="inline-flex items-center px-3 py-2 border border-transparent text-sm font-medium leading-4 text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150"
                                            >
                                                {{ $page.props.auth.user.name }}
                                                <svg
                                                    class="ms-2 -me-0.5 h-4 w-4"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        fill-rule="evenodd"
                                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                        clip-rule="evenodd"
                                                    />
                                                </svg>
                                            </button>
                                        </span>
                                    </template>
                                    <template #content>
                                        <DropdownLink
                                            :href="route('profile.edit')"
                                        >
                                            الملف الشخصي
                                        </DropdownLink>
                                        <DropdownLink
                                            v-if="
                                                $page.props.auth.can.includes(
                                                    'users_access'
                                                )
                                            "
                                            :href="route('users.index')"
                                            :active="route().current('users.*')"
                                        >
                                            إدارة المستخدمين
                                        </DropdownLink>
                                        <DropdownLink
                                            v-if="
                                                $page.props.auth.can.includes(
                                                    'users_access'
                                                )
                                            "
                                            :href="route('settings.index')"
                                            :active="
                                                route().current('settings.*')
                                            "
                                        >
                                            الإعدادات العامة
                                        </DropdownLink>
                                        <DropdownLink
                                            v-if="
                                                $page.props.auth.can.includes(
                                                    'users_access'
                                                )
                                            "
                                            :href="route('activity-log.index')"
                                            :active="
                                                route().current(
                                                    'activity-log.index'
                                                )
                                            "
                                        >
                                            سجل الأنشطة
                                        </DropdownLink>
                                        <div class="border-t border-gray-200" />
                                        <DropdownLink
                                            :href="route('logout')"
                                            method="post"
                                            as="button"
                                        >
                                            تسجيل الخروج
                                        </DropdownLink>
                                    </template>
                                </Dropdown>
                            </div>
                        </div>

                        <!-- Hamburger -->
                        <div class="-me-2 flex items-center sm:hidden">
                            <button
                                @click="
                                    showingNavigationDropdown =
                                        !showingNavigationDropdown
                                "
                                class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out"
                            >
                                <svg
                                    class="h-6 w-6"
                                    stroke="currentColor"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        :class="{
                                            hidden: showingNavigationDropdown,
                                            'inline-flex':
                                                !showingNavigationDropdown,
                                        }"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M4 6h16M4 12h16M4 18h16"
                                    />
                                    <path
                                        :class="{
                                            hidden: !showingNavigationDropdown,
                                            'inline-flex':
                                                showingNavigationDropdown,
                                        }"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Responsive Navigation Menu -->
                <div
                    :class="{
                        block: showingNavigationDropdown,
                        hidden: !showingNavigationDropdown,
                    }"
                    class="sm:hidden"
                >
                    <div class="pt-2 pb-3 space-y-1">
                        <ResponsiveNavLink
                            :href="route('dashboard')"
                            :active="route().current('dashboard')"
                        >
                            لوحة التحكم
                        </ResponsiveNavLink>
                    </div>

                    <!-- Responsive Settings Options -->
                    <div class="pt-4 pb-1 border-t border-gray-200">
                        <div class="px-4">
                            <div class="font-medium text-base text-gray-800">
                                {{ $page.props.auth.user.name }}
                            </div>
                            <div class="font-medium text-sm text-gray-500">
                                {{ $page.props.auth.user.email }}
                            </div>
                        </div>

                        <div class="mt-3 space-y-1">
                            <ResponsiveNavLink :href="route('profile.edit')">
                                الملف الشخصي
                            </ResponsiveNavLink>
                            <ResponsiveNavLink
                                :href="route('logout')"
                                method="post"
                                as="button"
                            >
                                تسجيل الخروج
                            </ResponsiveNavLink>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Page Heading -->
            <header class="bg-white shadow" v-if="$slots.header">
                <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Content -->
            <main>
                <slot />
            </main>

            <!-- Footer مع معلومات الشركة -->
            <footer class="bg-gray-800 text-white mt-auto">
                <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                    <div
                        class="flex flex-col md:flex-row justify-between items-center"
                    >
                        <div class="mb-4 md:mb-0">
                            <p class="text-sm">
                                © {{ new Date().getFullYear() }}
                                {{ companyInfo.name }}. جميع الحقوق محفوظة.
                            </p>
                        </div>
                        <div
                            class="flex flex-col md:flex-row items-center space-y-2 md:space-y-0 md:space-x-4 md:space-x-reverse"
                        >
                            <p v-if="companyInfo.phone" class="text-sm">
                                الهاتف: {{ companyInfo.phone }}
                            </p>
                            <p v-if="companyInfo.email" class="text-sm">
                                البريد: {{ companyInfo.email }}
                            </p>
                            <a
                                v-if="companyInfo.website"
                                :href="companyInfo.website"
                                target="_blank"
                                class="text-sm hover:text-gray-300"
                            >
                                الموقع الإلكتروني
                            </a>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </div>
</template>
