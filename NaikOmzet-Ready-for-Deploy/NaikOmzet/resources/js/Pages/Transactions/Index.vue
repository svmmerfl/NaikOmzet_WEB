<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Search, Eye } from 'lucide-vue-next';

const props = defineProps({
    transactions: Object,
    filters: Object,
});

const search = ref(props.filters?.search || '');
const date = ref(props.filters?.date || '');
const paymentMethod = ref(props.filters?.payment_method || '');

const applyFilters = () => {
    router.get(
        route('transactions.index'),
        {
            search: search.value || undefined,
            date: date.value || undefined,
            payment_method: paymentMethod.value || undefined,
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

const formatDate = (iso) => {
    return new Date(iso).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
};
</script>

<template>
    <Head title="Riwayat Transaksi" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Riwayat Transaksi Penjualan</h1>
                <p class="text-sm text-slate-500">Daftar nota invoice Toko Firman</p>
            </div>

            <form @submit.prevent="applyFilters" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-col md:flex-row gap-3">
                <div class="relative flex-1">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari nomor invoice, pelanggan, atau nama barang..."
                        class="w-full pl-10 pr-4 py-2 rounded-xl border-slate-200 text-sm"
                    />
                </div>
                <input v-model="date" type="date" class="rounded-xl border-slate-200 text-sm" />
                <select v-model="paymentMethod" class="rounded-xl border-slate-200 text-sm">
                    <option value="">Semua Metode</option>
                    <option value="tunai">Tunai</option>
                    <option value="qris">QRIS</option>
                </select>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
                    Filter
                </button>
            </form>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">Invoice</th>
                                <th class="px-5 py-3.5">Waktu</th>
                                <th class="px-5 py-3.5">Pelanggan</th>
                                <th class="px-5 py-3.5">Kasir</th>
                                <th class="px-5 py-3.5">Metode</th>
                                <th class="px-5 py-3.5 text-right">Total</th>
                                <th class="px-5 py-3.5 text-right">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="tx in transactions.data" :key="tx.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5 font-semibold text-slate-900">{{ tx.invoice_number }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ formatDate(tx.created_at) }}</td>
                                <td class="px-5 py-3.5 text-slate-700">{{ tx.customer_name || 'Pelanggan Umum' }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ tx.user?.name }}</td>
                                <td class="px-5 py-3.5">
                                    <span
                                        :class="tx.payment_method === 'qris' ? 'bg-indigo-50 text-indigo-700' : 'bg-emerald-50 text-emerald-700'"
                                        class="px-2.5 py-1 rounded-full text-xs font-semibold uppercase"
                                    >
                                        {{ tx.payment_method }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-bold text-slate-900">{{ formatRupiah(tx.total_amount) }}</td>
                                <td class="px-5 py-3.5 text-right">
                                    <Link
                                        :href="route('transactions.show', tx.id)"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold"
                                    >
                                        <Eye class="w-3.5 h-3.5" />
                                        <span>Struk</span>
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="transactions.data.length === 0">
                                <td colspan="7" class="px-5 py-10 text-center text-slate-400">Belum ada transaksi.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
