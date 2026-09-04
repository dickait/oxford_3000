<script setup>
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;
    nextTick(() => passwordInput.value?.focus());
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;
    form.clearErrors();
    form.reset();
};
</script>

<template>
    <section class="space-y-4">
        <header class="flex items-start justify-between pb-4 border-b border-rose-500/20">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-rose-500/15 border border-rose-500/30 flex items-center justify-center text-lg shadow-md shadow-rose-600/10">
                    ⚠️
                </div>
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-rose-400 tracking-tight">
                        Zona Bahaya: Hapus Akun
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-400 mt-0.5">
                        Tindakan ini permanen dan tidak dapat dibatalkan.
                    </p>
                </div>
            </div>
        </header>

        <div class="p-4 rounded-xl bg-rose-950/30 border border-rose-500/20 text-xs sm:text-sm text-rose-200/90 leading-relaxed space-y-2">
            <p>
                Setelah akun Anda dihapus, semua data dan riwayat pembelajaran Anda akan terhapus secara permanen:
            </p>
            <ul class="list-disc list-inside space-y-1 text-rose-300/80 pl-1 text-xs">
                <li>Seluruh status kata yang dikuasai dan antrean jadwal SRS</li>
                <li>Total perolehan XP, level pengguna, dan riwayat streak harian</li>
                <li>Rekor sesi permainan Translate Blitz</li>
            </ul>
        </div>

        <div class="pt-2">
            <button
                type="button"
                @click="confirmUserDeletion"
                class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 active:scale-[0.99] text-white font-bold text-xs sm:text-sm shadow-lg shadow-rose-600/30 transition-all flex items-center space-x-2 cursor-pointer"
            >
                <span>🗑️</span>
                <span>Hapus Akun Permanen</span>
            </button>
        </div>

        <!-- Deletion Confirmation Modal -->
        <Modal :show="confirmingUserDeletion" @close="closeModal" max-width="md">
            <div class="p-5 sm:p-7 text-slate-100 space-y-5 bg-slate-900 border border-slate-800 rounded-2xl">
                <div class="flex items-center space-x-3 pb-3 border-b border-slate-800">
                    <div class="w-10 h-10 rounded-xl bg-rose-500/20 border border-rose-500/40 flex items-center justify-center text-xl">
                        🚨
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-bold text-white tracking-tight">
                            Konfirmasi Hapus Akun
                        </h3>
                        <p class="text-xs text-rose-400 font-medium mt-0.5">
                            Apakah Anda benar-benar yakin?
                        </p>
                    </div>
                </div>

                <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                    Tindakan ini tidak dapat dibatalkan. Masukkan kata sandi akun Anda untuk memverifikasi penghapusan akun secara permanen.
                </p>

                <div class="space-y-1.5">
                    <label for="delete_password" class="block text-xs font-semibold text-slate-300">
                        Kata Sandi Anda
                    </label>
                    <input
                        id="delete_password"
                        ref="passwordInput"
                        v-model="form.password"
                        type="password"
                        placeholder="Ketik kata sandi untuk konfirmasi"
                        class="block w-full px-4 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white placeholder-slate-500 text-sm focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 transition-colors"
                        @keyup.enter="deleteUser"
                    />
                    <InputError :message="form.errors.password" class="mt-1.5" />
                </div>

                <div class="pt-3 flex items-center justify-end space-x-3 border-t border-slate-800">
                    <button
                        type="button"
                        @click="closeModal"
                        class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs sm:text-sm font-semibold transition-colors cursor-pointer"
                    >
                        Batal
                    </button>

                    <button
                        type="button"
                        :disabled="form.processing"
                        @click="deleteUser"
                        class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 active:scale-[0.99] text-white text-xs sm:text-sm font-bold shadow-lg shadow-rose-600/30 transition-all flex items-center space-x-2 disabled:opacity-50 cursor-pointer"
                    >
                        <span v-if="form.processing" class="inline-block w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                        <span>Ya, Hapus Akun</span>
                    </button>
                </div>
            </div>
        </Modal>
    </section>
</template>
