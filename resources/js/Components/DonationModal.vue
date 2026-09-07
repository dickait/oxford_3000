<script setup>
import { ref } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close']);

const danaLink = 'https://link.dana.id/minta?full_url=https://qr.dana.id/v1/281012012020042441608367';
const isCopied = ref(false);
const showDirectLinks = ref(false);

const copyLink = async () => {
    try {
        await navigator.clipboard.writeText(danaLink);
        isCopied.value = true;
        setTimeout(() => {
            isCopied.value = false;
        }, 2500);
    } catch {
        // Fallback jika clipboard API ditolak
        const textarea = document.createElement('textarea');
        textarea.value = danaLink;
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
        isCopied.value = true;
        setTimeout(() => {
            isCopied.value = false;
        }, 2500);
    }
};
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="ease-out duration-300"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="ease-in duration-200"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="show"
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto px-4 py-6 bg-slate-950/80 backdrop-blur-md"
                @click.self="emit('close')"
            >
                <Transition
                    enter-active-class="ease-out duration-300"
                    enter-from-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    enter-to-class="opacity-100 translate-y-0 sm:scale-100"
                    leave-active-class="ease-in duration-200"
                    leave-from-class="opacity-100 translate-y-0 sm:scale-100"
                    leave-to-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                >
                    <div
                        class="relative w-full max-w-md overflow-hidden rounded-3xl border border-slate-800 bg-slate-900/95 p-6 shadow-2xl shadow-rose-950/40 backdrop-blur-xl ring-1 ring-white/10"
                    >
                        <!-- Ambient Glowing Orbs in Modal -->
                        <div class="pointer-events-none absolute -top-24 -right-24 h-48 w-48 rounded-full bg-pink-500/20 blur-3xl"></div>
                        <div class="pointer-events-none absolute -bottom-24 -left-24 h-48 w-48 rounded-full bg-purple-600/20 blur-3xl"></div>

                        <!-- Close Button -->
                        <button
                            type="button"
                            @click="emit('close')"
                            class="absolute top-4 right-4 flex h-8 w-8 items-center justify-center rounded-full bg-slate-800/80 text-slate-400 hover:bg-slate-700 hover:text-white transition-colors focus:outline-none"
                            aria-label="Tutup Modal"
                        >
                            ✕
                        </button>

                        <!-- Modal Header -->
                        <div class="text-center mb-5">
                            <div class="inline-flex items-center justify-center h-12 w-12 rounded-2xl bg-gradient-to-br from-pink-500/20 to-rose-500/30 border border-pink-500/30 text-2xl shadow-inner mb-3">
                                <span class="animate-pulse">☕</span>
                            </div>
                            <h3 class="text-lg sm:text-xl font-black text-white tracking-tight">
                                Traktir Kopi & Dukung VOCAB
                            </h3>
                            <p class="text-xs text-slate-400 mt-1 max-w-xs mx-auto leading-relaxed">
                                Dukungan sukarela Anda sangat berharga untuk biaya operasional server & menjaga platform ini tetap gratis untuk semua orang!
                            </p>
                        </div>

                        <!-- QR Code Showcase Card (Primary Focus) -->
                        <div class="relative flex flex-col items-center justify-center rounded-2xl border border-slate-800 bg-slate-950/70 p-4 shadow-inner mb-4">
                            <div class="flex items-center space-x-2 mb-3">
                                <span class="text-xs font-bold uppercase tracking-wider text-cyan-400">
                                    QR Code Pembayaran
                                </span>
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-cyan-500/10 text-cyan-300 font-semibold border border-cyan-500/20">
                                    m-Banking & E-Wallet
                                </span>
                            </div>

                            <!-- QR Code Image with High Contrast Frame -->
                            <div class="relative p-2.5 rounded-2xl bg-white shadow-xl shadow-cyan-500/10 group">
                                <img
                                    src="/assets/images/qr_dana.png"
                                    alt="QR Pembayaran Dukungan VOCAB"
                                    class="w-48 h-48 sm:w-52 sm:h-52 object-contain rounded-xl"
                                />
                            </div>

                            <p class="text-[11px] text-slate-300 text-center mt-3 font-medium">
                                📱 Scan via m-Banking (BCA, Mandiri, BRI, dll) atau E-Wallet apa saja
                            </p>
                        </div>

                        <!-- Collapsible Direct Link Section -->
                        <div class="border-t border-slate-800/80 pt-3">
                            <button
                                type="button"
                                @click="showDirectLinks = !showDirectLinks"
                                class="flex items-center justify-between w-full py-2 px-3.5 rounded-xl bg-slate-800/40 hover:bg-slate-800 text-slate-300 hover:text-white transition-all text-xs font-medium border border-slate-700/40 cursor-pointer"
                            >
                                <span class="flex items-center space-x-2">
                                    <span>🔗</span>
                                    <span>Buka langsung via Link DANA di HP ini?</span>
                                </span>
                                <svg
                                    class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200"
                                    :class="{ 'rotate-180': showDirectLinks }"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <!-- Collapsible Buttons -->
                            <Transition
                                enter-active-class="transition duration-200 ease-out"
                                enter-from-class="opacity-0 -translate-y-2"
                                enter-to-class="opacity-100 translate-y-0"
                                leave-active-class="transition duration-150 ease-in"
                                leave-from-class="opacity-100 translate-y-0"
                                leave-to-class="opacity-0 -translate-y-2"
                            >
                                <div v-if="showDirectLinks" class="space-y-2 pt-3">
                                    <!-- Direct Open DANA Link -->
                                    <a
                                        :href="danaLink"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="flex items-center justify-center space-x-2 w-full rounded-xl bg-gradient-to-r from-sky-500 to-blue-600 px-4 py-2.5 text-xs sm:text-sm font-bold text-white shadow-lg shadow-blue-500/25 transition-all duration-200 hover:shadow-blue-500/40 hover:scale-[1.01] active:scale-[0.99]"
                                    >
                                        <span>Buka Aplikasi DANA / Tautan 📲</span>
                                    </a>

                                    <!-- Copy Link Button -->
                                    <button
                                        type="button"
                                        @click="copyLink"
                                        class="flex items-center justify-center space-x-2 w-full rounded-xl border border-slate-700 bg-slate-800/80 px-4 py-2 text-xs font-semibold text-slate-200 transition-all duration-200 hover:bg-slate-700 hover:text-white hover:border-slate-600 active:scale-[0.99]"
                                    >
                                        <span>{{ isCopied ? '✓ Tautan Berhasil Disalin!' : '📋 Salin Tautan Dukungan' }}</span>
                                    </button>
                                </div>
                            </Transition>
                        </div>

                        <!-- Footer Thank You Note -->
                        <div class="mt-4 text-center border-t border-slate-800/60 pt-3">
                            <p class="text-[10px] text-slate-400">
                                Terima kasih banyak atas dukungan dan kebaikan Anda! 🙏
                            </p>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>
