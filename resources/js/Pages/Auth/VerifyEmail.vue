<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    status: {
        type: String,
        default: '',
    },
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);
</script>

<template>
    <GuestLayout>
        <Head title="Verifikasi Email" />

        <div class="mb-6 text-center">
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">
                Verifikasi Emailmu ✉️
            </h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1">
                Terima kasih telah mendaftar! Sebelum mulai, silakan verifikasi alamat emailmu melalui tautan yang baru saja kami kirimkan.
            </p>
        </div>

        <div
            v-if="verificationLinkSent"
            class="mb-5 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3 text-center text-xs font-medium text-emerald-400"
        >
            Tautan verifikasi baru telah dikirim ke alamat email yang kamu daftarkan.
        </div>

        <form @submit.prevent="submit" class="space-y-4">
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
                            {{ form.processing ? 'Mengirim...' : 'Kirim Ulang Email Verifikasi' }}
                        </span>
                    </div>
                </button>
            </div>

            <div class="pt-3 text-center border-t border-slate-800/80">
                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="text-xs text-slate-400 hover:text-rose-400 transition-colors"
                >
                    Keluar (Log Out)
                </Link>
            </div>
        </form>
    </GuestLayout>
</template>
