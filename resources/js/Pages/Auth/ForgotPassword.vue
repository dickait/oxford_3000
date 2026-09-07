<script setup>
import { ref } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import CaptchaInput from '@/Components/CaptchaInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    status: {
        type: String,
        default: '',
    },
    captchaSrc: {
        type: String,
        default: '',
    },
});

const currentStep = ref(1); // 1: Find Account, 2: Answer Question, 3: New Password
const isLoading = ref(false);
const captchaRef = ref(null);

const foundEmail = ref('');
const securityQuestion = ref('');
const resetToken = ref('');

// Step 1 Form
const email = ref('');
const captcha = ref('');
const step1Error = ref('');

// Step 2 Form
const securityAnswer = ref('');
const step2Error = ref('');

// Step 3 Form (Inertia useForm)
const resetForm = useForm({
    token: '',
    password: '',
    password_confirmation: '',
});

// Step 1: Submit email + captcha to find account
const handleFindAccount = async () => {
    step1Error.value = '';
    isLoading.value = true;

    try {
        const response = await fetch(route('password.find'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                email: email.value,
                captcha: captcha.value,
            }),
        });

        const data = await response.json();

        if (!response.ok) {
            step1Error.value = data.message || data.errors?.email?.[0] || data.errors?.captcha?.[0] || 'Gagal menemukan akun.';
            if (captchaRef.value) {
                captchaRef.value.refresh();
                captcha.value = '';
            }
            return;
        }

        foundEmail.value = email.value;
        securityQuestion.value = data.question;
        currentStep.value = 2;
    } catch {
        step1Error.value = 'Terjadi kesalahan jaringan. Silakan coba beberapa saat lagi.';
    } finally {
        isLoading.value = false;
    }
};

// Step 2: Verify security answer
const handleVerifyAnswer = async () => {
    step2Error.value = '';
    isLoading.value = true;

    try {
        const response = await fetch(route('password.verify_answer'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                email: foundEmail.value,
                security_answer: securityAnswer.value,
            }),
        });

        const data = await response.json();

        if (!response.ok) {
            step2Error.value = data.message || data.errors?.security_answer?.[0] || 'Jawaban pertanyaan keamanan salah.';
            return;
        }

        resetToken.value = data.token;
        resetForm.token = data.token;
        currentStep.value = 3;
    } catch {
        step2Error.value = 'Terjadi kesalahan jaringan. Silakan coba lagi.';
    } finally {
        isLoading.value = false;
    }
};

// Step 3: Submit new password
const handleResetPassword = () => {
    resetForm.post(route('password.reset_question'), {
        onFinish: () => resetForm.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Pemulihan Kata Sandi" />

        <!-- Header Title -->
        <div class="mb-6 text-center">
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">
                Pemulihan Kata Sandi 🔑
            </h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1">
                Pulihkan akses akunmu melalui Pertanyaan Kunci Keamanan
            </p>
        </div>

        <!-- Step Indicator Wizard -->
        <div class="mb-6 flex items-center justify-between px-2">
            <!-- Step 1 Dot -->
            <div class="flex items-center space-x-2">
                <div
                    class="flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold transition-all"
                    :class="currentStep >= 1 ? 'bg-cyan-500 text-slate-950 shadow-md shadow-cyan-500/30 font-black' : 'bg-slate-800 text-slate-400'"
                >
                    1
                </div>
                <span class="text-[11px] font-semibold hidden sm:inline" :class="currentStep === 1 ? 'text-cyan-400' : 'text-slate-400'">
                    Cari Akun
                </span>
            </div>

            <div class="h-0.5 flex-1 mx-2 bg-slate-800 transition-colors" :class="{ 'bg-cyan-500/50': currentStep >= 2 }"></div>

            <!-- Step 2 Dot -->
            <div class="flex items-center space-x-2">
                <div
                    class="flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold transition-all"
                    :class="currentStep >= 2 ? 'bg-purple-500 text-white shadow-md shadow-purple-500/30 font-black' : 'bg-slate-800 text-slate-400'"
                >
                    2
                </div>
                <span class="text-[11px] font-semibold hidden sm:inline" :class="currentStep === 2 ? 'text-purple-300' : 'text-slate-400'">
                    Pertanyaan Kunci
                </span>
            </div>

            <div class="h-0.5 flex-1 mx-2 bg-slate-800 transition-colors" :class="{ 'bg-purple-500/50': currentStep >= 3 }"></div>

            <!-- Step 3 Dot -->
            <div class="flex items-center space-x-2">
                <div
                    class="flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold transition-all"
                    :class="currentStep === 3 ? 'bg-rose-500 text-white shadow-md shadow-rose-500/30 font-black' : 'bg-slate-800 text-slate-400'"
                >
                    3
                </div>
                <span class="text-[11px] font-semibold hidden sm:inline" :class="currentStep === 3 ? 'text-rose-400' : 'text-slate-400'">
                    Sandi Baru
                </span>
            </div>
        </div>

        <!-- ==================== STEP 1: CARI AKUN ==================== -->
        <div v-if="currentStep === 1" class="space-y-4">
            <div v-if="step1Error" class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-3 text-xs font-medium text-rose-400">
                {{ step1Error }}
            </div>

            <form @submit.prevent="handleFindAccount" class="space-y-4">
                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Alamat Email Akun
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
                            v-model="email"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="kamu@example.com"
                            class="w-full rounded-xl border border-slate-700 bg-slate-900/90 pl-10 pr-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:border-cyan-500 focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-cyan-500/30 transition-all"
                        />
                    </div>
                </div>

                <!-- Captcha Verification (5 Chars) -->
                <div class="pt-1">
                    <CaptchaInput
                        ref="captchaRef"
                        v-model="captcha"
                        :initial-src="captchaSrc"
                    />
                </div>

                <!-- Action Button -->
                <div class="pt-2">
                    <button
                        type="submit"
                        :disabled="isLoading || !email || !captcha"
                        class="relative w-full overflow-hidden rounded-xl bg-gradient-to-r from-cyan-500 via-indigo-500 to-purple-600 p-px font-semibold text-white shadow-lg shadow-cyan-500/20 transition-all duration-300 hover:shadow-cyan-500/30 hover:scale-[1.01] active:scale-[0.99] disabled:opacity-60 disabled:pointer-events-none group"
                    >
                        <div class="flex items-center justify-center space-x-2 rounded-xl bg-slate-950/20 px-4 py-3 group-hover:bg-transparent transition-colors">
                            <svg
                                v-if="isLoading"
                                class="h-4 w-4 animate-spin text-white"
                                xmlns="http://www.w3.org/2000/svg"
                                fill="none"
                                viewBox="0 0 24 24"
                            >
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span class="text-sm font-bold tracking-wide">
                                {{ isLoading ? 'Mencari Akun...' : 'Lanjut ke Verifikasi →' }}
                            </span>
                        </div>
                    </button>
                </div>
            </form>
        </div>

        <!-- ==================== STEP 2: JAWAB PERTANYAAN KUNCI ==================== -->
        <div v-else-if="currentStep === 2" class="space-y-4">
            <!-- Account Badge -->
            <div class="flex items-center justify-between rounded-xl border border-slate-800 bg-slate-950/60 p-2.5">
                <div class="flex items-center space-x-2 truncate">
                    <span class="text-xs">👤</span>
                    <span class="text-xs text-slate-300 truncate font-mono">{{ foundEmail }}</span>
                </div>
                <button
                    type="button"
                    @click="currentStep = 1"
                    class="text-[11px] text-cyan-400 hover:text-cyan-300 shrink-0 font-medium ml-2"
                >
                    Ganti
                </button>
            </div>

            <div v-if="step2Error" class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-3 text-xs font-medium text-rose-400">
                {{ step2Error }}
            </div>

            <!-- Question Card -->
            <div class="rounded-2xl border border-purple-500/30 bg-purple-950/20 p-4 space-y-2">
                <div class="flex items-center space-x-2">
                    <span class="text-base">🛡️</span>
                    <span class="text-xs font-bold uppercase tracking-wider text-purple-300">
                        Pertanyaan Kunci Anda:
                    </span>
                </div>
                <p class="text-sm font-semibold text-white pl-6">
                    "{{ securityQuestion }}"
                </p>
            </div>

            <form @submit.prevent="handleVerifyAnswer" class="space-y-4">
                <div>
                    <label for="securityAnswer" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Jawaban Anda
                    </label>
                    <input
                        id="securityAnswer"
                        type="text"
                        v-model="securityAnswer"
                        required
                        autofocus
                        placeholder="Ketikkan jawaban Anda di sini"
                        class="w-full rounded-xl border border-slate-700 bg-slate-900/90 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:border-purple-400 focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-purple-500/30 transition-all"
                    />
                    <p class="text-[10px] text-slate-400 mt-1">
                        💡 Catatan: Jawaban tidak membedakan huruf besar maupun kecil.
                    </p>
                </div>

                <!-- Action Button -->
                <div class="pt-2">
                    <button
                        type="submit"
                        :disabled="isLoading || !securityAnswer"
                        class="relative w-full overflow-hidden rounded-xl bg-gradient-to-r from-purple-500 via-indigo-500 to-pink-500 p-px font-semibold text-white shadow-lg shadow-purple-500/20 transition-all duration-300 hover:shadow-purple-500/30 hover:scale-[1.01] active:scale-[0.99] disabled:opacity-60 disabled:pointer-events-none group"
                    >
                        <div class="flex items-center justify-center space-x-2 rounded-xl bg-slate-950/20 px-4 py-3 group-hover:bg-transparent transition-colors">
                            <svg
                                v-if="isLoading"
                                class="h-4 w-4 animate-spin text-white"
                                xmlns="http://www.w3.org/2000/svg"
                                fill="none"
                                viewBox="0 0 24 24"
                            >
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span class="text-sm font-bold tracking-wide">
                                {{ isLoading ? 'Memverifikasi...' : 'Verifikasi Jawaban 🛡️' }}
                            </span>
                        </div>
                    </button>
                </div>
            </form>
        </div>

        <!-- ==================== STEP 3: BUAT KATA SANDI BARU ==================== -->
        <div v-else-if="currentStep === 3" class="space-y-4">
            <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3 text-xs font-medium text-emerald-400 text-center">
                ✓ Jawaban terverifikasi! Silakan buat kata sandi baru Anda.
            </div>

            <form @submit.prevent="handleResetPassword" class="space-y-4">
                <!-- New Password Field -->
                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Kata Sandi Baru
                    </label>
                    <input
                        id="password"
                        type="password"
                        v-model="resetForm.password"
                        required
                        autofocus
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        class="w-full rounded-xl border border-slate-700 bg-slate-900/90 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:border-rose-400 focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-rose-500/30 transition-all"
                    />
                    <InputError class="mt-1.5" :message="resetForm.errors.password" />
                </div>

                <!-- Confirm New Password Field -->
                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Konfirmasi Kata Sandi Baru
                    </label>
                    <input
                        id="password_confirmation"
                        type="password"
                        v-model="resetForm.password_confirmation"
                        required
                        autocomplete="new-password"
                        placeholder="Ulangi kata sandi baru"
                        class="w-full rounded-xl border border-slate-700 bg-slate-900/90 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:border-rose-400 focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-rose-500/30 transition-all"
                    />
                    <InputError class="mt-1.5" :message="resetForm.errors.password_confirmation" />
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button
                        type="submit"
                        :disabled="resetForm.processing"
                        class="relative w-full overflow-hidden rounded-xl bg-gradient-to-r from-cyan-500 via-indigo-500 to-rose-500 p-px font-semibold text-white shadow-lg shadow-rose-500/25 transition-all duration-300 hover:shadow-rose-500/30 hover:scale-[1.01] active:scale-[0.99] disabled:opacity-60 disabled:pointer-events-none group"
                    >
                        <div class="flex items-center justify-center space-x-2 rounded-xl bg-slate-950/20 px-4 py-3 group-hover:bg-transparent transition-colors">
                            <svg
                                v-if="resetForm.processing"
                                class="h-4 w-4 animate-spin text-white"
                                xmlns="http://www.w3.org/2000/svg"
                                fill="none"
                                viewBox="0 0 24 24"
                            >
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span class="text-sm font-bold tracking-wide">
                                {{ resetForm.processing ? 'Menyimpan Kata Sandi...' : 'Simpan Kata Sandi Baru 🚀' }}
                            </span>
                        </div>
                    </button>
                </div>
            </form>
        </div>

        <!-- Back to Login Link -->
        <div class="pt-4 text-center border-t border-slate-800/80">
            <Link
                :href="route('login')"
                class="text-xs text-slate-400 hover:text-cyan-400 transition-colors inline-flex items-center space-x-1"
            >
                <span>← Kembali ke Halaman Masuk</span>
            </Link>
        </div>
    </GuestLayout>
</template>
