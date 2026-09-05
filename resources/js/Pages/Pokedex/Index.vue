<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AudioButton from '@/Components/AudioButton.vue';
import Modal from '@/Components/Modal.vue';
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
        default: () => ({ search: '', cefr: null, status: null }),
    },
    summary: {
        type: Object,
        required: true,
    },
});

const search = ref(props.filters.search || '');
const selectedCefr = ref(props.filters.cefr || null);
const selectedStatus = ref(props.filters.status || null);
const isLoading = ref(false);

// Modal state
const isModalOpen = ref(false);
const activeWord = ref(null);

const openDetail = (word) => {
    activeWord.value = word;
    isModalOpen.value = true;
};

const closeModal = () => {
    isModalOpen.value = false;
    activeWord.value = null;
};

// Filter actions with Partial Reload & Instant Loading state
const applyFilters = () => {
    isLoading.value = true;
    router.get(
        route('pokedex'),
        {
            search: search.value || undefined,
            cefr: selectedCefr.value || undefined,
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

const filterByCefr = (level) => {
    selectedCefr.value = selectedCefr.value === level ? null : level;
    applyFilters();
};

const filterByStatus = (status) => {
    selectedStatus.value = selectedStatus.value === status ? null : status;
    applyFilters();
};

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

const getStatusBadge = (word) => {
    // Cek apakah ada sense yang mastered atau learning
    const hasMastered = word.senses?.some(s => s.progress?.some(p => p.status === 'mastered'));
    if (hasMastered) return { text: 'Dikuasai', class: 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30' };

    const hasLearning = word.senses?.some(s => s.progress?.some(p => p.status === 'learning' || p.status === 'weak'));
    if (hasLearning) return { text: 'Belajar', class: 'bg-indigo-500/20 text-indigo-300 border-indigo-500/30' };

    return { text: 'Baru', class: 'bg-slate-800 text-slate-400 border-slate-700/50' };
};
</script>

<template>
    <Head title="Pokédex Kosakata Oxford 3000" />

    <AuthenticatedLayout>
        <div class="space-y-4 sm:space-y-6">
            <!-- 1. Header & Quick Summary Banner -->
            <div class="rounded-2xl sm:rounded-3xl bg-slate-900/80 border border-slate-800 p-4 sm:p-6 lg:p-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4 sm:gap-6 shadow-xl shadow-black/20">
                <div>
                    <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 sm:px-3 sm:py-1 rounded-full bg-sky-500/15 border border-sky-500/30 text-sky-300 text-[11px] sm:text-xs font-semibold mb-1.5 sm:mb-2">
                        <span>📚</span>
                        <span>Oxford 3000</span>
                    </div>
                    <h1 class="text-xl sm:text-3xl font-extrabold text-white tracking-tight">
                        Pokédex Kosakata
                    </h1>
                    <p class="text-slate-400 text-xs sm:text-sm mt-0.5 sm:mt-1 max-w-xl leading-relaxed">
                        Katalog 3.000 kata dasar bahasa Inggris dengan arti Indonesia, audio pelafalan asli, dan level CEFR.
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
                            'px-3 py-1 rounded-full text-xs font-semibold shrink-0 whitespace-nowrap transition-all flex items-center',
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
                            'px-3 py-1 rounded-full text-xs font-bold shrink-0 whitespace-nowrap transition-all border flex items-center',
                            selectedCefr === level
                                ? 'bg-indigo-600 text-white border-indigo-500 shadow-md shadow-indigo-600/30'
                                : [getCefrBadgeClass(level), 'hover:opacity-80']
                        ]"
                    >
                        <span v-if="selectedCefr === level && isLoading" class="inline-block w-1.5 h-1.5 rounded-full bg-white animate-ping mr-1.5"></span>
                        {{ level }}
                    </button>
                </div>

                <!-- Status Pills & Reset Row (Horizontally swipeable) -->
                <div class="flex items-center space-x-1.5 overflow-x-auto no-scrollbar py-0.5 -mx-1 px-1 pt-2 border-t border-slate-800/60">
                    <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider shrink-0 mr-1">Status:</span>
                    <button
                        @click="filterByStatus(null)"
                        :class="[
                            'px-3 py-1 rounded-full text-xs font-medium shrink-0 whitespace-nowrap transition-all flex items-center',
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
                            'px-3 py-1 rounded-full text-xs font-medium shrink-0 whitespace-nowrap transition-all flex items-center',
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
                        v-if="selectedCefr || selectedStatus || search"
                        @click="search = ''; selectedCefr = null; selectedStatus = null; applyFilters();"
                        class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-500/15 border border-rose-500/30 text-rose-300 hover:bg-rose-500/25 shrink-0 whitespace-nowrap ml-auto transition-colors"
                    >
                        ✕ Reset Filter
                    </button>
                </div>
            </div>

            <!-- 3. Word Cards Grid or Loading Skeleton Component -->
            <transition name="fade" mode="out-in">
                <!-- Loading Skeleton Section -->
                <div v-if="isLoading" key="loading">
                    <PokedexSkeleton :count="12" />
                </div>

                <!-- Word Cards Grid -->
                <div
                    v-else-if="words.data && words.data.length > 0"
                    key="cards"
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4"
                >
                    <div
                        v-for="word in words.data"
                        :key="word.id"
                        @click="openDetail(word)"
                        class="p-4 sm:p-5 rounded-2xl bg-slate-900/60 border border-slate-800/80 hover:border-indigo-500/40 hover:bg-slate-900/90 active:scale-[0.99] transition-all duration-150 cursor-pointer flex flex-col justify-between group shadow-lg shadow-black/20"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="flex items-center space-x-2">
                                        <h3 class="text-base sm:text-lg font-bold text-white group-hover:text-indigo-300 transition-colors">
                                            {{ word.clean_word }}
                                        </h3>
                                        <AudioButton :word="word.clean_word" size="sm" />
                                    </div>
                                    <div v-if="word.ipa" class="text-[11px] font-mono text-indigo-300/80">
                                        {{ word.ipa }}
                                    </div>
                                    <div v-if="word.clarification" class="text-[11px] text-slate-500 italic">
                                        ({{ word.clarification }})
                                    </div>
                                </div>
                                <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0', getStatusBadge(word).class]">
                                    {{ getStatusBadge(word).text }}
                                </span>
                            </div>

                            <!-- Senses Preview -->
                            <div class="mt-3 space-y-1.5">
                                <div
                                    v-for="sense in word.senses"
                                    :key="sense.id"
                                    class="text-xs"
                                >
                                    <div class="flex items-center space-x-1.5">
                                        <span :class="['px-1.5 py-0.2 rounded text-[9px] sm:text-[10px] font-bold border', getCefrBadgeClass(sense.cefr)]">
                                            {{ sense.cefr }}
                                        </span>
                                        <span class="text-slate-400 italic font-medium text-[11px]">{{ sense.pos }}</span>
                                    </div>
                                    <p class="text-slate-200 font-medium mt-0.5 line-clamp-1 text-xs">
                                        {{ sense.meaning_id }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 sm:mt-4 pt-2.5 border-t border-slate-800/60 flex items-center justify-between text-[11px] text-slate-400 group-hover:text-indigo-400 transition-colors">
                            <span>Lihat detail & contoh</span>
                            <span>➔</span>
                        </div>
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
                        class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-medium text-xs hover:bg-indigo-500 transition-colors"
                    >
                        Reset Pencarian
                    </button>
                </div>
            </transition>

            <!-- 4. Pagination Controls (Dual Mode: Mobile Prev/Next & Desktop Numbers) -->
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

        <!-- 5. Word Detail Modal Popup (Bottom Sheet on Mobile, Centered on Desktop) -->
        <Modal :show="isModalOpen" @close="closeModal" max-width="2xl">
            <div v-if="activeWord" class="p-4 sm:p-7 bg-slate-900 text-slate-100 rounded-2xl space-y-4 sm:space-y-6">
                <!-- Modal Header -->
                <div class="flex items-start justify-between pb-3 sm:pb-4 border-b border-slate-800">
                    <div>
                        <div class="flex items-center space-x-2.5">
                            <h2 class="text-2xl sm:text-3xl font-black text-white tracking-tight">{{ activeWord.clean_word }}</h2>
                            <AudioButton :word="activeWord.clean_word" size="md" />
                        </div>
                        <div v-if="activeWord.ipa || activeWord.pronunciation_id" class="flex items-center gap-2 mt-1">
                            <span v-if="activeWord.ipa" class="px-2 py-0.5 rounded-md bg-indigo-950/70 border border-indigo-500/30 text-indigo-300 font-mono text-xs">
                                {{ activeWord.ipa }}
                            </span>
                            <span v-if="activeWord.pronunciation_id" class="text-slate-400 text-xs italic">
                                ({{ activeWord.pronunciation_id }})
                            </span>
                        </div>
                        <p v-if="activeWord.clarification" class="text-xs text-slate-400 italic mt-0.5">
                            Konteks / Pembeda: {{ activeWord.clarification }}
                        </p>
                    </div>
                    <button
                        @click="closeModal"
                        class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white flex items-center justify-center transition-colors text-sm"
                    >
                        ✕
                    </button>
                </div>

                <!-- Senses Detail List -->
                <div class="space-y-3 sm:space-y-4 max-h-[60vh] overflow-y-auto pr-1">
                    <div
                        v-for="(sense, idx) in activeWord.senses"
                        :key="sense.id"
                        class="p-3.5 sm:p-4 rounded-xl bg-slate-950/60 border border-slate-800 space-y-2.5 sm:space-y-3"
                    >
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-2">
                                <span class="text-[11px] sm:text-xs font-bold text-slate-400 uppercase">Makna #{{ idx + 1 }}</span>
                                <span class="text-[11px] sm:text-xs font-semibold text-indigo-400 italic">{{ sense.pos }}</span>
                            </div>
                            <span :class="['px-2 py-0.5 rounded-full text-[11px] sm:text-xs font-bold border', getCefrBadgeClass(sense.cefr)]">
                                Level {{ sense.cefr }}
                            </span>
                        </div>

                        <!-- Meaning & Definition -->
                        <div>
                            <div class="text-sm sm:text-base font-bold text-white">{{ sense.meaning_id }}</div>
                            <p v-if="sense.definition_id" class="text-xs text-slate-400 mt-1 leading-relaxed">
                                {{ sense.definition_id }}
                            </p>
                        </div>

                        <!-- Examples -->
                        <div class="pt-2 border-t border-slate-800/80 space-y-1">
                            <div class="flex items-center space-x-2">
                                <span class="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase">Contoh:</span>
                                <AudioButton :word="sense.example_en" size="sm" />
                            </div>
                            <p class="text-xs text-slate-200 italic">"{{ sense.example_en }}"</p>
                            <p class="text-xs text-slate-400">➔ {{ sense.example_id }}</p>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="pt-3 sm:pt-4 border-t border-slate-800 flex justify-end">
                    <button
                        @click="closeModal"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-medium text-xs transition-colors text-center"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </Modal>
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
</style>
