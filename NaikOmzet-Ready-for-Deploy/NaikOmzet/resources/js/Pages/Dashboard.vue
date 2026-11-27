<script setup>
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {
    Wallet,
    Receipt,
    Package,
    AlertTriangle,
    ArrowRight,
} from 'lucide-vue-next';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    BarElement,
    ArcElement,
    Title,
    Tooltip,
    Legend,
} from 'chart.js';
import { Bar, Doughnut } from 'vue-chartjs';

ChartJS.register(CategoryScale, LinearScale, BarElement, ArcElement, Title, Tooltip, Legend);

const props = defineProps({
    kpis: Object,
    period: String,
    chart: Object,
    lowStockProducts: Array,
    topProducts: Array,
    recentTransactions: Array,
});

const formatRupiah = (value) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value || 0);
};

const switchPeriod = (p) => {
    router.get(route('dashboard'), { period: p }, { preserveState: true, preserveScroll: true });
};

const barChartData = computed(() => ({
    labels: props.chart?.labels || [],
    datasets: [
        {
            label: 'Omzet (Rp)',
            data: props.chart?.revenues || [],
            backgroundColor: (props.chart?.isCurrent || []).map((curr) =>
                curr ? 'rgba(16, 185, 129, 0.55)' : 'rgba(16, 185, 129, 0.9)'
            ),
            borderRadius: 8,
        },
    ],
}));

const barChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
        tooltip: {
            callbacks: {
                label: (ctx) => `Omzet: ${formatRupiah(ctx.parsed.y)}`,
            },
        },
    },
    scales: {
        y: {
            beginAtZero: true,
            ticks: {
                callback: (val) => `Rp ${Number(val).toLocaleString('id-ID')}`,
            },
        },
    },
};

const doughnutData = computed(() => ({
    labels: (props.topProducts || []).map((p) => p.name),
    datasets: [
        {
            data: (props.topProducts || []).map((p) => p.total_qty),
            backgroundColor: ['#10b981', '#6366f1', '#f59e0b', '#06b6d4', '#ec4899'],
            borderWidth: 0,
        },
    ],
}));

const doughnutOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'bottom',
            labels: { boxWidth: 12, padding: 14, font: { size: 11 } },
        },
    },
};
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Dashboard Operasional</h1>
                    <p class="text-sm text-slate-500">Ringkasan penjualan dan stok Toko Firman</p>
                </div>
                <Link
                    :href="route('pos.index')"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition"
                >
                    <span>Buka Kasir (POS)</span>
                    <ArrowRight class="w-4 h-4" />
                </Link>
            </div>

            <!-- KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium text-slate-500">Omzet Hari Ini</span>
                        <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <Wallet class="w-5 h-5" />
                        </div>
                    </div>
                    <div class="mt-3 text-2xl font-bold text-slate-900">
                        {{ formatRupiah(kpis.today_revenue) }}
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Rata-rata: {{ formatRupiah(kpis.avg_transaction) }}</p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium text-slate-500">Transaksi Hari Ini</span>
                        <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <Receipt class="w-5 h-5" />
                        </div>
                    </div>
                    <div class="mt-3 text-2xl font-bold text-slate-900">
                        {{ kpis.today_transactions }}
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Nota tercatat hari ini</p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium text-slate-500">Katalog Produk</span>
                        <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                            <Package class="w-5 h-5" />
                        </div>
                    </div>
                    <div class="mt-3 text-2xl font-bold text-slate-900">
                        {{ kpis.total_products }}
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Produk aktif dijual</p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium text-slate-500">Stok Menipis</span>
                        <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                            <AlertTriangle class="w-5 h-5" />
                        </div>
                    </div>
                    <div class="mt-3 text-2xl font-bold" :class="kpis.low_stock_count > 0 ? 'text-amber-600' : 'text-slate-900'">
                        {{ kpis.low_stock_count }}
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Perlu segera restock</p>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                        <div>
                            <h2 class="font-bold text-slate-900">Tren Omzet Penjualan</h2>
                            <p class="text-xs text-slate-500">
                                Total periode: {{ formatRupiah(chart.summary?.total_revenue) }} ({{ chart.summary?.total_transactions }} transaksi)
                            </p>
                        </div>
                        <div class="inline-flex rounded-xl bg-slate-100 p-1 text-xs font-semibold">
                            <button
                                @click="switchPeriod('weekly')"
                                :class="period === 'weekly' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-600'"
                                class="px-3 py-1.5 rounded-lg transition"
                            >
                                7 Hari
                            </button>
                            <button
                                @click="switchPeriod('monthly')"
                                :class="period === 'monthly' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-600'"
                                class="px-3 py-1.5 rounded-lg transition"
                            >
                                Bulanan
                            </button>
                            <button
                                @click="switchPeriod('yearly')"
                                :class="period === 'yearly' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-600'"
                                class="px-3 py-1.5 rounded-lg transition"
                            >
                                Tahunan
                            </button>
                        </div>
                    </div>
                    <div class="h-72">
                        <Bar :data="barChartData" :options="barChartOptions" />
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col">
                    <h2 class="font-bold text-slate-900 mb-1">5 Produk Terlaris</h2>
                    <p class="text-xs text-slate-500 mb-4">Proporsi unit terjual</p>
                    <div v-if="topProducts.length > 0" class="flex-1 min-h-[240px]">
                        <Doughnut :data="doughnutData" :options="doughnutOptions" />
                    </div>
                    <div v-else class="flex-1 flex items-center justify-center text-sm text-slate-400">
                        Belum ada data penjualan.
                    </div>
                </div>
            </div>

            <!-- Bottom Row: Low Stock + Recent Transactions -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="font-bold text-slate-900">Peringatan Stok Menipis</h2>
                        <Link
                            :href="route('products.index', { low_stock: 1 })"
                            class="text-xs font-semibold text-emerald-600 hover:underline"
                        >
                            Kelola Stok →
                        </Link>
                    </div>
                    <div v-if="lowStockProducts.length > 0" class="divide-y divide-slate-100">
                        <div
                            v-for="item in lowStockProducts"
                            :key="item.id"
                            class="py-3 flex items-center justify-between"
                        >
                            <div>
                                <div class="font-medium text-sm text-slate-800">{{ item.name }}</div>
                                <div class="text-xs text-slate-500">{{ item.category?.name }} • Min: {{ item.min_stock }} {{ item.unit }}</div>
                            </div>
                            <span
                                :class="item.stock === 0 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700'"
                                class="px-2.5 py-1 rounded-full text-xs font-bold"
                            >
                                Sisa {{ item.stock }} {{ item.unit }}
                            </span>
                        </div>
                    </div>
                    <p v-else class="text-sm text-slate-400 py-6 text-center">Semua stok produk aman.</p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="font-bold text-slate-900">Transaksi Terbaru</h2>
                        <Link
                            :href="route('transactions.index')"
                            class="text-xs font-semibold text-emerald-600 hover:underline"
                        >
                            Semua Riwayat →
                        </Link>
                    </div>
                    <div v-if="recentTransactions.length > 0" class="divide-y divide-slate-100">
                        <Link
                            v-for="tx in recentTransactions"
                            :key="tx.id"
                            :href="route('transactions.show', tx.id)"
                            class="py-3 flex items-center justify-between hover:bg-slate-50 -mx-2 px-2 rounded-lg transition"
                        >
                            <div>
                                <div class="font-semibold text-sm text-slate-800">{{ tx.invoice_number }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ tx.customer_name || 'Pelanggan Umum' }} • {{ tx.payment_method.toUpperCase() }}
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="font-bold text-sm text-emerald-600">{{ formatRupiah(tx.total_amount) }}</div>
                                <div class="text-xs text-slate-400">{{ tx.user?.name }}</div>
                            </div>
                        </Link>
                    </div>
                    <p v-else class="text-sm text-slate-400 py-6 text-center">Belum ada transaksi.</p>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
