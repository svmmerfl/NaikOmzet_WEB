<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Store, LogIn } from 'lucide-vue-next';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};

const demoLogin = (email) => {
    form.email = email;
    form.password = 'password';
    submit();
};
</script>

<template>
    <Head title="Masuk" />

    <div class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
        <div class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-200 p-8">
            <div class="flex flex-col items-center text-center mb-8">
                <Link href="/" class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center text-white shadow-md mb-3">
                    <Store class="w-6 h-6" />
                </Link>
                <h1 class="text-2xl font-bold text-slate-900">Masuk ke NaikOmzet</h1>
                <p class="text-sm text-slate-500 mt-1">Smart Cashier — Toko Firman</p>
            </div>

            <form @submit.prevent="submit" class="space-y-5">
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        autofocus
                        placeholder="nama@naikomzet.com"
                        class="w-full rounded-xl border-slate-300 focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                    />
                    <p v-if="form.errors.email" class="mt-1.5 text-xs text-red-600">
                        {{ form.errors.email }}
                    </p>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Kata Sandi</label>
                    <input
                        id="password"
                        v-model="form.password"
                        type="password"
                        required
                        placeholder="••••••••"
                        class="w-full rounded-xl border-slate-300 focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                    />
                    <p v-if="form.errors.password" class="mt-1.5 text-xs text-red-600">
                        {{ form.errors.password }}
                    </p>
                </div>

                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-600">
                        <input
                            v-model="form.remember"
                            type="checkbox"
                            class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                        />
                        <span>Ingat saya</span>
                    </label>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm transition disabled:opacity-50"
                >
                    <LogIn class="w-4 h-4" />
                    <span>{{ form.processing ? 'Memproses...' : 'Masuk' }}</span>
                </button>
            </form>

            <div class="mt-6 pt-6 border-t border-slate-200">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 text-center mb-3">
                    1-Click Demo Login
                </p>
                <div class="grid grid-cols-2 gap-3">
                    <button
                        type="button"
                        @click="demoLogin('admin@naikomzet.com')"
                        class="py-2 px-3 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-semibold transition"
                    >
                        Pemilik (Admin)
                    </button>
                    <button
                        type="button"
                        @click="demoLogin('kasir@naikomzet.com')"
                        class="py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition"
                    >
                        Petugas Kasir
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
