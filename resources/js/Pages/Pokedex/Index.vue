<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AudioButton from '@/Components/AudioButton.vue';
import PokedexSkeleton from '@/Components/PokedexSkeleton.vue';
import VoiceSelector from '@/Components/VoiceSelector.vue';
import { Head, router } from '@inertiajs/vue3';

const props = defineProps({
    words: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ search: '', cefr: null, pos: null, status: null }),
    },
    summary: {
        type: Object,
        required: true,
    },
});

const search = ref(props.filters.search || '');
const selectedCefr = ref(props.filters.cefr || null);
const selectedPos = ref(props.filters.pos || null);
const selectedStatus = ref(props.filters.status || null);
const isLoading = ref(false);

// State expand / collapse per-kartu dan global
const expandedWordIds = ref(new Set());

const isExpanded = (id) => expandedWordIds.value.has(id);

const toggleExpand = (id) => {
    if (expandedWordIds.value.has(id)) {
        expandedWordIds.value.delete(id);
    } else {
        expandedWordIds.value.add(id);
    }
};

const isAllExpanded = computed(() => {
    if (!props.words.data || props.words.data.length === 0) return false;
    return props.words.data.every(w => expandedWordIds.value.has(w.id));
});

const toggleExpandAll = () => {
    if (isAllExpanded.value) {
        expandedWordIds.value.clear();
    } else {
        props.words.data?.forEach(w => expandedWordIds.value.add(w.id));
    }
};

// Filter actions with Partial Reload & Instant Loading state
const applyFilters = () => {
    isLoading.value = true;
    router.get(
        route('pokedex'),
        {
            search: search.value || undefined,
            cefr: selectedCefr.value || undefined,
            pos: selectedPos.value || undefined,
            status: selectedStatus.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['words', 'filters'],
            onStart: () => { isLoading.value = true; },
            onFinish: () => { isLoading.value = false; },
        }
    );
};

// Pagination helper with loading state
const goToPage = (url) => {
    if (!url) return;
    isLoading.value = true;
    router.visit(url, {
        preserveScroll: true,
        preserveState: true,
        only: ['words', 'filters'],
        onStart: () => { isLoading.value = true; },
        onFinish: () => { isLoading.value = false; },
    });
};

let searchTimeout = null;
watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 350);
});

watch(
    () => props.filters,
    (newFilters) => {
        if (newFilters) {
            selectedCefr.value = newFilters.cefr || null;
            selectedPos.value = newFilters.pos || null;
            selectedStatus.value = newFilters.status || null;
        }
    },
    { deep: true }
);

const filterByCefr = (level) => {
    selectedCefr.value = selectedCefr.value === level ? null : level;
    applyFilters();
};

const filterByPos = (posKey) => {
    selectedPos.value = selectedPos.value === posKey ? null : posKey;
    applyFilters();
};

const filterByStatus = (status) => {
    selectedStatus.value = selectedStatus.value === status ? null : status;
    applyFilters();
};

const posOptions = [
    { key: 'adjective', label: 'Adjective (Sifat)', icon: '🎨' },
    { key: 'adverb', label: 'Adverb (Keterangan)', icon: '🧭' },
    { key: 'conjunction', label: 'Conjunction (Hubung)', icon: '🔗' },
    { key: 'determiner', label: 'Determiner', icon: '🎯' },
    { key: 'exclamation', label: 'Exclamation (Seruan)', icon: '💬' },
    { key: 'noun', label: 'Noun (Benda)', icon: '📦' },
    { key: 'number', label: 'Number (Angka)', icon: '🔢' },
    { key: 'preposition', label: 'Preposition (Depan)', icon: '📍' },
    { key: 'pronoun', label: 'Pronoun (Ganti)', icon: '👤' },
    { key: 'verb', label: 'Verb (Kerja)', icon: '⚡' },
];

// Listen to Inertia visit events for instant responsiveness
let removeStartListener;
let removeFinishListener;

onMounted(() => {
    removeStartListener = router.on('start', () => {
        isLoading.value = true;
    });
    removeFinishListener = router.on('finish', () => {
        isLoading.value = false;
    });
});

onUnmounted(() => {
    if (removeStartListener) removeStartListener();
    if (removeFinishListener) removeFinishListener();
});

const getCefrBadgeClass = (level) => {
    switch (level) {
        case 'A1': return 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30';
        case 'A2': return 'bg-sky-500/15 text-sky-400 border-sky-500/30';
        case 'B1': return 'bg-purple-500/15 text-purple-400 border-purple-500/30';
        case 'B2': return 'bg-amber-500/15 text-amber-400 border-amber-500/30';
        case 'C1': return 'bg-rose-500/15 text-rose-400 border-rose-500/30';
        default: return 'bg-slate-500/15 text-slate-400 border-slate-500/30';
    }
};

const getPosBadgeClass = (pos) => {
    switch (pos) {
        case 'noun': return 'bg-blue-500/15 text-blue-400 border-blue-500/30';
        case 'verb': return 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30';
        case 'adjective': return 'bg-amber-500/15 text-amber-400 border-amber-500/30';
        case 'adverb': return 'bg-purple-500/15 text-purple-400 border-purple-500/30';
        case 'pronoun': return 'bg-cyan-500/15 text-cyan-400 border-cyan-500/30';
        case 'preposition': return 'bg-teal-500/15 text-teal-400 border-teal-500/30';
        case 'conjunction': return 'bg-indigo-500/15 text-indigo-400 border-indigo-500/30';
        case 'determiner': return 'bg-pink-500/15 text-pink-400 border-pink-500/30';
        case 'number': return 'bg-orange-500/15 text-orange-400 border-orange-500/30';
        case 'exclamation': return 'bg-rose-500/15 text-rose-400 border-rose-500/30';
        default: return 'bg-slate-500/15 text-slate-400 border-slate-500/30';
    }
};

const getStatusBadge = (word) => {
    const hasMastered = word.senses?.some(s => s.progress?.some(p => p.status === 'mastered'));
    if (hasMastered) return { text: 'Dikuasai', class: 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30' };

    const hasLearning = word.senses?.some(s => s.progress?.some(p => p.status === 'learning' || p.status === 'weak'));
    if (hasLearning) return { text: 'Belajar', class: 'bg-indigo-500/20 text-indigo-300 border-indigo-500/30' };

    return { text: 'Baru', class: 'bg-slate-800 text-slate-400 border-slate-700/50' };
};
</script>

<template>
    <Head title="Pokédex Kosakata">
        <meta head-key="description" name="description" content="Jelajahi dan cari ribuan kosakata bahasa Inggris dari level CEFR A1 hingga C2 lengkap dengan arti bahasa Indonesia, definisi, dan audio native." />
        <meta head-key="og:title" property="og:title" content="Pokédex Kosakata — VOCAB" />
        <meta head-key="og:description" property="og:description" content="Jelajahi dan cari ribuan kosakata bahasa Inggris dari level CEFR A1 hingga C2 lengkap dengan arti bahasa Indonesia, definisi, dan audio native." />
    </Head>

    <AuthenticatedLayout>
        <div class="space-y-4 sm:space-y-6">
            <!-- 1. Header Hero & Quick Statistics -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <div class="inline-flex items-center space-x-1.5 px-3 py-1 rounded-full bg-sky-500/10 border border-sky-500/20 text-sky-400 text-xs font-semibold mb-1 sm:mb-1.5">
                        <span>📖</span>
                        <span>Katalog Kosakata Oxford</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                        Pokédex Kosakata
                    </h1>
                    <p class="text-slate-400 text-xs sm:text-sm mt-0.5 sm:mt-1 max-w-xl leading-relaxed">
                        Katalog kata bahasa Inggris dengan arti Indonesia, transkripsi fonetik IPA, audio pelafalan asli, dan level CEFR.
                    </p>
                </div>

                <!-- Stats Counters -->
                <div class="grid grid-cols-3 gap-2 sm:gap-3">
                    <div class="px-3 py-2 sm:px-4 sm:py-3 rounded-xl sm:rounded-2xl bg-slate-950/60 border border-slate-800 text-center">
                        <div class="text-lg sm:text-xl font-black text-white">{{ summary.totalWords }}</div>
                        <div class="text-[9px] sm:text-[10px] text-slate-400 font-semibold uppercase">Total</div>
                    </div>
                    <div class="px-3 py-2 sm:px-4 sm:py-3 rounded-xl sm:rounded-2xl bg-emerald-950/30 border border-emerald-500/20 text-center">
                        <div class="text-lg sm:text-xl font-black text-emerald-400">{{ summary.masteredWords }}</div>
                        <div class="text-[9px] sm:text-[10px] text-emerald-300 font-semibold uppercase">Dikuasai</div>
                    </div>
                    <div class="px-3 py-2 sm:px-4 sm:py-3 rounded-xl sm:rounded-2xl bg-indigo-950/30 border border-indigo-500/20 text-center">
                        <div class="text-lg sm:text-xl font-black text-indigo-400">{{ summary.learningWords }}</div>
                        <div class="text-[9px] sm:text-[10px] text-indigo-300 font-semibold uppercase">Belajar</div>
                    </div>
                </div>
            </div>

            <!-- 2. Search Bar, Voice Selector & Horizontal Filter Controls -->
            <div class="p-3.5 sm:p-5 rounded-2xl bg-slate-900/60 border border-slate-800 space-y-3">
                <!-- Search Input & Voice Selector Row -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 sm:gap-2.5">
                    <!-- Search Input -->
                    <div class="relative flex-1">
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari kata Inggris atau arti Indonesia..."
                            class="w-full h-10 sm:h-11 pl-9 sm:pl-10 pr-9 rounded-xl bg-slate-950/90 border border-slate-700/60 text-white placeholder-slate-500 text-xs sm:text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-colors"
                        />
                        <svg class="w-4 h-4 sm:w-5 sm:h-5 text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <button
                            v-if="search"
                            @click="search = ''"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white text-xs px-1.5 py-0.5 rounded bg-slate-800 cursor-pointer"
                        >
                            ✕
                        </button>
                    </div>

                    <!-- Voice Selector Dropdown with test button -->
                    <VoiceSelector />
                </div>

                <!-- CEFR Pills (Horizontally swipeable for mobile thumbs) -->
                <div class="flex items-center space-x-1.5 overflow-x-auto no-scrollbar py-0.5 -mx-1 px-1">
                    <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider shrink-0 mr-1">CEFR:</span>
                    <button
                        @click="filterByCefr(null)"
                        :class="[
                            'px-3 py-1 rounded-full text-xs font-semibold shrink-0 whitespace-nowrap transition-all flex items-center cursor-pointer',
                            selectedCefr === null
                                ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30'
                                : 'bg-slate-800/80 text-slate-400 hover:text-white hover:bg-slate-700'
                        ]"
                    >
                        <span v-if="selectedCefr === null && isLoading" class="inline-block w-1.5 h-1.5 rounded-full bg-white animate-ping mr-1.5"></span>
                        Semua Level
                    </button>
                    <button
                        v-for="level in ['A1', 'A2', 'B1', 'B2', 'C1']"
                        :key="level"
                        @click="filterByCefr(level)"
                        :class="[
                            'px-3 py-1 rounded-full text-xs font-bold shrink-0 whitespace-nowrap transition-all border flex items-center cursor-pointer',
                            selectedCefr === level
                                ? 'bg-indigo-600 text-white border-indigo-500 shadow-md shadow-indigo-600/30'
                                : [getCefrBadgeClass(level), 'hover:opacity-80']
                        ]"
                    >
                        <span v-if="selectedCefr === level && isLoading" class="inline-block w-1.5 h-1.5 rounded-full bg-white animate-ping mr-1.5"></span>
                        {{ level }}
                    </button>
                </div>

                <!-- POS / Tipe (Part of Speech) Dropdown -->
                <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3 pt-2 border-t border-slate-800/60">
                    <label for="pos-filter" class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider shrink-0">
                        Tipe (Part of Speech):
                    </label>
                    <div class="relative w-full sm:w-72">
                        <select
                            id="pos-filter"
                            v-model="selectedPos"
                            @change="applyFilters"
                            class="w-full h-9 sm:h-10 pl-3 pr-8 rounded-xl text-xs sm:text-sm font-medium transition-colors cursor-pointer appearance-none"
                            :class="selectedPos
                                ? 'bg-indigo-950/40 border border-indigo-500/60 text-indigo-200 focus:border-indigo-400 focus:ring-1 focus:ring-indigo-400'
                                : 'bg-slate-950/90 border border-slate-700/60 hover:border-slate-600 text-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500'"
                        >
                            <option :value="null" class="bg-slate-900 text-slate-300">
                                Semua Tipe (Part of Speech)
                            </option>
                            <option
                                v-for="item in posOptions"
                                :key="item.key"
                                :value="item.key"
                                class="bg-slate-900 text-slate-100 py-1"
                            >
                                {{ item.icon }} {{ item.label }}
                            </option>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2.5 text-slate-400">
                            <span v-if="selectedPos && isLoading" class="inline-block w-1.5 h-1.5 rounded-full bg-indigo-400 animate-ping mr-1"></span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>
                    </div>

                    <button
                        v-if="selectedPos"
                        type="button"
                        @click="selectedPos = null; applyFilters();"
                        class="inline-flex items-center gap-1 text-[11px] text-slate-400 hover:text-white px-2 py-1 rounded-lg bg-slate-800/60 hover:bg-slate-800 transition-colors cursor-pointer w-fit"
                        title="Reset pilihan tipe"
                    >
                        <span>✕</span>
                        <span>Reset Tipe</span>
                    </button>
                </div>

                <!-- Status Pills & Reset Row (Horizontally swipeable) -->
                <div class="flex items-center space-x-1.5 overflow-x-auto no-scrollbar py-0.5 -mx-1 px-1 pt-2 border-t border-slate-800/60">
                    <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider shrink-0 mr-1">Status:</span>
                    <button
                        @click="filterByStatus(null)"
                        :class="[
                            'px-3 py-1 rounded-full text-xs font-medium shrink-0 whitespace-nowrap transition-all flex items-center cursor-pointer',
                            selectedStatus === null
                                ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30'
                                : 'bg-slate-800/80 text-slate-400 hover:text-white hover:bg-slate-700'
                        ]"
                    >
                        <span v-if="selectedStatus === null && isLoading" class="inline-block w-1.5 h-1.5 rounded-full bg-white animate-ping mr-1.5"></span>
                        Semua
                    </button>
                    <button
                        v-for="st in [
                            { key: 'mastered', label: '🏆 Dikuasai' },
                            { key: 'learning', label: '📖 Belajar' },
                            { key: 'unseen', label: '✨ Baru' }
                        ]"
                        :key="st.key"
                        @click="filterByStatus(st.key)"
                        :class="[
                            'px-3 py-1 rounded-full text-xs font-medium shrink-0 whitespace-nowrap transition-all flex items-center cursor-pointer',
                            selectedStatus === st.key
                                ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30'
                                : 'bg-slate-800/80 text-slate-400 hover:text-white hover:bg-slate-700'
                        ]"
                    >
                        <span v-if="selectedStatus === st.key && isLoading" class="inline-block w-1.5 h-1.5 rounded-full bg-white animate-ping mr-1.5"></span>
                        {{ st.label }}
                    </button>

                    <!-- Reset button pill -->
                    <button
                        v-if="selectedCefr || selectedPos || selectedStatus || search"
                        @click="search = ''; selectedCefr = null; selectedPos = null; selectedStatus = null; applyFilters();"
                        class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-500/15 border border-rose-500/30 text-rose-300 hover:bg-rose-500/25 shrink-0 whitespace-nowrap ml-auto transition-colors cursor-pointer"
                    >
                        ✕ Reset Filter
                    </button>
                </div>
            </div>

            <!-- 3. Toolbar Row: Result Count & Global Expand/Collapse Toggle Button -->
            <div v-if="words.data && words.data.length > 0" class="flex items-center justify-between gap-2 px-1">
                <span class="text-xs font-medium text-slate-400">
                    Menampilkan <strong class="text-slate-200">{{ words.data.length }}</strong> kata di halaman ini
                </span>

                <button
                    type="button"
                    @click="toggleExpandAll"
                    class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border transition-all cursor-pointer shadow-sm active:scale-95"
                    :class="isAllExpanded
                        ? 'bg-indigo-600/25 border-indigo-500/40 text-indigo-300 hover:bg-indigo-600/35'
                        : 'bg-slate-900 border-slate-800 text-slate-300 hover:text-white hover:bg-slate-800'"
                >
                    <span>{{ isAllExpanded ? '⊟' : '⊞' }}</span>
                    <span>{{ isAllExpanded ? 'Ciutkan Semua' : 'Buka Semua Contoh Kalimat' }}</span>
                </button>
            </div>

            <!-- 4. Word Cards Grid or Loading Skeleton Component -->
            <transition name="fade" mode="out-in">
                <!-- Loading Skeleton Section -->
                <div v-if="isLoading" key="loading">
                    <PokedexSkeleton :count="12" />
                </div>

                <!-- Word Cards Grid with Inline Expand/Collapse -->
                <div
                    v-else-if="words.data && words.data.length > 0"
                    key="cards"
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4 items-stretch"
                >
                    <div
                        v-for="word in words.data"
                        :key="word.id"
                        class="p-4 sm:p-5 rounded-2xl bg-slate-900/60 border border-slate-800/80 hover:border-indigo-500/40 transition-all duration-200 flex flex-col justify-between h-full group shadow-lg shadow-black/20"
                    >
                        <div class="space-y-3 flex-1 flex flex-col">
                            <!-- Card Header: Headword, Audio, IPA, Clarification & Status Badge -->
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="flex items-center space-x-2">
                                        <h3 class="text-base sm:text-lg font-bold text-white group-hover:text-indigo-300 transition-colors">
                                            {{ word.clean_word }}
                                        </h3>
                                        <AudioButton :word="word.clean_word" size="sm" />
                                    </div>
                                    <div v-if="word.ipa" class="text-[11px] font-mono text-indigo-300/90 mt-0.5">
                                        {{ word.ipa }}
                                    </div>
                                    <div v-if="word.clarification" class="text-[11px] text-slate-500 italic mt-0.5">
                                        ({{ word.clarification }})
                                    </div>
                                </div>
                                <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0', getStatusBadge(word).class]">
                                    {{ getStatusBadge(word).text }}
                                </span>
                            </div>

                            <!-- Senses List -->
                            <div class="space-y-3 flex-1 flex flex-col">
                                <div
                                    v-for="(sense, sIdx) in word.senses"
                                    :key="sense.id || sIdx"
                                    class="space-y-1.5 text-xs"
                                >
                                    <div class="flex items-center space-x-1.5">
                                        <span :class="['px-1.5 py-0.2 rounded text-[9px] sm:text-[10px] font-bold border', getCefrBadgeClass(sense.cefr)]">
                                            {{ sense.cefr }}
                                        </span>
                                        <span class="text-slate-400 italic font-medium text-[11px]">{{ sense.pos }}</span>
                                    </div>

                                    <!-- Arti Indonesia -->
                                    <p class="text-slate-200 font-semibold text-xs sm:text-sm leading-snug">
                                        {{ sense.meaning_id }}
                                    </p>

                                    <!-- Definisi Indonesia Langsung di Bawah Arti (Italic) -->
                                    <p
                                        v-if="sense.definition_id"
                                        class="text-xs text-slate-400 italic leading-relaxed"
                                    >
                                        {{ sense.definition_id }}
                                    </p>

                                    <!-- Bagian Expandable: Contoh Kalimat Langsung di Card -->
                                    <div
                                        v-if="isExpanded(word.id) && sense.example_en"
                                        class="space-y-2 pt-2 border-t border-slate-800/80 animate-fade-in"
                                    >
                                        <!-- Contoh Kalimat Bahasa Inggris & Terjemahan -->
                                        <div
                                            class="p-2.5 rounded-xl bg-indigo-950/30 border border-indigo-500/20 space-y-1"
                                        >
                                            <div class="flex items-center justify-between">
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-400">
                                                    📖 Contoh Kalimat
                                                </span>
                                                <AudioButton :word="sense.example_en" size="sm" />
                                            </div>
                                            <p class="text-xs text-indigo-100 italic font-medium leading-relaxed font-sans">
                                                "{{ sense.example_en }}"
                                            </p>
                                            <p v-if="sense.example_id" class="text-slate-400 text-[11px] leading-snug">
                                                ➔ {{ sense.example_id }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Footer: Tombol Expand / Collapse Contoh Kalimat -->
                        <button
                            type="button"
                            @click="toggleExpand(word.id)"
                            class="mt-3.5 pt-2.5 border-t border-slate-800/60 w-full flex items-center justify-between text-[11px] font-medium transition-colors cursor-pointer"
                            :class="isExpanded(word.id) ? 'text-indigo-300 hover:text-indigo-200' : 'text-slate-400 hover:text-slate-200'"
                        >
                            <span v-if="isExpanded(word.id)" class="flex items-center gap-1 font-semibold">
                                <span>Ciutkan</span>
                            </span>
                            <span v-else class="flex items-center gap-1">
                                <span>Lihat contoh kalimat</span>
                            </span>
                            <span
                                class="inline-block transition-transform duration-200 font-bold"
                                :class="isExpanded(word.id) ? 'rotate-180 text-indigo-400' : 'text-slate-500'"
                            >
                                ▾
                            </span>
                        </button>
                    </div>
                </div>

                <!-- Empty State -->
                <div
                    v-else
                    key="empty"
                    class="p-8 sm:p-12 rounded-2xl bg-slate-900/40 border border-slate-800 text-center space-y-3"
                >
                    <div class="text-4xl">🔍</div>
                    <h3 class="text-base font-bold text-white">Tidak ada kata yang cocok</h3>
                    <p class="text-slate-400 text-xs max-w-sm mx-auto">
                        Coba ubah kata kunci pencarian atau reset filter level CEFR Anda.
                    </p>
                    <button
                        @click="search = ''; selectedCefr = null; selectedStatus = null; applyFilters();"
                        class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-medium text-xs hover:bg-indigo-500 transition-colors cursor-pointer"
                    >
                        Reset Pencarian
                    </button>
                </div>
            </transition>

            <!-- 5. Pagination Controls (Dual Mode: Mobile Prev/Next & Desktop Numbers) -->
            <div v-if="!isLoading && words.links && words.links.length > 3" class="pt-4 pb-8 sm:pb-4">
                <!-- Mobile Pagination: Compact Prev/Next Bar -->
                <div class="flex sm:hidden items-center justify-between px-1">
                    <button
                        v-if="words.prev_page_url"
                        @click="goToPage(words.prev_page_url)"
                        class="px-3.5 py-2 rounded-xl bg-slate-900 border border-slate-800 text-slate-200 text-xs font-semibold active:bg-slate-800 transition-colors"
                    >
                        ← Sebelumnya
                    </button>
                    <span v-else class="px-3.5 py-2 rounded-xl bg-slate-950/40 text-slate-600 text-xs font-semibold cursor-not-allowed">
                        ← Sebelumnya
                    </span>

                    <span class="text-xs text-slate-400 font-medium">
                        {{ words.current_page }} / {{ words.last_page }}
                    </span>

                    <button
                        v-if="words.next_page_url"
                        @click="goToPage(words.next_page_url)"
                        class="px-3.5 py-2 rounded-xl bg-slate-900 border border-slate-800 text-slate-200 text-xs font-semibold active:bg-slate-800 transition-colors"
                    >
                        Berikutnya →
                    </button>
                    <span v-else class="px-3.5 py-2 rounded-xl bg-slate-950/40 text-slate-600 text-xs font-semibold cursor-not-allowed">
                        Berikutnya →
                    </span>
                </div>

                <!-- Desktop Pagination: Full Numbered Buttons -->
                <div class="hidden sm:flex items-center justify-center space-x-1 pt-4">
                    <template v-for="(link, key) in words.links" :key="key">
                        <button
                            v-if="link.url"
                            @click="goToPage(link.url)"
                            v-html="link.label"
                            :class="[
                                'px-3.5 py-1.5 rounded-lg text-xs font-medium transition-colors',
                                link.active
                                    ? 'bg-indigo-600 text-white font-bold shadow-md shadow-indigo-600/30'
                                    : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800 border border-slate-800'
                            ]"
                        ></button>
                        <span
                            v-else
                            v-html="link.label"
                            class="px-3 py-1.5 text-xs text-slate-600"
                        ></span>
                    </template>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.15s ease-out;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(-4px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-fade-in {
    animation: fadeIn 0.2s ease-out forwards;
}
</style>
