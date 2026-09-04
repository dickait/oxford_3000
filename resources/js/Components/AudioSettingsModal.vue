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
    englishVoices,
    selectedVoiceURI,
    speechRate,
    speechPitch,
    onlyAmericanAccent,
    hasUsVoice,
    isTesting,
    selectVoice,
    setRate,
    setPitch,
    setOnlyAmerican,
    resetAudioSettings,
    testVoice,
    getCleanVoiceName,
} = useSpeechVoice();

const sampleTextMode = ref('word'); // 'word' or 'sentence'
const customSampleWord = 'According to';
const customSampleSentence = 'According to the weather report, it will rain tomorrow.';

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
                            Pengaturan Audio & Pelafalan
                        </h3>
                        <p class="text-slate-400 text-xs mt-0.5">
                            Sesuaikan kecepatan suara, nada, dan filter aksen Oxford 3000.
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

            <!-- 1. Pilihan Suara -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-slate-300">
                    Karakter Suara (Voice)
                </label>
                <div class="relative">
                    <select
                        :value="selectedVoiceURI"
                        @change="(e) => selectVoice(e.target.value)"
                        class="w-full bg-slate-950/90 border border-slate-700/80 rounded-xl px-3 py-2 text-xs font-medium text-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                    >
                        <option
                            v-for="voice in englishVoices"
                            :key="voice.voiceURI"
                            :value="voice.voiceURI"
                            class="bg-slate-900 text-slate-100"
                        >
                            {{ getCleanVoiceName(voice) }}
                        </option>
                    </select>
                </div>
            </div>

            <!-- 2. Kecepatan Suara (Speech Rate) -->
            <div class="space-y-2 p-3 sm:p-3.5 rounded-xl bg-slate-950/60 border border-slate-800/80">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-1.5">
                        <span class="text-xs">⏱️</span>
                        <span class="text-xs font-semibold text-slate-200">Kecepatan Bicara</span>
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

            <!-- 3. Tinggi Nada (Pitch) -->
            <div class="space-y-2 p-3 sm:p-3.5 rounded-xl bg-slate-950/60 border border-slate-800/80">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-1.5">
                        <span class="text-xs">🎵</span>
                        <span class="text-xs font-semibold text-slate-200">Tinggi Nada (Pitch)</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="text-[11px] text-slate-400 font-medium">
                            {{ speechPitch < 0.95 ? 'Berat' : speechPitch > 1.05 ? 'Tinggi' : 'Normal' }}
                        </span>
                        <button
                            type="button"
                            @click="setPitch(1.0)"
                            v-if="speechPitch !== 1.0"
                            class="text-[10px] text-indigo-400 hover:underline"
                        >
                            Reset
                        </button>
                    </div>
                </div>

                <div class="flex items-center space-x-2">
                    <span class="text-[10px] text-slate-500 font-bold shrink-0">Bass</span>
                    <input
                        type="range"
                        min="0.7"
                        max="1.3"
                        step="0.05"
                        :value="speechPitch"
                        @input="(e) => setPitch(e.target.value)"
                        class="w-full h-1.5 bg-slate-800 rounded-lg appearance-none cursor-pointer accent-indigo-500"
                    />
                    <span class="text-[10px] text-slate-500 font-bold shrink-0">Treble</span>
                </div>
            </div>

            <!-- 4. Filter Aksen US -->
            <div class="flex items-center justify-between p-3 rounded-xl bg-slate-950/40 border border-slate-800/80">
                <div class="pr-2">
                    <div class="text-xs font-semibold text-slate-200 flex items-center space-x-1.5">
                        <span>🇺🇸</span>
                        <span>Hanya Aksen American (US)</span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] text-slate-400 mt-0.5">
                        Saring daftar suara hanya American English sesuai standar Oxford 3000.
                    </p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                    <input
                        type="checkbox"
                        :checked="onlyAmericanAccent"
                        @change="(e) => setOnlyAmerican(e.target.checked)"
                        class="sr-only peer"
                    />
                    <div class="w-9 h-5 bg-slate-800 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-indigo-600"></div>
                </label>
            </div>

            <!-- Tip Banner jika OS belum menginstall suara US -->
            <div v-if="!hasUsVoice" class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/25 text-amber-300 text-xs space-y-1">
                <div class="font-bold flex items-center space-x-1.5 text-amber-300">
                    <span>💡</span>
                    <span>Ingin suara aksen American (US)?</span>
                </div>
                <p class="text-[11px] text-slate-300 leading-relaxed">
                    Browser Anda (Web Speech API) membaca suara dari sistem operasi Windows. Untuk menambahkan suara US asli (seperti <em>Microsoft David</em> & <em>Zira</em>), buka:
                </p>
                <div class="text-[11px] text-amber-200 font-mono bg-slate-900/80 px-2 py-1 rounded border border-amber-500/20">
                    Windows Settings ➔ Time & Language ➔ Speech ➔ Add voices ➔ English (United States)
                </div>
            </div>

            <!-- 5. Uji Coba Suara (Live Audio Test Bench) -->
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
                            Kata
                        </button>
                        <button
                            type="button"
                            @click="sampleTextMode = 'sentence'"
                            :class="[
                                'px-2 py-0.5 rounded text-[10px] font-semibold transition-colors',
                                sampleTextMode === 'sentence' ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:text-white'
                            ]"
                        >
                            Kalimat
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
                        <span class="ml-1">Sedang Berbunyi...</span>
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
