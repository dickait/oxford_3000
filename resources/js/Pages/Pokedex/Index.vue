<script setup>
import { ref, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AudioButton from '@/Components/AudioButton.vue';
import Modal from '@/Components/Modal.vue';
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

// Filter actions
const applyFilters = () => {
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
        }
    );
};

let searchTimeout = null;
watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 400);
});

const filterByCefr = (level) => {
    selectedCefr.value = selectedCefr.value === level ? null : level;
    applyFilters();
};

const filterByStatus = (status) => {
    selectedStatus.value = selectedStatus.value === status ? null : status;
    applyFilters();
};

const getCefrBadgeClass = (level) => {
    switch (level) {
        case 'A1': return 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30';
        case 'A2': return 'bg-sky-500/15 text-sky-400 border-sky-500/30';
        case 'B1': return 'bg-purple-500/15 text-purple-400 border-purple-500/30';
        case 'B2': return 'bg-amber-500/15 text-amber-400 border-amber-500/30';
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
        <div class="space-y-6">
            <!-- 1. Header & Quick Summary Banner -->
            <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                <div>
                    <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-sky-500/15 border border-sky-500/30 text-sky-300 text-xs font-semibold mb-2">
                        <span>📚</span>
                        <span>Katalog Kosakata Resmi Oxford 3000</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                        Pokédex Kosakata
                    </h1>
                    <p class="text-slate-400 text-xs sm:text-sm mt-1 max-w-xl">
                        Jelajahi 3.000 kata dasar terpenting dalam bahasa Inggris. Cari arti, dengarkan pelafalan audio, dan telusuri contoh kalimat.
                    </p>
                </div>

                <!-- Stats Counters -->
                <div class="grid grid-cols-3 gap-3">
                    <div class="px-4 py-3 rounded-2xl bg-slate-950/60 border border-slate-800 text-center">
                        <div class="text-xl font-bold text-white">{{ summary.totalWords }}</div>
                        <div class="text-[10px] text-slate-400 font-semibold uppercase">Total Kata</div>
                    </div>
                    <div class="px-4 py-3 rounded-2xl bg-emerald-950/30 border border-emerald-500/20 text-center">
                        <div class="text-xl font-bold text-emerald-400">{{ summary.masteredWords }}</div>
                        <div class="text-[10px] text-emerald-300 font-semibold uppercase">Dikuasai</div>
                    </div>
                    <div class="px-4 py-3 rounded-2xl bg-indigo-950/30 border border-indigo-500/20 text-center">
                        <div class="text-xl font-bold text-indigo-400">{{ summary.learningWords }}</div>
                        <div class="text-[10px] text-indigo-300 font-semibold uppercase">Belajar</div>
                    </div>
                </div>
            </div>

            <!-- 2. Search Bar & Filter Controls -->
            <div class="p-4 sm:p-6 rounded-2xl bg-slate-900/60 border border-slate-800 space-y-4">
                <div class="flex flex-col sm:flex-row items-center gap-3">
                    <!-- Live Search Input -->
                    <div class="relative w-full sm:flex-1">
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari kata Inggris atau arti Indonesia (contoh: achieve, bank, mencapai)..."
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-950/80 border border-slate-700/60 text-white placeholder-slate-500 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-colors"
                        />
                        <svg class="w-5 h-5 text-slate-500 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <button
                            v-if="search"
                            @click="search = ''"
                            class="absolute right-3 top-2.5 text-slate-400 hover:text-white text-xs px-1.5 py-0.5 rounded bg-slate-800"
                        >
                            ✕
                        </button>
                    </div>

                    <!-- Reset Filters Button if any active -->
                    <button
                        v-if="selectedCefr || selectedStatus || search"
                        @click="search = ''; selectedCefr = null; selectedStatus = null; applyFilters();"
                        class="text-xs text-slate-400 hover:text-white px-3 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 transition-colors"
                    >
                        Reset Filter
                    </button>
                </div>

                <!-- CEFR Pills -->
                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-800/80">
                    <span class="text-xs font-semibold text-slate-400 mr-1">Level CEFR:</span>
                    <button
                        @click="filterByCefr(null)"
                        :class="[
                            'px-3 py-1 rounded-full text-xs font-semibold transition-all',
                            selectedCefr === null
                                ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30'
                                : 'bg-slate-800/80 text-slate-400 hover:text-white hover:bg-slate-700'
                        ]"
                    >
                        Semua Level
                    </button>
                    <button
                        v-for="level in ['A1', 'A2', 'B1', 'B2']"
                        :key="level"
                        @click="filterByCefr(level)"
                        :class="[
                            'px-3 py-1 rounded-full text-xs font-bold transition-all border',
                            selectedCefr === level
                                ? 'bg-indigo-600 text-white border-indigo-500 shadow-md shadow-indigo-600/30'
                                : [getCefrBadgeClass(level), 'hover:opacity-80']
                        ]"
                    >
                        {{ level }}
                    </button>

                    <div class="h-4 w-[1px] bg-slate-700 mx-2 hidden sm:block"></div>

                    <!-- Status Filter Pills -->
                    <span class="text-xs font-semibold text-slate-400 mr-1 hidden sm:inline">Status:</span>
                    <button
                        v-for="st in [
                            { key: 'mastered', label: '🏆 Dikuasai' },
                            { key: 'learning', label: '📖 Sedang Belajar' },
                            { key: 'unseen', label: '✨ Belum Dipelajari' }
                        ]"
                        :key="st.key"
                        @click="filterByStatus(st.key)"
                        :class="[
                            'px-3 py-1 rounded-full text-xs font-medium transition-all',
                            selectedStatus === st.key
                                ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30'
                                : 'bg-slate-800/80 text-slate-400 hover:text-white hover:bg-slate-700'
                        ]"
                    >
                        {{ st.label }}
                    </button>
                </div>
            </div>

            <!-- 3. Word Cards Grid -->
            <div v-if="words.data && words.data.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                <div
                    v-for="word in words.data"
                    :key="word.id"
                    @click="openDetail(word)"
                    class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800/80 hover:border-indigo-500/40 hover:bg-slate-900/90 transition-all duration-200 cursor-pointer flex flex-col justify-between group shadow-lg shadow-black/20 hover:scale-[1.01]"
                >
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center space-x-2">
                                    <h3 class="text-lg font-bold text-white group-hover:text-indigo-300 transition-colors">
                                        {{ word.clean_word }}
                                    </h3>
                                    <AudioButton :word="word.clean_word" size="sm" />
                                </div>
                                <div v-if="word.clarification" class="text-[11px] text-slate-500 italic">
                                    ({{ word.clarification }})
                                </div>
                            </div>
                            <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold border', getStatusBadge(word).class]">
                                {{ getStatusBadge(word).text }}
                            </span>
                        </div>

                        <!-- Senses Preview -->
                        <div class="mt-3 space-y-2">
                            <div
                                v-for="sense in word.senses"
                                :key="sense.id"
                                class="text-xs"
                            >
                                <div class="flex items-center space-x-1.5">
                                    <span :class="['px-1.5 py-0.2 rounded text-[10px] font-bold border', getCefrBadgeClass(sense.cefr)]">
                                        {{ sense.cefr }}
                                    </span>
                                    <span class="text-slate-400 italic font-medium text-[11px]">{{ sense.pos }}</span>
                                </div>
                                <p class="text-slate-200 font-medium mt-0.5 line-clamp-1">
                                    {{ sense.meaning_id }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-800/60 flex items-center justify-between text-[11px] text-slate-400 group-hover:text-indigo-400 transition-colors">
                        <span>Lihat detail & contoh</span>
                        <span>➔</span>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-else class="p-12 rounded-2xl bg-slate-900/40 border border-slate-800 text-center space-y-3">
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

            <!-- 4. Pagination Controls -->
            <div v-if="words.links && words.links.length > 3" class="flex items-center justify-center space-x-1 pt-4">
                <template v-for="(link, key) in words.links" :key="key">
                    <button
                        v-if="link.url"
                        @click="router.visit(link.url, { preserveScroll: true })"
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

        <!-- 5. Word Detail Modal Popup -->
        <Modal :show="isModalOpen" @close="closeModal" max-width="2xl">
            <div v-if="activeWord" class="p-6 sm:p-8 bg-slate-900 text-slate-100 rounded-2xl space-y-6">
                <!-- Modal Header -->
                <div class="flex items-start justify-between pb-4 border-b border-slate-800">
                    <div>
                        <div class="flex items-center space-x-3">
                            <h2 class="text-3xl font-black text-white tracking-tight">{{ activeWord.clean_word }}</h2>
                            <AudioButton :word="activeWord.clean_word" size="md" />
                        </div>
                        <p v-if="activeWord.clarification" class="text-xs text-slate-400 italic mt-0.5">
                            Konteks / Pembeda: {{ activeWord.clarification }}
                        </p>
                    </div>
                    <button
                        @click="closeModal"
                        class="w-8 h-8 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white flex items-center justify-center transition-colors"
                    >
                        ✕
                    </button>
                </div>

                <!-- Senses Detail List -->
                <div class="space-y-5 max-h-[60vh] overflow-y-auto pr-2">
                    <div
                        v-for="(sense, idx) in activeWord.senses"
                        :key="sense.id"
                        class="p-4 rounded-xl bg-slate-950/60 border border-slate-800 space-y-3"
                    >
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-2">
                                <span class="text-xs font-bold text-slate-400 uppercase">Makna #{{ idx + 1 }}</span>
                                <span class="text-xs font-semibold text-indigo-400 italic">{{ sense.pos }}</span>
                            </div>
                            <span :class="['px-2 py-0.5 rounded-full text-xs font-bold border', getCefrBadgeClass(sense.cefr)]">
                                Level {{ sense.cefr }}
                            </span>
                        </div>

                        <!-- Meaning & Definition -->
                        <div>
                            <div class="text-base font-bold text-white">{{ sense.meaning_id }}</div>
                            <p v-if="sense.definition_id" class="text-xs text-slate-400 mt-1 leading-relaxed">
                                {{ sense.definition_id }}
                            </p>
                        </div>

                        <!-- Examples -->
                        <div class="pt-2.5 border-t border-slate-800/80 space-y-1">
                            <div class="flex items-center space-x-2">
                                <span class="text-[11px] font-bold text-slate-400 uppercase">Contoh:</span>
                                <AudioButton :word="sense.example_en" size="sm" />
                            </div>
                            <p class="text-xs text-slate-200 italic">"{{ sense.example_en }}"</p>
                            <p class="text-xs text-slate-400">➔ {{ sense.example_id }}</p>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="pt-4 border-t border-slate-800 flex justify-end">
                    <button
                        @click="closeModal"
                        class="px-5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-medium text-xs transition-colors"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
