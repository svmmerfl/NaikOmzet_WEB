<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, Printer } from 'lucide-vue-next';

defineProps({
    transaction: Object,
});

const formatRupiah = (val) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val || 0);

const printPage = () => window.print();
</script>

<template>
    <Head :title="`Struk ${transaction.invoice_number}`" />

    <AuthenticatedLayout>
        <div class="max-w-lg mx-auto space-y-4">
            <div class="no-print flex items-center justify-between">
                <Link
                    :href="route('transactions.index')"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-slate-900"
                >
                    <ArrowLeft class="w-4 h-4" />
                    <span>Kembali ke Riwayat</span>
                </Link>
                <button
                    @click="printPage"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800"
                >
                    <Printer class="w-4 h-4" />
                    <span>Cetak Ulang Struk</span>
                </button>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm font-mono text-sm space-y-4">
                <div class="text-center border-b border-dashed border-slate-300 pb-4">
                    <h1 class="font-bold text-lg">TOKO FIRMAN - NAIKOMZET</h1>
                    <p class="text-xs text-slate-500">Labuhan Ratu, Kedaton, Bandar Lampung</p>
                    <p class="text-xs mt-2 font-semibold">{{ transaction.invoice_number }}</p>
                    <p class="text-xs text-slate-500">
                        {{ new Date(transaction.created_at).toLocaleString('id-ID') }}
                    </p>
                    <p class="text-xs text-slate-500">Kasir: {{ transaction.user?.name }}</p>
                    <p class="text-xs text-slate-500">Pelanggan: {{ transaction.customer_name || 'Pelanggan Umum' }}</p>
                </div>

                <div class="space-y-2 border-b border-dashed border-slate-300 pb-4">
                    <div v-for="item in transaction.items" :key="item.id" class="flex justify-between gap-2">
                        <div>
                            <div class="font-semibold">{{ item.product?.name || 'Produk' }}</div>
                            <div class="text-xs text-slate-500">
                                {{ item.quantity }} {{ item.product?.unit }} × {{ formatRupiah(item.unit_price) }}
                            </div>
                        </div>
                        <div class="font-semibold">{{ formatRupiah(item.subtotal) }}</div>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <div class="flex justify-between font-bold text-base">
                        <span>TOTAL</span>
                        <span>{{ formatRupiah(transaction.total_amount) }}</span>
                    </div>
                    <div class="flex justify-between text-xs">
                        <span>BAYAR ({{ transaction.payment_method.toUpperCase() }})</span>
                        <span>{{ formatRupiah(transaction.paid_amount) }}</span>
                    </div>
                    <div class="flex justify-between text-xs">
                        <span>KEMBALI</span>
                        <span>{{ formatRupiah(transaction.change_amount) }}</span>
                    </div>
                </div>

                <div class="text-center text-xs text-slate-400 pt-2 border-t border-dashed border-slate-300">
                    Terima kasih telah berbelanja di Toko Firman!
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
