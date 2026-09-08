<script setup>
import { ref } from 'vue';
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import CaptchaInput from '@/Components/CaptchaInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    canResetPassword: {
        type: Boolean,
        default: true,
    },
    status: {
        type: String,
        default: '',
    },
    captchaSrc: {
        type: String,
        default: '',
    },
});

const captchaRef = ref(null);

const form = useForm({
    email: '',
    password: '',
    captcha: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => {
            form.reset('password', 'captcha');
            if (captchaRef.value) {
                captchaRef.value.refresh();
            }
        },
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Masuk">
            <meta head-key="description" name="description" content="Masuk ke akun VOCAB Anda untuk melanjutkan progres penguasaan kosakata bahasa Inggris dan pertahankan daily streak Anda." />
            <meta head-key="og:title" property="og:title" content="Masuk — VOCAB" />
        </Head>

        <div class="mb-6 text-center">
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">
                Selamat Datang Kembali! 👋
            </h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1">
                Masuk untuk melanjutkan petualangan katamu
            </p>
        </div>

        <div v-if="status" class="mb-5 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3 text-center text-xs font-medium text-emerald-400">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <!-- Email Field -->
            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                    Alamat Email
                </label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
                        </svg>
                    </div>
                    <input
                        id="email"
                        type="email"
                        v-model="form.email"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="kamu@example.com"
                        class="w-full rounded-xl border border-slate-700 bg-slate-900/90 pl-10 pr-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:border-cyan-500 focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-cyan-500/30 transition-all"
                    />
                </div>
                <InputError class="mt-1.5" :message="form.errors.email" />
            </div>

            <!-- Password Field -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-300">
                        Kata Sandi
                    </label>
                    <Link
                        v-if="canResetPassword"
                        :href="route('password.request')"
                        class="text-xs text-cyan-400 hover:text-cyan-300 transition-colors"
                    >
                        Lupa kata sandi?
                    </Link>
                </div>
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
                        placeholder="••••••••"
                        class="w-full rounded-xl border border-slate-700 bg-slate-900/90 pl-10 pr-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:border-cyan-500 focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-cyan-500/30 transition-all"
                    />
                </div>
                <InputError class="mt-1.5" :message="form.errors.password" />
            </div>

            <!-- Captcha Verification (5 Chars) -->
            <div class="pt-1">
                <CaptchaInput
                    ref="captchaRef"
                    v-model="form.captcha"
                    :initial-src="captchaSrc"
                    :error-message="form.errors.captcha"
                />
            </div>

            <!-- Remember Me -->
            <div class="flex items-center justify-between pt-1">
                <label class="flex items-center cursor-pointer select-none">
                    <Checkbox
                        name="remember"
                        v-model:checked="form.remember"
                        class="rounded border-slate-700 bg-slate-900 text-cyan-500 focus:ring-cyan-500/40"
                    />
                    <span class="ms-2 text-xs text-slate-400">Ingat saya</span>
                </label>
            </div>

            <!-- Submit Button with Gradient & Ambient Glow -->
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
                            {{ form.processing ? 'Memproses...' : 'Masuk Sekarang 🚀' }}
                        </span>
                    </div>
                </button>
            </div>

            <!-- Register Link -->
            <div class="pt-3 text-center border-t border-slate-800/80">
                <p class="text-xs text-slate-400">
                    Belum punya akun?
                    <Link
                        :href="route('register')"
                        class="font-semibold text-cyan-400 hover:text-cyan-300 transition-colors ml-1"
                    >
                        Daftar Akun Baru
                    </Link>
                </p>
            </div>
        </form>
    </GuestLayout>
</template>
