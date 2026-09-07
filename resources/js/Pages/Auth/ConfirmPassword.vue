<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    password: '',
});

const submit = () => {
    form.post(route('password.confirm'), {
        onFinish: () => form.reset(),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Konfirmasi Kata Sandi" />

        <div class="mb-6 text-center">
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">
                Konfirmasi Akses 🔒
            </h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1">
                Ini adalah area yang aman. Silakan masukkan kata sandi kamu sebelum melanjutkan.
            </p>
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                    Kata Sandi
                </label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </div>
                    <input
                        id="password"
                        type="password"
                        v-model="form.password"
                        required
                        autocomplete="current-password"
                        autofocus
                        placeholder="••••••••"
                        class="w-full rounded-xl border border-slate-700 bg-slate-900/90 pl-10 pr-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:border-cyan-500 focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-cyan-500/30 transition-all"
                    />
                </div>
                <InputError class="mt-1.5" :message="form.errors.password" />
            </div>

            <div class="pt-2">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="relative w-full overflow-hidden rounded-xl bg-gradient-to-r from-cyan-500 via-indigo-500 to-rose-500 p-px font-semibold text-white shadow-lg shadow-indigo-500/25 transition-all duration-300 hover:shadow-cyan-500/30 hover:scale-[1.01] active:scale-[0.99] disabled:opacity-60 disabled:pointer-events-none group"
                >
                    <div class="flex items-center justify-center space-x-2 rounded-xl bg-slate-950/20 px-4 py-3 group-hover:bg-transparent transition-colors">
                        <svg
                            v-if="form.processing"
                            class="h-4 w-4 animate-spin text-white"
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                        >
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span class="text-sm font-bold tracking-wide">
                            {{ form.processing ? 'Memproses...' : 'Konfirmasi Kata Sandi' }}
                        </span>
                    </div>
                </button>
            </div>
        </form>
    </GuestLayout>
</template>
