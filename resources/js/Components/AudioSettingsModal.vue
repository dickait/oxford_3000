<script setup>
import { ref } from 'vue';
import Modal from '@/Components/Modal.vue';
import { useSpeechVoice } from '@/composables/useSpeechVoice';

defineProps({
    show: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close']);

const {
    selectedVoiceURI,
    speechRate,
    isTesting,
    selectVoice,
    setRate,
    resetAudioSettings,
    testVoice,
} = useSpeechVoice();

const sampleTextMode = ref('word'); // 'word' or 'sentence'
const customSampleWord = 'achieve';
const customSampleSentence = 'according to';

const handlePlayTest = () => {
    const textToSpeak = sampleTextMode.value === 'word' ? customSampleWord : customSampleSentence;
    testVoice(textToSpeak);
};
</script>

<template>
    <Modal :show="show" @close="emit('close')" max-width="lg">
        <div class="p-4 sm:p-6 text-slate-100 space-y-4 sm:space-y-5">
            <!-- Modal Header -->
            <div class="flex items-start justify-between pb-3 sm:pb-4 border-b border-slate-800">
                <div class="flex items-center space-x-2.5">
                    <div class="w-9 h-9 rounded-xl bg-indigo-600/20 border border-indigo-500/30 flex items-center justify-center text-lg">
                        ⚙️
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-bold text-white tracking-tight">
                            Pengaturan Audio & Aksen
                        </h3>
                        <p class="text-slate-400 text-xs mt-0.5">
                            Audio penutur asli (Native HD) melalui backend proxy Laravel.
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="emit('close')"
                    class="w-7 h-7 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white flex items-center justify-center transition-colors text-sm"
                >
                    ✕
                </button>
            </div>

            <!-- 1. Pilihan Aksen Pelafalan (US vs UK) -->
            <div class="space-y-2">
                <label class="block text-xs font-semibold text-slate-300">
                    Aksen Pelafalan (Native HD 🎙️)
                </label>
                <div class="grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        @click="selectVoice('us')"
                        :class="[
                            'p-3 rounded-xl border text-left transition-all flex flex-col space-y-1',
                            selectedVoiceURI === 'us'
                                ? 'bg-indigo-600/20 border-indigo-500 text-white shadow-md shadow-indigo-600/20 ring-1 ring-indigo-500'
                                : 'bg-slate-950/60 border-slate-800 text-slate-400 hover:text-white hover:bg-slate-900'
                        ]"
                    >
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-xs">[US] American</span>
                            <span class="text-[10px] px-1.5 py-0.2 rounded bg-indigo-500/30 text-indigo-300 font-semibold">Utama</span>
                        </div>
                        <span class="text-[11px] text-slate-400">Standar Oxford 3000 American</span>
                    </button>

                    <button
                        type="button"
                        @click="selectVoice('uk')"
                        :class="[
                            'p-3 rounded-xl border text-left transition-all flex flex-col space-y-1',
                            selectedVoiceURI === 'uk'
                                ? 'bg-indigo-600/20 border-indigo-500 text-white shadow-md shadow-indigo-600/20 ring-1 ring-indigo-500'
                                : 'bg-slate-950/60 border-slate-800 text-slate-400 hover:text-white hover:bg-slate-900'
                        ]"
                    >
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-xs">[UK] British</span>
                            <span class="text-[10px] px-1.5 py-0.2 rounded bg-slate-800 text-slate-400 font-semibold">Alternatif</span>
                        </div>
                        <span class="text-[11px] text-slate-400">Aksen British English</span>
                    </button>
                </div>
            </div>

            <!-- 2. Kecepatan Suara (Speech Rate) -->
            <div class="space-y-2 p-3 sm:p-3.5 rounded-xl bg-slate-950/60 border border-slate-800/80">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-1.5">
                        <span class="text-xs">⏱️</span>
                        <span class="text-xs font-semibold text-slate-200">Kecepatan Pemutaran</span>
                    </div>
                    <span class="px-2 py-0.5 rounded-full bg-indigo-500/20 border border-indigo-500/30 text-indigo-300 font-bold text-[11px]">
                        {{ speechRate.toFixed(2) }}x
                    </span>
                </div>

                <!-- Quick Presets -->
                <div class="grid grid-cols-4 gap-1.5 pt-1">
                    <button
                        type="button"
                        @click="setRate(0.75)"
                        :class="[
                            'py-1.5 px-1 rounded-lg text-center text-xs font-semibold transition-colors border',
                            speechRate === 0.75
                                ? 'bg-indigo-600 border-indigo-500 text-white shadow-sm shadow-indigo-600/30'
                                : 'bg-slate-900/80 border-slate-800 text-slate-400 hover:text-white hover:bg-slate-800'
                        ]"
                    >
                        🐢 0.75x
                    </button>
                    <button
                        type="button"
                        @click="setRate(0.9)"
                        :class="[
                            'py-1.5 px-1 rounded-lg text-center text-xs font-semibold transition-colors border',
                            speechRate === 0.9
                                ? 'bg-indigo-600 border-indigo-500 text-white shadow-sm shadow-indigo-600/30'
                                : 'bg-slate-900/80 border-slate-800 text-slate-400 hover:text-white hover:bg-slate-800'
                        ]"
                    >
                        🎯 0.9x
                    </button>
                    <button
                        type="button"
                        @click="setRate(1.0)"
                        :class="[
                            'py-1.5 px-1 rounded-lg text-center text-xs font-semibold transition-colors border',
                            speechRate === 1.0
                                ? 'bg-indigo-600 border-indigo-500 text-white shadow-sm shadow-indigo-600/30'
                                : 'bg-slate-900/80 border-slate-800 text-slate-400 hover:text-white hover:bg-slate-800'
                        ]"
                    >
                        ⚡ 1.0x
                    </button>
                    <button
                        type="button"
                        @click="setRate(1.15)"
                        :class="[
                            'py-1.5 px-1 rounded-lg text-center text-xs font-semibold transition-colors border',
                            speechRate === 1.15
                                ? 'bg-indigo-600 border-indigo-500 text-white shadow-sm shadow-indigo-600/30'
                                : 'bg-slate-900/80 border-slate-800 text-slate-400 hover:text-white hover:bg-slate-800'
                        ]"
                    >
                        🚀 1.15x
                    </button>
                </div>

                <!-- Rate Range Slider -->
                <div class="pt-1.5 flex items-center space-x-2">
                    <span class="text-[10px] text-slate-500 font-bold shrink-0">0.5x</span>
                    <input
                        type="range"
                        min="0.5"
                        max="1.4"
                        step="0.05"
                        :value="speechRate"
                        @input="(e) => setRate(e.target.value)"
                        class="w-full h-1.5 bg-slate-800 rounded-lg appearance-none cursor-pointer accent-indigo-500"
                    />
                    <span class="text-[10px] text-slate-500 font-bold shrink-0">1.4x</span>
                </div>
            </div>

            <!-- 3. Uji Coba Suara (Live Audio Test Bench) -->
            <div class="p-3 sm:p-3.5 rounded-xl bg-indigo-950/30 border border-indigo-500/20 space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-300">
                        Uji Coba Pengucapan
                    </span>
                    <div class="flex rounded-lg bg-slate-900 p-0.5 border border-slate-800">
                        <button
                            type="button"
                            @click="sampleTextMode = 'word'"
                            :class="[
                                'px-2 py-0.5 rounded text-[10px] font-semibold transition-colors',
                                sampleTextMode === 'word' ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:text-white'
                            ]"
                        >
                            Contoh 1
                        </button>
                        <button
                            type="button"
                            @click="sampleTextMode = 'sentence'"
                            :class="[
                                'px-2 py-0.5 rounded text-[10px] font-semibold transition-colors',
                                sampleTextMode === 'sentence' ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:text-white'
                            ]"
                        >
                            Contoh 2
                        </button>
                    </div>
                </div>

                <div class="p-2.5 rounded-lg bg-slate-950/80 border border-slate-800/80 text-xs italic text-slate-300">
                    "{{ sampleTextMode === 'word' ? customSampleWord : customSampleSentence }}"
                </div>

                <button
                    type="button"
                    @click="handlePlayTest"
                    :disabled="isTesting"
                    class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 active:scale-[0.99] text-white text-xs font-bold transition-all shadow-lg shadow-indigo-600/30 flex items-center justify-center space-x-2"
                >
                    <span v-if="!isTesting">▶ Putar Contoh Pelafalan</span>
                    <span v-else class="flex items-center space-x-1.5">
                        <span class="w-1.5 h-3 bg-white rounded-full animate-bounce"></span>
                        <span class="w-1.5 h-4 bg-white rounded-full animate-bounce [animation-delay:0.15s]"></span>
                        <span class="w-1.5 h-3 bg-white rounded-full animate-bounce [animation-delay:0.3s]"></span>
                        <span class="ml-1">Sedang Memutar...</span>
                    </span>
                </button>
            </div>

            <!-- Modal Footer Actions -->
            <div class="pt-3 border-t border-slate-800 flex items-center justify-between">
                <button
                    type="button"
                    @click="resetAudioSettings"
                    class="text-xs text-slate-400 hover:text-slate-200 transition-colors"
                >
                    Kembalikan Default
                </button>
                <button
                    type="button"
                    @click="emit('close')"
                    class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-semibold text-xs transition-colors"
                >
                    Selesai
                </button>
            </div>
        </div>
    </Modal>
</template>
