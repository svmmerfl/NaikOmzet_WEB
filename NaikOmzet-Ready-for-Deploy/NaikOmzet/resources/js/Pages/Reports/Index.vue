<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    filters: Object,
    summary: Object,
    paymentBreakdown: Object,
    dailyRows: Array,
});

const startDate = ref(props.filters?.start_date || '');
const endDate = ref(props.filters?.end_date || '');

const applyFilter = () => {
    router.get(
        route('reports.index'),
        {
            start_date: startDate.value,
            end_date: endDate.value,
        },
        { preserveState: true, replace: true }
    );
};

const formatRupiah = (val) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val || 0);
</script>

<template>
    <Head title="Laporan Omzet" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Laporan Omzet Penjualan</h1>
                <p class="text-sm text-slate-500">Rekap pendapatan dan estimasi laba kotor berdasarkan rentang tanggal</p>
            </div>

            <form @submit.prevent="applyFilter" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-wrap items-end gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal Mulai</label>
                    <input v-model="startDate" type="date" class="rounded-xl border-slate-200 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal Akhir</label>
                    <input v-model="endDate" type="date" class="rounded-xl border-slate-200 text-sm" />
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
                    Tampilkan Laporan
                </button>
            </form>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <span class="text-xs font-medium text-slate-500">Total Omzet</span>
                    <div class="mt-2 text-2xl font-bold text-emerald-600">{{ formatRupiah(summary.total_revenue) }}</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <span class="text-xs font-medium text-slate-500">Estimasi Laba Kotor</span>
                    <div class="mt-2 text-2xl font-bold text-indigo-600">{{ formatRupiah(summary.gross_profit) }}</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <span class="text-xs font-medium text-slate-500">Jumlah Transaksi</span>
                    <div class="mt-2 text-2xl font-bold text-slate-900">{{ summary.total_transactions }}</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <span class="text-xs font-medium text-slate-500">Tunai vs QRIS</span>
                    <div class="mt-2 text-sm font-semibold text-slate-800">
                        Tunai: {{ paymentBreakdown.tunai.count }} ({{ formatRupiah(paymentBreakdown.tunai.total) }})
                    </div>
                    <div class="text-sm font-semibold text-slate-800">
                        QRIS: {{ paymentBreakdown.qris.count }} ({{ formatRupiah(paymentBreakdown.qris.total) }})
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 font-bold text-slate-900">
                    Rincian Omzet Harian
                </div>
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3 text-center">Jumlah Transaksi</th>
                            <th class="px-5 py-3 text-right">Total Omzet</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in dailyRows" :key="row.date">
                            <td class="px-5 py-3 font-medium text-slate-800">{{ row.date }}</td>
                            <td class="px-5 py-3 text-center">{{ row.transaction_count }}</td>
                            <td class="px-5 py-3 text-right font-bold text-emerald-600">{{ formatRupiah(row.total_revenue) }}</td>
                        </tr>
                        <tr v-if="dailyRows.length === 0">
                            <td colspan="3" class="px-5 py-8 text-center text-slate-400">
                                Tidak ada transaksi pada rentang tanggal ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
