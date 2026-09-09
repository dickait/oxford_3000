<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import AudioButton from '@/Components/AudioButton.vue';
import CalendarInput from '@/Components/CalendarInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps({
    journal: {
        type: Object,
        default: null,
    },
    suggestedWords: {
        type: Array,
        default: () => [],
    },
    isEdit: {
        type: Boolean,
        default: false,
    },
    defaultDate: {
        type: String,
        default: () => new Date().toISOString().split('T')[0],
    },
});

const form = useForm({
    title: props.journal?.title || '',
    content: props.journal?.content || '',
    entry_date: props.journal?.entry_date || props.defaultDate,
    mood: props.journal?.mood || 'productive',
    sentences: props.journal?.sentences?.length
        ? props.journal.sentences.map(s => ({
            word_id: s.word_id || null,
            target_word: s.target_word || '',
            sentence: s.sentence || '',
            translation: s.translation || '',
        }))
        : [
            { word_id: null, target_word: '', sentence: '', translation: '' },
        ],
});

// Mood options list
const moods = [
    { value: 'productive', label: 'Produktif', emoji: '⚡', activeClass: 'border-amber-500 bg-amber-500/20 text-amber-300 ring-1 ring-amber-500' },
    { value: 'focused', label: 'Fokus', emoji: '🎯', activeClass: 'border-cyan-500 bg-cyan-500/20 text-cyan-300 ring-1 ring-cyan-500' },
    { value: 'happy', label: 'Bahagia', emoji: '😊', activeClass: 'border-emerald-500 bg-emerald-500/20 text-emerald-300 ring-1 ring-emerald-500' },
    { value: 'thoughtful', label: 'Reflektif', emoji: '🤔', activeClass: 'border-purple-500 bg-purple-500/20 text-purple-300 ring-1 ring-purple-500' },
    { value: 'tired', label: 'Lelah', emoji: '😴', activeClass: 'border-slate-500 bg-slate-500/20 text-slate-300 ring-1 ring-slate-500' },
    { value: 'challenging', label: 'Menantang', emoji: '🔥', activeClass: 'border-rose-500 bg-rose-500/20 text-rose-300 ring-1 ring-rose-500' },
];

// Add & remove sentences
const addSentence = (targetWord = '', wordId = null) => {
    form.sentences.push({
        word_id: wordId,
        target_word: targetWord,
        sentence: '',
        translation: '',
    });
};

const removeSentence = (index) => {
    if (form.sentences.length > 1) {
        form.sentences.splice(index, 1);
    } else {
        form.sentences[0] = { word_id: null, target_word: '', sentence: '', translation: '' };
    }
};

// Quick pick suggested word
const pickSuggestedWord = (s) => {
    // Check if word already in sentences
    const existingIndex = form.sentences.findIndex(item => item.target_word.toLowerCase() === s.word.toLowerCase());
    if (existingIndex !== -1) return;

    // Fill first empty sentence or push new
    const firstEmpty = form.sentences.find(item => !item.target_word.trim());
    if (firstEmpty) {
        firstEmpty.target_word = s.word;
        firstEmpty.word_id = s.id;
    } else {
        addSentence(s.word, s.id);
    }
};

// Autocomplete logic for target_word
const searchResults = ref({});
const activeDropdownIndex = ref(null);
let searchDebounce = null;

const onWordInput = (index) => {
    activeDropdownIndex.value = index;
    const query = form.sentences[index].target_word.trim();
    if (query.length < 2) {
        searchResults.value[index] = [];
        return;
    }

    clearTimeout(searchDebounce);
    searchDebounce = setTimeout(async () => {
        try {
            const res = await axios.get(route('journals.search-words'), { params: { q: query } });
            searchResults.value[index] = res.data;
        } catch (e) {
            searchResults.value[index] = [];
        }
    }, 250);
};

const selectWord = (index, item) => {
    form.sentences[index].target_word = item.word;
    form.sentences[index].word_id = item.id;
    searchResults.value[index] = [];
    activeDropdownIndex.value = null;
};

// Calculate potential XP
const estimatedXp = computed(() => {
    const validCount = form.sentences.filter(s => s.target_word.trim() && s.sentence.trim()).length;
    return 25 + (validCount * 10);
});

const submitForm = () => {
    if (props.isEdit) {
        form.put(route('journals.update', props.journal.id));
    } else {
        form.post(route('journals.store'));
    }
};
</script>

<template>
    <Head :title="isEdit ? 'Edit Jurnal Harian' : 'Tulis Jurnal Hari Ini'" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center space-x-3">
                    <Link
                        :href="route('journals.index')"
                        class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700 transition-colors cursor-pointer text-xs"
                        title="Kembali ke Daftar Jurnal"
                    >
                        ←
                    </Link>
                    <div>
                        <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight flex items-center space-x-2">
                            <span>{{ isEdit ? '✏️' : '✍️' }}</span>
                            <span>{{ isEdit ? 'Edit Jurnal Harian' : 'Tulis Jurnal Hari Ini' }}</span>
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-400 mt-0.5">
                            Catat progres kegiatanmu dan perkuat ingatan kosakata dengan membuat contoh kalimat sendiri.
                        </p>
                    </div>
                </div>

                <!-- Estimated XP Badge -->
                <div class="hidden sm:flex items-center space-x-1.5 px-3.5 py-1.5 rounded-full bg-amber-500/10 border border-amber-500/30 text-amber-300 text-xs font-bold shrink-0">
                    <span>⭐ Reward:</span>
                    <span>+{{ estimatedXp }} XP</span>
                </div>
            </div>
        </template>

        <form @submit.prevent="submitForm" class="space-y-6 max-w-4xl mx-auto">
            <!-- 1. General Journal Meta (Date & Mood) -->
            <div class="p-4 sm:p-6 rounded-2xl bg-slate-900/80 border border-slate-800/80 shadow-md backdrop-blur-md space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Date Input with Interactive Calendar Picker -->
                    <div>
                        <CalendarInput
                            id="entry_date"
                            v-model="form.entry_date"
                            label="Tanggal Jurnal"
                            :error="form.errors.entry_date"
                            required
                        />
                    </div>

                    <!-- Mood Selection -->
                    <div>
                        <InputLabel value="Mood / Suasana Hari Ini" class="text-slate-300 text-xs font-semibold" />
                        <div class="grid grid-cols-3 sm:grid-cols-6 gap-1.5 mt-1.5">
                            <button
                                v-for="m in moods"
                                :key="m.value"
                                type="button"
                                @click="form.mood = m.value"
                                :class="[
                                    'py-1.5 px-2 rounded-xl text-xs font-bold border transition-all flex flex-col items-center justify-center cursor-pointer',
                                    form.mood === m.value
                                        ? m.activeClass
                                        : 'bg-slate-950 border-slate-800 text-slate-400 hover:text-slate-200 hover:border-slate-700'
                                ]"
                            >
                                <span class="text-base">{{ m.emoji }}</span>
                                <span class="text-[10px] mt-0.5">{{ m.label }}</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Journal Title -->
                <div>
                    <InputLabel for="title" value="Judul Jurnal / Topik Utama" class="text-slate-300 text-xs font-semibold" />
                    <TextInput
                        id="title"
                        type="text"
                        v-model="form.title"
                        class="mt-1 block w-full bg-slate-950 border-slate-800 text-slate-100 focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm"
                        placeholder="Contoh: Menyelesaikan tugas modul auth & review kosakata C2"
                        required
                    />
                    <InputError :message="form.errors.title" class="mt-1" />
                </div>

                <!-- Journal Notes / Content Textarea -->
                <div>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                        <InputLabel for="content" value="Catatan Kegiatan & Refleksi Manual" class="text-slate-300 text-xs font-semibold" />
                        <span class="text-[11px] text-indigo-300/90 flex items-center space-x-1">
                            <span>💡</span>
                            <span>Seputar apa yang kamu pelajari dan pengalamanmu hari ini secara manual</span>
                        </span>
                    </div>
                    <textarea
                        id="content"
                        v-model="form.content"
                        rows="6"
                        class="mt-1.5 block w-full bg-slate-950 border-slate-800 rounded-xl px-3.5 py-3 text-xs sm:text-sm text-slate-100 placeholder-slate-500 focus:border-indigo-500 focus:ring-indigo-500 font-sans leading-relaxed"
                        placeholder="Ketik apa yang kamu pelajari, apa yang kamu kerjakan, hal baru yang kamu temui, atau pengalaman belajarmu hari ini secara manual..."
                        required
                    ></textarea>
                    <InputError :message="form.errors.content" class="mt-1" />
                </div>
            </div>

            <!-- 2. Vocabulary Practice & Sentence Generation Section -->
            <div class="p-4 sm:p-6 rounded-2xl bg-slate-900/80 border border-slate-800/80 shadow-md backdrop-blur-md space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-800">
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-white flex items-center space-x-2">
                            <span>💬</span>
                            <span>Praktik Kosakata & Contoh Kalimat Sendiri</span>
                        </h2>
                        <p class="text-xs text-slate-400 mt-0.5">
                            Pilih kata yang kamu pelajari, lalu buat contoh kalimat bahasa Inggris versimu sendiri (+10 XP per kalimat).
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="addSentence()"
                        class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-xl bg-indigo-600/20 hover:bg-indigo-600/30 text-indigo-300 border border-indigo-500/35 text-xs font-bold transition-all self-start sm:self-auto cursor-pointer"
                    >
                        <span>➕</span>
                        <span>Tambah Kata Lain</span>
                    </button>
                </div>

                <!-- Suggested Words Quick Pick (from recent study logs) -->
                <div v-if="suggestedWords && suggestedWords.length > 0" class="p-3 rounded-xl bg-slate-950/60 border border-slate-800 space-y-1.5">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider flex items-center space-x-1.5">
                        <span>💡</span>
                        <span>Saran Kata yang Baru Saja Kamu Pelajari (Klik untuk menambahkan):</span>
                    </span>
                    <div class="flex flex-wrap gap-1.5 pt-1">
                        <button
                            v-for="s in suggestedWords"
                            :key="s.word"
                            type="button"
                            @click="pickSuggestedWord(s)"
                            class="inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-indigo-900/40 text-slate-200 hover:text-indigo-200 border border-slate-700 hover:border-indigo-500/50 text-xs transition-all cursor-pointer"
                            :title="`${s.meaning} (${s.cefr})`"
                        >
                            <span class="font-bold">{{ s.word }}</span>
                            <span class="text-[9px] px-1 py-0.2 rounded bg-indigo-500/20 text-indigo-300">{{ s.cefr }}</span>
                        </button>
                    </div>
                </div>

                <!-- Dynamic Sentences Form List -->
                <div class="space-y-4">
                    <div
                        v-for="(item, idx) in form.sentences"
                        :key="idx"
                        class="p-4 rounded-xl bg-slate-950/70 border border-slate-800 hover:border-indigo-500/30 transition-all relative space-y-3"
                    >
                        <!-- Sentence Card Header & Remove Action -->
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-indigo-400 flex items-center space-x-1.5">
                                <span>#{{ idx + 1 }}</span>
                                <span>Kata Target & Contoh Kalimat</span>
                            </span>

                            <button
                                type="button"
                                @click="removeSentence(idx)"
                                class="text-slate-500 hover:text-rose-400 text-xs p-1 transition-colors cursor-pointer"
                                title="Hapus kata ini"
                            >
                                ✕ Hapus
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <!-- Target Word Input with Autocomplete -->
                            <div class="relative">
                                <InputLabel :for="`target_word_${idx}`" value="Kata Bahasa Inggris" class="text-slate-400 text-[11px]" />
                                <input
                                    :id="`target_word_${idx}`"
                                    type="text"
                                    v-model="item.target_word"
                                    @input="onWordInput(idx)"
                                    @focus="activeDropdownIndex = idx"
                                    placeholder="Ketik kata (misal: achieve)"
                                    class="mt-1 block w-full bg-slate-900 border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-slate-100 font-bold focus:border-indigo-500 focus:ring-indigo-500"
                                    required
                                />

                                <!-- Autocomplete Dropdown -->
                                <div
                                    v-if="activeDropdownIndex === idx && searchResults[idx] && searchResults[idx].length > 0"
                                    class="absolute z-20 mt-1 left-0 right-0 bg-slate-900 border border-slate-700 rounded-xl shadow-2xl max-h-48 overflow-y-auto divide-y divide-slate-800"
                                >
                                    <div
                                        v-for="wordItem in searchResults[idx]"
                                        :key="wordItem.id"
                                        @click="selectWord(idx, wordItem)"
                                        class="p-2 hover:bg-indigo-600/20 cursor-pointer transition-colors flex items-center justify-between text-xs"
                                    >
                                        <div>
                                            <span class="font-bold text-white">{{ wordItem.word }}</span>
                                            <span v-if="wordItem.ipa" class="text-[10px] text-slate-400 ml-1 font-mono">({{ wordItem.ipa }})</span>
                                            <div class="text-[10px] text-slate-400 truncate max-w-[180px]">{{ wordItem.meaning }}</div>
                                        </div>
                                        <span class="text-[9px] px-1.5 py-0.5 rounded bg-indigo-500/20 text-indigo-300 font-bold">
                                            {{ wordItem.cefr }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Sentence Input with TTS Audio Button -->
                            <div class="sm:col-span-2">
                                <div class="flex items-center justify-between">
                                    <InputLabel :for="`sentence_${idx}`" value="Kalimat Contoh Buatanmu Sendiri" class="text-slate-400 text-[11px]" />
                                    <!-- Audio Speak Preview Button -->
                                    <AudioButton
                                        v-if="item.sentence.trim()"
                                        :word="item.sentence"
                                        size="sm"
                                        title="Dengarkan pelafalan kalimat ini"
                                    />
                                </div>
                                <input
                                    :id="`sentence_${idx}`"
                                    type="text"
                                    v-model="item.sentence"
                                    placeholder="Contoh: I finally managed to achieve my study target today."
                                    class="mt-1 block w-full bg-slate-900 border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-slate-100 italic focus:border-indigo-500 focus:ring-indigo-500"
                                    required
                                />
                            </div>
                        </div>

                        <!-- Translation Input -->
                        <div>
                            <InputLabel :for="`translation_${idx}`" value="Arti / Terjemahan Bahasa Indonesia (Opsional)" class="text-slate-400 text-[11px]" />
                            <input
                                :id="`translation_${idx}`"
                                type="text"
                                v-model="item.translation"
                                placeholder="Contoh: Saya akhirnya berhasil mencapai target belajar saya hari ini."
                                class="mt-1 block w-full bg-slate-900 border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-300 focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Form Action Controls -->
            <div class="flex items-center justify-between gap-4 p-4 rounded-2xl bg-slate-900/80 border border-slate-800/80 backdrop-blur-md">
                <Link
                    :href="route('journals.index')"
                    class="px-4 py-2.5 rounded-xl border border-slate-700 hover:bg-slate-800 text-slate-300 text-xs font-semibold transition-colors"
                >
                    Batal
                </Link>

                <div class="flex items-center space-x-3">
                    <span class="text-xs text-amber-300 font-bold hidden sm:inline">
                        Perolehan: +{{ estimatedXp }} XP ⭐
                    </span>
                    <PrimaryButton
                        type="submit"
                        :disabled="form.processing"
                        class="bg-gradient-to-r from-indigo-600 via-purple-600 to-pink-600 hover:from-indigo-500 hover:to-pink-500"
                    >
                        {{ form.processing ? 'Menyimpan...' : (isEdit ? 'Perbarui Jurnal' : 'Simpan Jurnal & Raih XP') }}
                    </PrimaryButton>
                </div>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
