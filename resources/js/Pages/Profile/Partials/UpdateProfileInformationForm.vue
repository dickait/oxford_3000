<script setup>
import InputError from '@/Components/InputError.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
});
</script>

<template>
    <section class="space-y-5">
        <header class="flex items-start justify-between pb-4 border-b border-slate-800/80">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600/20 border border-indigo-500/30 flex items-center justify-center text-lg shadow-md shadow-indigo-600/10">
                    👤
                </div>
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-white tracking-tight">
                        Informasi Akun
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-400 mt-0.5">
                        Perbarui nama tampilan dan alamat email akun Anda.
                    </p>
                </div>
            </div>
        </header>

        <form
            @submit.prevent="form.patch(route('profile.update'))"
            class="space-y-4 sm:space-y-5"
        >
            <!-- Field: Nama -->
            <div class="space-y-1.5">
                <label for="name" class="block text-xs sm:text-sm font-semibold text-slate-300">
                    Nama Lengkap
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500 text-sm">
                        <span>👤</span>
                    </div>
                    <input
                        id="name"
                        type="text"
                        v-model="form.name"
                        required
                        autofocus
                        autocomplete="name"
                        placeholder="Masukkan nama Anda"
                        class="block w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-800/80 border border-slate-700 text-white placeholder-slate-500 text-sm focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-colors shadow-inner"
                    />
                </div>
                <InputError class="mt-1.5" :message="form.errors.name" />
            </div>

            <!-- Field: Email -->
            <div class="space-y-1.5">
                <label for="email" class="block text-xs sm:text-sm font-semibold text-slate-300">
                    Alamat Email
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500 text-sm">
                        <span>✉️</span>
                    </div>
                    <input
                        id="email"
                        type="email"
                        v-model="form.email"
                        required
                        autocomplete="username"
                        placeholder="contoh@domain.com"
                        class="block w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-800/80 border border-slate-700 text-white placeholder-slate-500 text-sm focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-colors shadow-inner"
                    />
                </div>
                <InputError class="mt-1.5" :message="form.errors.email" />
            </div>

            <!-- Email Verification Notice -->
            <div v-if="mustVerifyEmail && user.email_verified_at === null" class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-300 text-xs sm:text-sm space-y-2">
                <div class="flex items-center space-x-2">
                    <span>⚠️</span>
                    <span class="font-medium">Alamat email Anda belum diverifikasi.</span>
                </div>
                <div>
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="text-xs font-bold text-amber-400 hover:text-amber-200 underline focus:outline-none"
                    >
                        Kirim ulang email verifikasi
                    </Link>
                </div>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-xs font-semibold text-emerald-400"
                >
                    ✓ Tautan verifikasi baru telah dikirim ke alamat email Anda.
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center gap-3 pt-2">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 active:scale-[0.99] text-white font-bold text-xs sm:text-sm shadow-lg shadow-indigo-600/30 transition-all flex items-center space-x-2 disabled:opacity-50 cursor-pointer"
                >
                    <span v-if="form.processing" class="inline-block w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                    <span>Simpan Perubahan</span>
                </button>

                <Transition
                    enter-active-class="transition ease-in-out duration-200"
                    enter-from-class="opacity-0 translate-x-1"
                    leave-active-class="transition ease-in-out duration-200"
                    leave-to-class="opacity-0"
                >
                    <span
                        v-if="form.recentlySuccessful"
                        class="inline-flex items-center space-x-1 px-3 py-1 rounded-lg bg-emerald-500/10 border border-emerald-500/30 text-xs font-semibold text-emerald-400"
                    >
                        <span>✓</span>
                        <span>Berhasil disimpan!</span>
                    </span>
                </Transition>
            </div>
        </form>
    </section>
</template>
