<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Store, ShoppingCart, Package, BarChart3, ShieldCheck, ArrowRight } from 'lucide-vue-next';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const targetRoute = computed(() => {
    if (!user.value) return route('login');
    return user.value.role === 'admin' ? route('dashboard') : route('pos.index');
});
</script>

<template>
    <Head title="Smart Cashier UMKM" />

    <div class="min-h-screen bg-gradient-to-br from-slate-900 via-slate-800 to-emerald-950 text-white">
        <header class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-500 flex items-center justify-center shadow-lg shadow-emerald-500/30">
                    <Store class="w-6 h-6 text-white" />
                </div>
                <div>
                    <span class="text-xl font-bold tracking-tight">NaikOmzet</span>
                    <p class="text-xs text-emerald-300">Smart Cashier — Toko Firman</p>
                </div>
            </div>

            <Link
                :href="targetRoute"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-semibold text-sm transition shadow-lg shadow-emerald-500/25"
            >
                <span>{{ user ? 'Buka Aplikasi' : 'Masuk ke Sistem' }}</span>
                <ArrowRight class="w-4 h-4" />
            </Link>
        </header>

        <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-20">
            <div class="grid lg:grid-cols-2 gap-12 items-center">
                <div>
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 text-xs font-medium mb-6">
                        Proyek Akhir IF 23 Dx • Labuhan Ratu, Bandar Lampung
                    </span>

                    <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight leading-tight">
                        Kelola Kasir &amp; Stok Sembako Lebih Cepat dengan
                        <span class="text-emerald-400">NaikOmzet</span>
                    </h1>

                    <p class="mt-5 text-slate-300 text-lg leading-relaxed">
                        Sistem Smart Cashier berbasis digital untuk Toko Firman. Mencatat transaksi penjualan secara akurat, memotong stok barang otomatis secara real-time, dan menyajikan laporan omzet harian hingga tahunan.
                    </p>

                    <div class="mt-8 flex flex-wrap gap-4">
                        <Link
                            :href="targetRoute"
                            class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold transition shadow-xl shadow-emerald-500/25"
                        >
                            <span>{{ user ? 'Lanjut ke Aplikasi' : 'Mulai Kasir Sekarang' }}</span>
                            <ArrowRight class="w-5 h-5" />
                        </Link>
                    </div>

                    <div class="mt-10 p-5 rounded-2xl bg-white/5 border border-white/10 backdrop-blur-sm">
                        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-300 mb-3">
                            Akun Demo Pengujian
                        </p>
                        <div class="grid sm:grid-cols-2 gap-4 text-sm">
                            <div class="p-3 rounded-xl bg-slate-900/60 border border-white/10">
                                <div class="font-semibold text-white">Pemilik Toko (Admin)</div>
                                <div class="text-slate-300 text-xs mt-1">Email: <code class="text-emerald-300">admin@naikomzet.com</code></div>
                                <div class="text-slate-300 text-xs">Password: <code class="text-emerald-300">password</code></div>
                            </div>
                            <div class="p-3 rounded-xl bg-slate-900/60 border border-white/10">
                                <div class="font-semibold text-white">Petugas Kasir (POS)</div>
                                <div class="text-slate-300 text-xs mt-1">Email: <code class="text-emerald-300">kasir@naikomzet.com</code></div>
                                <div class="text-slate-300 text-xs">Password: <code class="text-emerald-300">password</code></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div class="p-6 rounded-2xl bg-white/5 border border-white/10">
                        <ShoppingCart class="w-8 h-8 text-emerald-400 mb-4" />
                        <h3 class="font-bold text-lg">Smart Cashier (POS)</h3>
                        <p class="text-sm text-slate-300 mt-2">
                            Pencarian barang cepat, keranjang interaktif, hitung kembalian otomatis, Tunai &amp; QRIS, serta cetak struk.
                        </p>
                    </div>

                    <div class="p-6 rounded-2xl bg-white/5 border border-white/10">
                        <Package class="w-8 h-8 text-amber-400 mb-4" />
                        <h3 class="font-bold text-lg">Pemotongan Stok Otomatis</h3>
                        <p class="text-sm text-slate-300 mt-2">
                            Stok barang langsung berkurang secara atomik saat transaksi selesai, lengkap dengan peringatan stok menipis.
                        </p>
                    </div>

                    <div class="p-6 rounded-2xl bg-white/5 border border-white/10">
                        <BarChart3 class="w-8 h-8 text-indigo-400 mb-4" />
                        <h3 class="font-bold text-lg">Grafik &amp; Laporan Omzet</h3>
                        <p class="text-sm text-slate-300 mt-2">
                            Pantau tren omzet mingguan, bulanan, tahunan, produk terlaris, dan estimasi laba kotor toko.
                        </p>
                    </div>

                    <div class="p-6 rounded-2xl bg-white/5 border border-white/10">
                        <ShieldCheck class="w-8 h-8 text-teal-400 mb-4" />
                        <h3 class="font-bold text-lg">Hak Akses Berbasis Peran</h3>
                        <p class="text-sm text-slate-300 mt-2">
                            Pemisahan menu aman antara Pemilik Toko dan Petugas Kasir sesuai standar operasional UMKM.
                        </p>
                    </div>
                </div>
            </div>

            <footer class="mt-16 pt-8 border-t border-white/10 text-center text-xs text-slate-400">
                Tim Pengembang IF 23 Dx: Faurel Ridho Permana (24312107), Jefry Altaqqiyuddin (24312109), Alfin Triwahyudi (24312135), M. Rizky Arya Seto (24312187), Ferdi Kurniawan (24312108)
            </footer>
        </main>
    </div>
</template>
