<script setup>
import { computed, ref, watch } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Search, Plus, Minus, Trash2, ShoppingBag, Printer, CheckCircle2, X } from 'lucide-vue-next';

const props = defineProps({
    products: Array,
    categories: Array,
});

const page = usePage();
const search = ref('');
const selectedCategory = ref('');
const cart = ref([]);
const customerName = ref('');
const paymentMethod = ref('tunai');
const paidAmount = ref(0);
const showReceiptModal = ref(false);
const activeReceipt = ref(null);

watch(
    () => page.props.flash?.receipt,
    (receipt) => {
        if (receipt) {
            activeReceipt.value = receipt;
            showReceiptModal.value = true;
            cart.value = [];
            customerName.value = '';
            paidAmount.value = 0;
        }
    },
    { immediate: true }
);

const filteredProducts = computed(() => {
    return props.products.filter((p) => {
        const matchSearch =
            search.value === '' ||
            p.name.toLowerCase().includes(search.value.toLowerCase()) ||
            p.sku.toLowerCase().includes(search.value.toLowerCase());
        const matchCategory =
            selectedCategory.value === '' || Number(p.category_id) === Number(selectedCategory.value);
        return matchSearch && matchCategory;
    });
});

const totalAmount = computed(() =>
    cart.value.reduce((sum, item) => sum + item.selling_price * item.quantity, 0)
);

const changeAmount = computed(() => {
    if (paymentMethod.value === 'qris') return 0;
    return Math.max(0, Number(paidAmount.value || 0) - totalAmount.value);
});

const formatRupiah = (val) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val || 0);

const addToCart = (product) => {
    if (product.stock <= 0) return;
    const existing = cart.value.find((item) => item.id === product.id);
    if (existing) {
        if (existing.quantity < product.stock) {
            existing.quantity += 1;
        }
    } else {
        cart.value.push({
            id: product.id,
            name: product.name,
            unit: product.unit,
            selling_price: product.selling_price,
            stock: product.stock,
            quantity: 1,
        });
    }
};

const updateQty = (item, delta) => {
    const next = item.quantity + delta;
    if (next <= 0) {
        cart.value = cart.value.filter((i) => i.id !== item.id);
    } else if (next <= item.stock) {
        item.quantity = next;
    }
};

const removeFromCart = (id) => {
    cart.value = cart.value.filter((i) => i.id !== id);
};

const addCashPreset = (amount) => {
    paidAmount.value = Number(paidAmount.value || 0) + amount;
};

const setExactCash = () => {
    paidAmount.value = totalAmount.value;
};

const form = useForm({
    customer_name: '',
    payment_method: 'tunai',
    paid_amount: 0,
    items: [],
});

const submitTransaction = () => {
    if (cart.value.length === 0) return;
    form.customer_name = customerName.value;
    form.payment_method = paymentMethod.value;
    form.paid_amount = paymentMethod.value === 'qris' ? totalAmount.value : Number(paidAmount.value || 0);
    form.items = cart.value.map((i) => ({
        product_id: i.id,
        quantity: i.quantity,
    }));

    form.post(route('pos.store'), {
        preserveScroll: true,
    });
};

const printReceipt = () => {
    window.print();
};
</script>

<template>
    <Head title="Kasir (POS)" />

    <AuthenticatedLayout>
        <div class="no-print grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Left: Product Catalog -->
            <div class="lg:col-span-7 xl:col-span-8 space-y-4">
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
                    <div class="flex flex-col sm:flex-row gap-3">
                        <div class="relative flex-1">
                            <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Cari nama sembako atau SKU..."
                                class="w-full pl-10 pr-4 py-2.5 rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                            />
                        </div>
                        <select
                            v-model="selectedCategory"
                            class="rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                        >
                            <option value="">Semua Kategori</option>
                            <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                {{ cat.name }}
                            </option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3">
                    <button
                        v-for="product in filteredProducts"
                        :key="product.id"
                        type="button"
                        @click="addToCart(product)"
                        :disabled="product.stock <= 0"
                        :class="[
                            'text-left bg-white rounded-2xl border p-4 transition flex flex-col justify-between',
                            product.stock <= 0
                                ? 'border-slate-200 opacity-50 cursor-not-allowed'
                                : 'border-slate-200 hover:border-emerald-500 hover:shadow-md cursor-pointer',
                        ]"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-1 mb-1.5">
                                <span class="text-[11px] font-medium text-slate-400">{{ product.sku }}</span>
                                <span
                                    :class="[
                                        'text-[11px] font-bold px-2 py-0.5 rounded-full',
                                        product.stock === 0
                                            ? 'bg-red-100 text-red-700'
                                            : product.stock <= product.min_stock
                                              ? 'bg-amber-100 text-amber-700'
                                              : 'bg-emerald-50 text-emerald-700',
                                    ]"
                                >
                                    Stok: {{ product.stock }}
                                </span>
                            </div>
                            <h3 class="font-semibold text-sm text-slate-900 line-clamp-2">
                                {{ product.name }}
                            </h3>
                        </div>
                        <div class="mt-3 pt-2 border-t border-slate-100 flex items-baseline justify-between">
                            <span class="font-bold text-emerald-600 text-sm">
                                {{ formatRupiah(product.selling_price) }}
                            </span>
                            <span class="text-xs text-slate-400">/{{ product.unit }}</span>
                        </div>
                    </button>
                </div>

                <div v-if="filteredProducts.length === 0" class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-400">
                    Produk tidak ditemukan.
                </div>
            </div>

            <!-- Right: Cart & Payment -->
            <div class="lg:col-span-5 xl:col-span-4">
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm sticky top-20 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2">
                            <ShoppingBag class="w-5 h-5 text-emerald-600" />
                            <h2 class="font-bold text-slate-900">Keranjang Belanja</h2>
                        </div>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700">
                            {{ cart.length }} item
                        </span>
                    </div>

                    <div v-if="form.errors.items || form.errors.paid_amount" class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700">
                        {{ form.errors.items || form.errors.paid_amount }}
                    </div>

                    <div v-if="cart.length > 0" class="max-h-64 overflow-y-auto divide-y divide-slate-100 pr-1">
                        <div v-for="item in cart" :key="item.id" class="py-3 flex items-center justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <div class="font-medium text-sm text-slate-800 truncate">{{ item.name }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ formatRupiah(item.selling_price) }} × {{ item.quantity }} {{ item.unit }}
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="updateQty(item, -1)"
                                    class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-700"
                                >
                                    <Minus class="w-3.5 h-3.5" />
                                </button>
                                <span class="w-7 text-center text-sm font-semibold">{{ item.quantity }}</span>
                                <button
                                    type="button"
                                    @click="updateQty(item, 1)"
                                    :disabled="item.quantity >= item.stock"
                                    class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-700 disabled:opacity-40"
                                >
                                    <Plus class="w-3.5 h-3.5" />
                                </button>
                                <button
                                    type="button"
                                    @click="removeFromCart(item.id)"
                                    class="w-7 h-7 rounded-lg text-red-500 hover:bg-red-50 flex items-center justify-center ml-1"
                                >
                                    <Trash2 class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>
                    <div v-else class="py-10 text-center text-sm text-slate-400">
                        Pilih produk di sebelah kiri untuk memulai transaksi.
                    </div>

                    <div class="border-t border-slate-200 pt-4 space-y-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Nama Pelanggan (Opsional)</label>
                            <input
                                v-model="customerName"
                                type="text"
                                placeholder="Pelanggan Umum"
                                class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Metode Pembayaran</label>
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    @click="paymentMethod = 'tunai'"
                                    :class="paymentMethod === 'tunai' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-700 border-slate-200'"
                                    class="py-2 rounded-xl border text-sm font-semibold transition"
                                >
                                    Tunai
                                </button>
                                <button
                                    type="button"
                                    @click="paymentMethod = 'qris'"
                                    :class="paymentMethod === 'qris' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-700 border-slate-200'"
                                    class="py-2 rounded-xl border text-sm font-semibold transition"
                                >
                                    QRIS
                                </button>
                            </div>
                        </div>

                        <div v-if="paymentMethod === 'tunai'" class="space-y-2">
                            <label class="block text-xs font-medium text-slate-600">Nominal Uang Diterima</label>
                            <input
                                v-model.number="paidAmount"
                                type="number"
                                min="0"
                                class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 text-sm font-semibold"
                            />
                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    type="button"
                                    @click="setExactCash"
                                    class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-semibold hover:bg-emerald-100"
                                >
                                    Uang Pas
                                </button>
                                <button
                                    v-for="nominal in [10000, 20000, 50000, 100000]"
                                    :key="nominal"
                                    type="button"
                                    @click="addCashPreset(nominal)"
                                    class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold hover:bg-slate-200"
                                >
                                    +{{ nominal / 1000 }}rb
                                </button>
                            </div>
                        </div>

                        <div class="rounded-xl bg-slate-50 p-3.5 space-y-1.5 text-sm">
                            <div class="flex justify-between font-bold text-slate-900 text-base">
                                <span>Total Tagihan</span>
                                <span class="text-emerald-600">{{ formatRupiah(totalAmount) }}</span>
                            </div>
                            <div v-if="paymentMethod === 'tunai'" class="flex justify-between text-xs text-slate-600">
                                <span>Kembalian</span>
                                <span class="font-semibold">{{ formatRupiah(changeAmount) }}</span>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="submitTransaction"
                            :disabled="cart.length === 0 || form.processing || (paymentMethod === 'tunai' && paidAmount < totalAmount)"
                            class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition disabled:opacity-50"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan & Selesaikan Transaksi' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Receipt Modal -->
        <div
            v-if="showReceiptModal && activeReceipt"
            class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4"
        >
            <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl space-y-4">
                <div class="no-print flex items-center justify-between">
                    <div class="flex items-center gap-2 text-emerald-600 font-bold">
                        <CheckCircle2 class="w-5 h-5" />
                        <span>Transaksi Berhasil</span>
                    </div>
                    <button @click="showReceiptModal = false" class="text-slate-400 hover:text-slate-600">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <div class="border border-dashed border-slate-300 rounded-xl p-4 text-xs font-mono space-y-2">
                    <div class="text-center border-b border-dashed border-slate-300 pb-2">
                        <div class="font-bold text-sm">TOKO FIRMAN - NAIKOMZET</div>
                        <div>Labuhan Ratu, Kedaton, Bandar Lampung</div>
                        <div class="mt-1">{{ activeReceipt.invoice_number }}</div>
                    </div>
                    <div class="space-y-1 border-b border-dashed border-slate-300 pb-2">
                        <div v-for="item in activeReceipt.items" :key="item.id" class="flex justify-between">
                            <span>{{ item.product?.name }} ({{ item.quantity }}x)</span>
                            <span>{{ formatRupiah(item.subtotal) }}</span>
                        </div>
                    </div>
                    <div class="space-y-1">
                        <div class="flex justify-between font-bold">
                            <span>TOTAL</span>
                            <span>{{ formatRupiah(activeReceipt.total_amount) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>BAYAR ({{ activeReceipt.payment_method.toUpperCase() }})</span>
                            <span>{{ formatRupiah(activeReceipt.paid_amount) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>KEMBALI</span>
                            <span>{{ formatRupiah(activeReceipt.change_amount) }}</span>
                        </div>
                    </div>
                </div>

                <div class="no-print flex gap-2">
                    <button
                        type="button"
                        @click="printReceipt"
                        class="flex-1 inline-flex items-center justify-center gap-2 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800"
                    >
                        <Printer class="w-4 h-4" />
                        <span>Cetak Struk</span>
                    </button>
                    <button
                        type="button"
                        @click="showReceiptModal = false"
                        class="flex-1 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700"
                    >
                        Transaksi Baru
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
