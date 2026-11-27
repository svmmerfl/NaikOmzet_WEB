<script setup>
import { computed, ref } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import {
    LayoutDashboard,
    ShoppingCart,
    Package,
    History,
    BarChart3,
    LogOut,
    Menu,
    X,
    Store,
} from 'lucide-vue-next';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isAdmin = computed(() => user.value?.role === 'admin');
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);
const mobileOpen = ref(false);

const navItems = computed(() => {
    const items = [];
    if (isAdmin.value) {
        items.push({
            label: 'Dashboard',
            href: route('dashboard'),
            active: route().current('dashboard'),
            icon: LayoutDashboard,
        });
    }
    items.push({
        label: 'Kasir (POS)',
        href: route('pos.index'),
        active: route().current('pos.*'),
        icon: ShoppingCart,
    });
    if (isAdmin.value) {
        items.push({
            label: 'Produk & Stok',
            href: route('products.index'),
            active: route().current('products.*'),
            icon: Package,
        });
    }
    items.push({
        label: 'Riwayat',
        href: route('transactions.index'),
        active: route().current('transactions.*'),
        icon: History,
    });
    if (isAdmin.value) {
        items.push({
            label: 'Laporan Omzet',
            href: route('reports.index'),
            active: route().current('reports.*'),
            icon: BarChart3,
        });
    }
    return items;
});

const logout = () => {
    router.post(route('logout'));
};
</script>

<template>
    <div class="min-h-screen bg-slate-50 flex flex-col">
        <!-- Top Navbar -->
        <header class="no-print bg-white border-b border-slate-200 sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                <div class="flex items-center gap-6">
                    <Link :href="isAdmin ? route('dashboard') : route('pos.index')" class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center text-white shadow-sm">
                            <Store class="w-5 h-5" />
                        </div>
                        <div>
                            <span class="font-bold text-slate-900 text-lg tracking-tight">NaikOmzet</span>
                            <span class="hidden sm:inline-block ml-2 text-xs font-medium px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Toko Firman
                            </span>
                        </div>
                    </Link>

                    <nav class="hidden md:flex items-center gap-1">
                        <Link
                            v-for="item in navItems"
                            :key="item.label"
                            :href="item.href"
                            :class="[
                                'flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium transition',
                                item.active
                                    ? 'bg-emerald-50 text-emerald-700'
                                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                            ]"
                        >
                            <component :is="item.icon" class="w-4 h-4" />
                            <span>{{ item.label }}</span>
                        </Link>
                    </nav>
                </div>

                <div class="flex items-center gap-3">
                    <div class="hidden sm:flex flex-col items-end">
                        <span class="text-sm font-semibold text-slate-800">{{ user?.name }}</span>
                        <span class="text-xs text-slate-500 uppercase tracking-wider">
                            {{ isAdmin ? 'Pemilik Toko' : 'Petugas Kasir' }}
                        </span>
                    </div>

                    <button
                        @click="logout"
                        class="hidden sm:inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium text-slate-600 hover:text-red-600 hover:bg-red-50 transition"
                        title="Keluar"
                    >
                        <LogOut class="w-4 h-4" />
                        <span>Keluar</span>
                    </button>

                    <button
                        @click="mobileOpen = !mobileOpen"
                        class="md:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100"
                    >
                        <Menu v-if="!mobileOpen" class="w-6 h-6" />
                        <X v-else class="w-6 h-6" />
                    </button>
                </div>
            </div>

            <!-- Mobile Nav -->
            <div v-if="mobileOpen" class="md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1">
                <Link
                    v-for="item in navItems"
                    :key="item.label"
                    :href="item.href"
                    @click="mobileOpen = false"
                    :class="[
                        'flex items-center gap-2.5 px-3 py-2.5 rounded-lg text-sm font-medium',
                        item.active
                            ? 'bg-emerald-50 text-emerald-700'
                            : 'text-slate-600 hover:bg-slate-100',
                    ]"
                >
                    <component :is="item.icon" class="w-4 h-4" />
                    <span>{{ item.label }}</span>
                </Link>
                <div class="pt-2 border-t border-slate-100 flex items-center justify-between">
                    <div class="text-xs text-slate-600">
                        <div class="font-semibold">{{ user?.name }}</div>
                        <div>{{ isAdmin ? 'Pemilik Toko' : 'Petugas Kasir' }}</div>
                    </div>
                    <button
                        @click="logout"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-medium text-red-600 bg-red-50"
                    >
                        <LogOut class="w-4 h-4" />
                        Keluar
                    </button>
                </div>
            </div>
        </header>

        <!-- Flash Messages -->
        <div class="no-print max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-4" v-if="flashSuccess || flashError">
            <div
                v-if="flashSuccess"
                class="mb-2 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between"
            >
                <span>{{ flashSuccess }}</span>
            </div>
            <div
                v-if="flashError"
                class="mb-2 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800 flex items-center justify-between"
            >
                <span>{{ flashError }}</span>
            </div>
        </div>

        <!-- Main Content -->
        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <slot />
        </main>
    </div>
</template>
