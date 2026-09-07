<script setup>
import { computed } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close']);

// Deteksi platform sederhana
const isIOS = computed(() => {
    if (typeof window === 'undefined') return false;
    return /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
});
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
                        class="relative w-full max-w-md overflow-hidden rounded-3xl border border-slate-800 bg-slate-900/95 p-6 shadow-2xl shadow-indigo-950/40 backdrop-blur-xl ring-1 ring-white/10"
                    >
                        <!-- Ambient Glow -->
                        <div class="pointer-events-none absolute -top-24 -right-24 h-48 w-48 rounded-full bg-cyan-500/20 blur-3xl"></div>
                        <div class="pointer-events-none absolute -bottom-24 -left-24 h-48 w-48 rounded-full bg-purple-600/20 blur-3xl"></div>

                        <!-- Close Button -->
                        <button
                            type="button"
                            @click="emit('close')"
                            class="absolute top-4 right-4 flex h-8 w-8 items-center justify-center rounded-full bg-slate-800/80 text-slate-400 hover:bg-slate-700 hover:text-white transition-colors focus:outline-none"
                            aria-label="Tutup"
                        >
                            ✕
                        </button>

                        <!-- Header -->
                        <div class="text-center mb-5">
                            <div class="inline-flex items-center justify-center h-12 w-12 rounded-2xl bg-gradient-to-br from-indigo-500/20 to-cyan-500/30 border border-indigo-500/30 text-2xl shadow-inner mb-3">
                                <span>📱</span>
                            </div>
                            <h3 class="text-lg sm:text-xl font-black text-white tracking-tight">
                                Mode Layar Penuh (App Mode)
                            </h3>
                            <p class="text-xs text-slate-400 mt-1 max-w-xs mx-auto">
                                Hilangkan toolbar dan address bar browser agar tampilan VOCAB 100% full screen seperti aplikasi native.
                            </p>
                        </div>

                        <!-- Step by Step Guide -->
                        <div class="space-y-3 mb-5">
                            <!-- iOS Safari Guide -->
                            <div v-if="isIOS" class="rounded-2xl border border-slate-800 bg-slate-950/70 p-4 space-y-3">
                                <div class="flex items-center space-x-2">
                                    <span class="text-xs font-bold uppercase tracking-wider text-cyan-400">
                                        Petunjuk Pengguna iPhone / Safari
                                    </span>
                                </div>
                                <div class="space-y-2.5 text-xs text-slate-300">
                                    <div class="flex items-start space-x-2.5">
                                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-indigo-500/20 text-indigo-400 font-bold text-[10px]">1</span>
                                        <span>Tekan tombol <strong>Share</strong> (<span class="text-indigo-400">📤</span>) di bagian bawah browser Safari.</span>
                                    </div>
                                    <div class="flex items-start space-x-2.5">
                                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-indigo-500/20 text-indigo-400 font-bold text-[10px]">2</span>
                                        <span>Gulir ke bawah dan pilih <strong>"Tambahkan ke Layar Utama"</strong> (<em>Add to Home Screen</em>).</span>
                                    </div>
                                    <div class="flex items-start space-x-2.5">
                                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-indigo-500/20 text-indigo-400 font-bold text-[10px]">3</span>
                                        <span>Buka aplikasi dari ikon <strong>VOCAB</strong> di layar utama HP Anda.</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Android / Other Browsers Guide -->
                            <div v-else class="rounded-2xl border border-slate-800 bg-slate-950/70 p-4 space-y-3">
                                <div class="flex items-center space-x-2">
                                    <span class="text-xs font-bold uppercase tracking-wider text-cyan-400">
                                        Petunjuk Pengguna Android / Chrome
                                    </span>
                                </div>
                                <div class="space-y-2.5 text-xs text-slate-300">
                                    <div class="flex items-start space-x-2.5">
                                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-indigo-500/20 text-indigo-400 font-bold text-[10px]">1</span>
                                        <span>Tekan menu titik tiga (<strong class="text-indigo-400">⋮</strong>) di pojok kanan atas browser.</span>
                                    </div>
                                    <div class="flex items-start space-x-2.5">
                                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-indigo-500/20 text-indigo-400 font-bold text-[10px]">2</span>
                                        <span>Pilih <strong>"Install Aplikasi"</strong> atau <strong>"Tambahkan ke Layar Utama"</strong>.</span>
                                    </div>
                                    <div class="flex items-start space-x-2.5">
                                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-indigo-500/20 text-indigo-400 font-bold text-[10px]">3</span>
                                        <span>Buka VOCAB dari layar HP untuk pengalaman <em>Full Screen</em> tanpa HUD browser.</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Got it Button -->
                        <button
                            type="button"
                            @click="emit('close')"
                            class="flex items-center justify-center w-full rounded-xl bg-gradient-to-r from-indigo-500 to-cyan-500 px-4 py-2.5 text-xs font-bold text-white shadow-lg shadow-indigo-500/25 transition-all duration-200 hover:shadow-indigo-500/40 hover:scale-[1.01] active:scale-[0.99]"
                        >
                            Mengerti 👍
                        </button>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>
