<script setup>
import { ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Plus, Search, Pencil, Trash2, PackagePlus, X } from 'lucide-vue-next';

const props = defineProps({
    products: Array,
    categories: Array,
    filters: Object,
});

const search = ref(props.filters?.search || '');
const categoryId = ref(props.filters?.category_id || '');
const lowStock = ref(Boolean(props.filters?.low_stock));

const applyFilters = () => {
    router.get(
        route('products.index'),
        {
            search: search.value || undefined,
            category_id: categoryId.value || undefined,
            low_stock: lowStock.value ? 1 : undefined,
        },
        { preserveState: true, replace: true }
    );
};

watch([categoryId, lowStock], applyFilters);

const showModal = ref(false);
const editingProduct = ref(null);

const form = useForm({
    category_id: '',
    sku: '',
    name: '',
    unit: 'pcs',
    cost_price: 0,
    selling_price: 0,
    stock: 0,
    min_stock: 5,
    is_active: true,
});

const openCreate = () => {
    editingProduct.value = null;
    form.reset();
    form.category_id = props.categories[0]?.id || '';
    form.unit = 'pcs';
    form.min_stock = 5;
    form.is_active = true;
    showModal.value = true;
};

const openEdit = (product) => {
    editingProduct.value = product;
    form.category_id = product.category_id;
    form.sku = product.sku;
    form.name = product.name;
    form.unit = product.unit;
    form.cost_price = product.cost_price;
    form.selling_price = product.selling_price;
    form.stock = product.stock;
    form.min_stock = product.min_stock;
    form.is_active = Boolean(product.is_active);
    showModal.value = true;
};

const submitForm = () => {
    if (editingProduct.value) {
        form.put(route('products.update', editingProduct.value.id), {
            onSuccess: () => (showModal.value = false),
        });
    } else {
        form.post(route('products.store'), {
            onSuccess: () => (showModal.value = false),
        });
    }
};

const stockModalProduct = ref(null);
const stockForm = useForm({ addition: 10 });

const openStockModal = (product) => {
    stockModalProduct.value = product;
    stockForm.addition = 10;
};

const submitStock = () => {
    stockForm.post(route('products.adjust-stock', stockModalProduct.value.id), {
        onSuccess: () => (stockModalProduct.value = null),
    });
};

const deleteProduct = (product) => {
    if (confirm(`Nonaktifkan atau hapus produk "${product.name}"?`)) {
        router.delete(route('products.destroy', product.id));
    }
};

const formatRupiah = (val) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val || 0);
</script>

<template>
    <Head title="Produk & Stok" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Pengelolaan Produk &amp; Stok</h1>
                    <p class="text-sm text-slate-500">Katalog barang sembako Toko Firman</p>
                </div>
                <button
                    @click="openCreate"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm"
                >
                    <Plus class="w-4 h-4" />
                    <span>Tambah Produk</span>
                </button>
            </div>

            <!-- Filters -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-col md:flex-row gap-3 md:items-center">
                <form @submit.prevent="applyFilters" class="relative flex-1 flex gap-2">
                    <div class="relative flex-1">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari nama produk atau SKU..."
                            class="w-full pl-10 pr-4 py-2 rounded-xl border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        />
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-medium">
                        Cari
                    </button>
                </form>

                <select
                    v-model="categoryId"
                    class="rounded-xl border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                >
                    <option value="">Semua Kategori</option>
                    <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                </select>

                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer select-none">
                    <input
                        v-model="lowStock"
                        type="checkbox"
                        class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                    />
                    <span>Hanya Stok Menipis</span>
                </label>
            </div>

            <!-- Table -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">SKU / Produk</th>
                                <th class="px-5 py-3.5">Kategori</th>
                                <th class="px-5 py-3.5 text-right">Harga Modal</th>
                                <th class="px-5 py-3.5 text-right">Harga Jual</th>
                                <th class="px-5 py-3.5 text-center">Stok</th>
                                <th class="px-5 py-3.5 text-center">Status</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="product in products" :key="product.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-900">{{ product.name }}</div>
                                    <div class="text-xs text-slate-400">{{ product.sku }} • Satuan: {{ product.unit }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600">{{ product.category?.name }}</td>
                                <td class="px-5 py-3.5 text-right text-slate-600">{{ formatRupiah(product.cost_price) }}</td>
                                <td class="px-5 py-3.5 text-right font-semibold text-slate-900">{{ formatRupiah(product.selling_price) }}</td>
                                <td class="px-5 py-3.5 text-center font-semibold">
                                    {{ product.stock }} {{ product.unit }}
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <span
                                        v-if="!product.is_active"
                                        class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500"
                                    >
                                        Nonaktif
                                    </span>
                                    <span
                                        v-else-if="product.stock === 0"
                                        class="px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700"
                                    >
                                        Habis
                                    </span>
                                    <span
                                        v-else-if="product.stock <= product.min_stock"
                                        class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700"
                                    >
                                        Menipis
                                    </span>
                                    <span
                                        v-else
                                        class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700"
                                    >
                                        Aman
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            @click="openStockModal(product)"
                                            title="Tambah Stok"
                                            class="p-2 rounded-lg text-emerald-600 hover:bg-emerald-50"
                                        >
                                            <PackagePlus class="w-4 h-4" />
                                        </button>
                                        <button
                                            @click="openEdit(product)"
                                            title="Ubah Produk"
                                            class="p-2 rounded-lg text-slate-600 hover:bg-slate-100"
                                        >
                                            <Pencil class="w-4 h-4" />
                                        </button>
                                        <button
                                            @click="deleteProduct(product)"
                                            title="Nonaktifkan / Hapus"
                                            class="p-2 rounded-lg text-red-600 hover:bg-red-50"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="products.length === 0">
                                <td colspan="7" class="px-5 py-10 text-center text-slate-400">
                                    Tidak ada produk yang cocok.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Create/Edit Modal -->
        <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold text-slate-900">
                        {{ editingProduct ? 'Ubah Produk' : 'Tambah Produk Baru' }}
                    </h2>
                    <button @click="showModal = false" class="text-slate-400 hover:text-slate-600">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitForm" class="space-y-4 text-sm">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">SKU</label>
                            <input v-model="form.sku" type="text" required class="w-full rounded-xl border-slate-300 text-sm" />
                            <p v-if="form.errors.sku" class="text-xs text-red-600 mt-1">{{ form.errors.sku }}</p>
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Kategori</label>
                            <select v-model="form.category_id" required class="w-full rounded-xl border-slate-300 text-sm">
                                <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Nama Produk</label>
                        <input v-model="form.name" type="text" required class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Satuan</label>
                            <input v-model="form.unit" type="text" required placeholder="kg / pcs / bks" class="w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Harga Modal</label>
                            <input v-model.number="form.cost_price" type="number" min="0" required class="w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Harga Jual</label>
                            <input v-model.number="form.selling_price" type="number" min="1" required class="w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Stok Saat Ini</label>
                            <input v-model.number="form.stock" type="number" min="0" required class="w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Batas Minimum Stok</label>
                            <input v-model.number="form.min_stock" type="number" min="0" required class="w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                    </div>

                    <div v-if="editingProduct" class="flex items-center gap-2">
                        <input v-model="form.is_active" type="checkbox" id="is_active" class="rounded border-slate-300 text-emerald-600" />
                        <label for="is_active" class="text-slate-700">Produk Aktif Dijual</label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-700 font-medium">
                            Batal
                        </button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-semibold hover:bg-emerald-700">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Add Stock Modal -->
        <div v-if="stockModalProduct" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl space-y-4">
                <h2 class="text-lg font-bold text-slate-900">Tambah Stok Masuk</h2>
                <p class="text-sm text-slate-600">
                    {{ stockModalProduct.name }} (Stok saat ini: {{ stockModalProduct.stock }} {{ stockModalProduct.unit }})
                </p>
                <form @submit.prevent="submitStock" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jumlah Penambahan</label>
                        <input v-model.number="stockForm.addition" type="number" min="1" required class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="stockModalProduct = null" class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium">
                            Batal
                        </button>
                        <button type="submit" :disabled="stockForm.processing" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold">
                            Tambah Stok
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
