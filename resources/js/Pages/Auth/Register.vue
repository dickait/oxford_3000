<script setup>
import { ref } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import CaptchaInput from '@/Components/CaptchaInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    captchaSrc: {
        type: String,
        default: '',
    },
    securityQuestions: {
        type: Array,
        default: () => [],
    },
});

const captchaRef = ref(null);

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    security_question: props.securityQuestions[0] || '',
    security_answer: '',
    captcha: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => {
            form.reset('password', 'password_confirmation', 'captcha');
            if (captchaRef.value) {
                captchaRef.value.refresh();
            }
        },
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Daftar Akun Baru">
            <meta head-key="description" name="description" content="Daftar akun VOCAB gratis sekarang. Kuasai ribuan kosakata bahasa Inggris level A1–C2 melalui metode gamifikasi dan Spaced Repetition." />
            <meta head-key="og:title" property="og:title" content="Daftar Akun Baru — VOCAB" />
        </Head>

        <div class="mb-6 text-center">
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">
                Mulai Petualanganmu ✨
            </h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1">
                Kuasai ribuan kosakata bahasa Inggris dengan cara interaktif
            </p>
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <!-- Full Name Field -->
            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                    Nama Lengkap
                </label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <input
                        id="name"
                        type="text"
                        v-model="form.name"
                        required
                        autofocus
                        autocomplete="name"
                        placeholder="Nama kamu"
                        class="w-full rounded-xl border border-slate-700 bg-slate-900/90 pl-10 pr-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:border-cyan-500 focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-cyan-500/30 transition-all"
                    />
                </div>
                <InputError class="mt-1.5" :message="form.errors.name" />
            </div>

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
                        autocomplete="username"
                        placeholder="kamu@example.com"
                        class="w-full rounded-xl border border-slate-700 bg-slate-900/90 pl-10 pr-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:border-cyan-500 focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-cyan-500/30 transition-all"
                    />
                </div>
                <InputError class="mt-1.5" :message="form.errors.email" />
            </div>

            <!-- Password & Confirmation Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <!-- Password Field -->
                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Kata Sandi
                    </label>
                    <input
                        id="password"
                        type="password"
                        v-model="form.password"
                        required
                        autocomplete="new-password"
                        placeholder="Min. 8 karakter"
                        class="w-full rounded-xl border border-slate-700 bg-slate-900/90 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:border-cyan-500 focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-cyan-500/30 transition-all"
                    />
                    <InputError class="mt-1.5" :message="form.errors.password" />
                </div>

                <!-- Confirm Password Field -->
                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Konfirmasi
                    </label>
                    <input
                        id="password_confirmation"
                        type="password"
                        v-model="form.password_confirmation"
                        required
                        autocomplete="new-password"
                        placeholder="Ulangi sandi"
                        class="w-full rounded-xl border border-slate-700 bg-slate-900/90 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:border-cyan-500 focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-cyan-500/30 transition-all"
                    />
                    <InputError class="mt-1.5" :message="form.errors.password_confirmation" />
                </div>
            </div>

            <!-- Security Question Section -->
            <div class="rounded-xl border border-indigo-500/20 bg-indigo-950/20 p-3.5 space-y-3">
                <div class="flex items-center space-x-2">
                    <span class="text-sm">🛡️</span>
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-300">
                            Pertanyaan Kunci Pemulihan
                        </h4>
                        <p class="text-[11px] text-slate-400">
                            Digunakan untuk mereset kata sandi jika kamu lupa.
                        </p>
                    </div>
                </div>

                <!-- Select Question -->
                <div>
                    <label for="security_question" class="block text-[11px] font-semibold text-slate-300 mb-1">
                        Pilih Pertanyaan:
                    </label>
                    <select
                        id="security_question"
                        v-model="form.security_question"
                        required
                        class="w-full rounded-xl border border-slate-700 bg-slate-900/95 px-3 py-2.5 text-xs text-white focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 transition-all cursor-pointer"
                    >
                        <option v-for="q in securityQuestions" :key="q" :value="q">
                            {{ q }}
                        </option>
                    </select>
                    <InputError class="mt-1.5" :message="form.errors.security_question" />
                </div>

                <!-- Answer Input -->
                <div>
                    <label for="security_answer" class="block text-[11px] font-semibold text-slate-300 mb-1">
                        Jawaban Pertanyaan Kunci:
                    </label>
                    <input
                        id="security_answer"
                        type="text"
                        v-model="form.security_answer"
                        required
                        placeholder="Contoh: Milo / Bandung / Kucing"
                        class="w-full rounded-xl border border-slate-700 bg-slate-900/90 px-3.5 py-2 text-xs text-white placeholder:text-slate-500 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 transition-all"
                    />
                    <p class="text-[10px] text-slate-400 mt-1">
                        💡 Catatan: Jawaban tidak membedakan huruf besar maupun kecil.
                    </p>
                    <InputError class="mt-1.5" :message="form.errors.security_answer" />
                </div>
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
                            {{ form.processing ? 'Membuat Akun...' : 'Daftar Sekarang ✨' }}
                        </span>
                    </div>
                </button>
            </div>

            <!-- Login Link -->
            <div class="pt-3 text-center border-t border-slate-800/80">
                <p class="text-xs text-slate-400">
                    Sudah punya akun?
                    <Link
                        :href="route('login')"
                        class="font-semibold text-cyan-400 hover:text-cyan-300 transition-colors ml-1"
                    >
                        Masuk di Sini
                    </Link>
                </p>
            </div>
        </form>
    </GuestLayout>
</template>
