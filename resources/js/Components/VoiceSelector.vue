<script setup>
import { ref, onMounted } from 'vue';
import { useSpeechVoice } from '@/composables/useSpeechVoice';
import AudioSettingsModal from '@/Components/AudioSettingsModal.vue';

const {
    englishVoices,
    selectedVoiceURI,
    speechRate,
    isLoaded,
    isTesting,
    selectVoice,
    testVoice,
    getCleanVoiceName,
    loadVoices,
} = useSpeechVoice();

const isSettingsOpen = ref(false);

onMounted(() => {
    loadVoices();
});

const onChangeVoice = (e) => {
    selectVoice(e.target.value);
    // Otomatis putar tes pengucapan pendek agar pengguna langsung mendengar suara yang dipilih
    testVoice('Oxford 3000');
};
</script>

<template>
    <div class="flex items-center space-x-1.5 sm:space-x-2 w-full sm:w-auto shrink-0">
        <!-- Dropdown Container -->
        <div class="relative flex-1 sm:flex-initial flex items-center h-10 sm:h-11 bg-slate-950/90 border border-slate-700/60 hover:border-slate-600 rounded-xl px-2.5 sm:px-3 transition-colors focus-within:border-indigo-500 focus-within:ring-1 focus-within:ring-indigo-500">
            <span class="text-xs text-indigo-400 mr-1.5 shrink-0 select-none">🔊</span>
            <span class="text-[11px] font-semibold text-slate-400 mr-1.5 shrink-0 hidden md:inline select-none">
                Suara:
            </span>

            <select
                :value="selectedVoiceURI"
                @change="onChangeVoice"
                class="bg-transparent text-white text-xs font-medium border-0 p-0 pr-6 focus:ring-0 cursor-pointer w-full sm:w-44 md:w-56 truncate"
            >
                <option v-if="!isLoaded || englishVoices.length === 0" value="" disabled class="bg-slate-900 text-slate-400">
                    Memuat daftar suara...
                </option>
                <option
                    v-for="voice in englishVoices"
                    :key="voice.id || voice.voiceURI || voice.name"
                    :value="voice.id || voice.voiceURI || voice.name"
                    class="bg-slate-900 text-slate-100 py-1"
                >
                    {{ getCleanVoiceName(voice) }}
                </option>
            </select>
        </div>

        <!-- Tombol Uji Suara (Test Play Button) -->
        <button
            type="button"
            @click="testVoice('Welcome to Oxford 3000 vocabulary explorer!')"
            title="Dengarkan sampel suara yang dipilih"
            :disabled="isTesting"
            :class="[
                'h-10 sm:h-11 px-2.5 sm:px-3 rounded-xl border text-xs font-semibold shrink-0 transition-all flex items-center justify-center space-x-1.5 active:scale-95 touch-manipulation cursor-pointer',
                isTesting
                    ? 'bg-indigo-600 text-white border-indigo-500 shadow-md shadow-indigo-600/30'
                    : 'bg-slate-900/90 hover:bg-slate-800 text-slate-300 hover:text-white border-slate-700/60'
            ]"
        >
            <span v-if="!isTesting" class="text-xs">▶</span>
            <span v-else class="flex space-x-0.5 items-center">
                <span class="w-1 h-2.5 bg-white rounded-full animate-bounce"></span>
                <span class="w-1 h-3 bg-white rounded-full animate-bounce [animation-delay:0.15s]"></span>
                <span class="w-1 h-2.5 bg-white rounded-full animate-bounce [animation-delay:0.3s]"></span>
            </span>
            <span class="text-[11px] hidden xs:inline">Tes</span>
        </button>

        <!-- Tombol Pengaturan Audio Lanjutan (Gear Button) -->
        <button
            type="button"
            @click="isSettingsOpen = true"
            title="Buka pengaturan audio & pelafalan lanjutan"
            class="h-10 sm:h-11 px-2.5 sm:px-3 rounded-xl border border-slate-700/60 bg-slate-900/90 hover:bg-slate-800 text-slate-300 hover:text-white text-xs font-semibold shrink-0 transition-all flex items-center justify-center space-x-1 active:scale-95 touch-manipulation cursor-pointer"
        >
            <span class="text-xs">⚙️</span>
            <span class="text-[10px] sm:text-xs text-indigo-400 font-bold hidden sm:inline">{{ speechRate }}x</span>
        </button>

        <!-- Modal Pengaturan Audio Lanjutan -->
        <AudioSettingsModal
            :show="isSettingsOpen"
            @close="isSettingsOpen = false"
        />
    </div>
</template>
