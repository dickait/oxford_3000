<script setup>
import InputError from '@/Components/InputError.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value?.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value?.focus();
            }
        },
    });
};
</script>

<template>
    <section class="space-y-5">
        <header class="flex items-start justify-between pb-4 border-b border-slate-800/80">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-purple-600/20 border border-purple-500/30 flex items-center justify-center text-lg shadow-md shadow-purple-600/10">
                    🔒
                </div>
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-white tracking-tight">
                        Keamanan & Kata Sandi
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-400 mt-0.5">
                        Gunakan kombinasi minimal 8 karakter agar akun dan progres belajar tetap aman.
                    </p>
                </div>
            </div>
        </header>

        <form @submit.prevent="updatePassword" class="space-y-4 sm:space-y-5">
            <!-- Field: Current Password -->
            <div class="space-y-1.5">
                <label for="current_password" class="block text-xs sm:text-sm font-semibold text-slate-300">
                    Kata Sandi Saat Ini
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500 text-sm">
                        <span>🔑</span>
                    </div>
                    <input
                        id="current_password"
                        ref="currentPasswordInput"
                        v-model="form.current_password"
                        type="password"
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi lama"
                        class="block w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-800/80 border border-slate-700 text-white placeholder-slate-500 text-sm focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-colors shadow-inner"
                    />
                </div>
                <InputError :message="form.errors.current_password" class="mt-1.5" />
            </div>

            <!-- Field: New Password -->
            <div class="space-y-1.5">
                <label for="password" class="block text-xs sm:text-sm font-semibold text-slate-300">
                    Kata Sandi Baru
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500 text-sm">
                        <span>🔒</span>
                    </div>
                    <input
                        id="password"
                        ref="passwordInput"
                        v-model="form.password"
                        type="password"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter baru"
                        class="block w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-800/80 border border-slate-700 text-white placeholder-slate-500 text-sm focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-colors shadow-inner"
                    />
                </div>
                <InputError :message="form.errors.password" class="mt-1.5" />
            </div>

            <!-- Field: Confirm Password -->
            <div class="space-y-1.5">
                <label for="password_confirmation" class="block text-xs sm:text-sm font-semibold text-slate-300">
                    Konfirmasi Kata Sandi Baru
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500 text-sm">
                        <span>🛡️</span>
                    </div>
                    <input
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        placeholder="Ulangi kata sandi baru"
                        class="block w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-800/80 border border-slate-700 text-white placeholder-slate-500 text-sm focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-colors shadow-inner"
                    />
                </div>
                <InputError :message="form.errors.password_confirmation" class="mt-1.5" />
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center gap-3 pt-2">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-500 hover:to-indigo-500 active:scale-[0.99] text-white font-bold text-xs sm:text-sm shadow-lg shadow-purple-600/30 transition-all flex items-center space-x-2 disabled:opacity-50 cursor-pointer"
                >
                    <span v-if="form.processing" class="inline-block w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                    <span>Perbarui Kata Sandi</span>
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
                        <span>Kata sandi diperbarui!</span>
                    </span>
                </Transition>
            </div>
        </form>
    </section>
</template>
