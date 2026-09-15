<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AudioButton from '@/Components/AudioButton.vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    stages: {
        type: Array,
        default: () => [],
    },
    chapters: {
        type: Array,
        default: () => [],
    },
});

// Storage keys
const STORAGE_COMPLETED_KEY = 'vocab_foundation_completed';
const STORAGE_QUIZ_KEY = 'vocab_foundation_quiz_answers';

// Reactive states
const completedChapterIds = ref([]);
const quizAnswers = ref({});
const expandedChapterIds = ref(new Set([1])); // Chapter 1 opened by default
const activeStageFilter = ref('all');
const searchQuery = ref('');
const filterOnlyUncompleted = ref(false);
const showResetModal = ref(false);

// Load persisted state from localStorage on client
onMounted(() => {
    try {
        const savedCompleted = localStorage.getItem(STORAGE_COMPLETED_KEY);
        if (savedCompleted) {
            completedChapterIds.value = JSON.parse(savedCompleted);
        }

        const savedQuiz = localStorage.getItem(STORAGE_QUIZ_KEY);
        if (savedQuiz) {
            quizAnswers.value = JSON.parse(savedQuiz);
        }
    } catch (e) {
        console.warn('Gagal membaca storage progres fondasi:', e);
    }
});

// Persist completed chapters
const toggleChapterCompleted = (chapterId) => {
    const idx = completedChapterIds.value.indexOf(chapterId);
    if (idx > -1) {
        completedChapterIds.value.splice(idx, 1);
    } else {
        completedChapterIds.value.push(chapterId);
    }
    localStorage.setItem(STORAGE_COMPLETED_KEY, JSON.stringify(completedChapterIds.value));
};

// Handle quiz selection with multi-question support
const getChapterQuizzes = (chapter) => {
    if (Array.isArray(chapter.quizzes) && chapter.quizzes.length > 0) {
        return chapter.quizzes;
    }
    if (chapter.quiz) {
        return [chapter.quiz];
    }
    return [];
};

const getQuizKey = (chapterId, qIdx) => `${chapterId}_${qIdx}`;

const getQuizAnswer = (chapterId, qIdx) => {
    const key = getQuizKey(chapterId, qIdx);
    if (quizAnswers.value[key]) return quizAnswers.value[key];
    if (qIdx === 0 && quizAnswers.value[chapterId]) return quizAnswers.value[chapterId];
    return null;
};

const selectQuizOption = (chapterId, qIdx, option) => {
    const key = getQuizKey(chapterId, qIdx);
    quizAnswers.value[key] = {
        selectedId: option.id,
        isCorrect: Boolean(option.correct),
        feedback: option.feedback,
    };
    if (qIdx === 0) {
        quizAnswers.value[chapterId] = quizAnswers.value[key];
    }
    localStorage.setItem(STORAGE_QUIZ_KEY, JSON.stringify(quizAnswers.value));
};

const resetQuizOption = (chapterId, qIdx) => {
    const key = getQuizKey(chapterId, qIdx);
    delete quizAnswers.value[key];
    if (qIdx === 0) {
        delete quizAnswers.value[chapterId];
    }
    localStorage.setItem(STORAGE_QUIZ_KEY, JSON.stringify(quizAnswers.value));
};

const getChapterScore = (chapterId) => {
    let score = 0;
    for (let i = 0; i < 3; i++) {
        const ans = getQuizAnswer(chapterId, i);
        if (ans && ans.isCorrect) score++;
    }
    return score;
};

// Accordion toggle
const isChapterExpanded = (chapterId) => expandedChapterIds.value.has(chapterId);

const toggleChapterAccordion = (chapterId) => {
    const nextSet = new Set(expandedChapterIds.value);
    if (nextSet.has(chapterId)) {
        nextSet.delete(chapterId);
    } else {
        nextSet.add(chapterId);
    }
    expandedChapterIds.value = nextSet;
};

const expandAll = () => {
    const allVisible = filteredChapters.value.map((c) => c.id);
    expandedChapterIds.value = new Set(allVisible);
};

const collapseAll = () => {
    expandedChapterIds.value = new Set();
};

const nextChapter = (currentId) => {
    const nextItem = props.chapters.find((c) => c.id === currentId + 1);
    if (nextItem) {
        expandedChapterIds.value = new Set([...expandedChapterIds.value, nextItem.id]);
        setTimeout(() => {
            const el = document.getElementById(`chapter-card-${nextItem.id}`);
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }, 100);
    }
};

const resetAllProgress = () => {
    completedChapterIds.value = [];
    quizAnswers.value = {};
    localStorage.removeItem(STORAGE_COMPLETED_KEY);
    localStorage.removeItem(STORAGE_QUIZ_KEY);
    showResetModal.value = false;
};

// Filtering chapters
const filteredChapters = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.chapters.filter((chapter) => {
        // Stage filter
        if (activeStageFilter.value !== 'all' && chapter.stage_id !== Number(activeStageFilter.value)) {
            return false;
        }

        // Uncompleted filter
        if (filterOnlyUncompleted.value && completedChapterIds.value.includes(chapter.id)) {
            return false;
        }

        // Search query
        if (query) {
            const matchTitle = chapter.title?.toLowerCase().includes(query);
            const matchSubtitle = chapter.subtitle?.toLowerCase().includes(query);
            const matchProblem = chapter.problem?.toLowerCase().includes(query);
            const matchConcept = chapter.concept?.toLowerCase().includes(query);
            const matchKeywords = Array.isArray(chapter.keywords) && chapter.keywords.some((kw) => kw.toLowerCase().includes(query));
            return matchTitle || matchSubtitle || matchProblem || matchConcept || matchKeywords;
        }

        return true;
    });
});

// Group filtered chapters by stages
const groupedStages = computed(() => {
    return props.stages
        .map((stage) => {
            const stageChapters = filteredChapters.value.filter((c) => c.stage_id === stage.id);
            return {
                ...stage,
                chapters: stageChapters,
            };
        })
        .filter((stage) => stage.chapters.length > 0);
});

// Overall progress metrics
const totalChapters = computed(() => props.chapters.length || 18);
const completedCount = computed(() => completedChapterIds.value.length);
const progressPercent = computed(() => {
    if (totalChapters.value === 0) return 0;
    return Math.min(100, Math.round((completedCount.value / totalChapters.value) * 100));
});

const progressBadge = computed(() => {
    const pct = progressPercent.value;
    if (pct === 100) return { label: '👑 Fondasi Sempurna', class: 'text-amber-300 border-amber-500/40 bg-amber-500/10' };
    if (pct >= 66) return { label: '🔥 Hampir Tuntas', class: 'text-emerald-300 border-emerald-500/40 bg-emerald-500/10' };
    if (pct >= 33) return { label: '⚡ Membangun Intuisi', class: 'text-cyan-300 border-cyan-500/40 bg-cyan-500/10' };
    return { label: '🌱 Tahap Awal', class: 'text-indigo-300 border-indigo-500/40 bg-indigo-500/10' };
});

const formatText = (val) => {
    if (!val || typeof val !== 'string') return val;
    return val
        .replace(/\\?\$?\\(rightarrow|longrightarrow)\$?|-->/g, '→')
        .replace(/──►/g, '→');
};

const patternColorClass = (color) => {
    switch (color) {
        case 'amber':
            return 'bg-amber-500/15 text-amber-300 border-amber-500/30';
        case 'emerald':
            return 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30';
        case 'purple':
            return 'bg-purple-500/15 text-purple-300 border-purple-500/30';
        case 'cyan':
            return 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30';
        case 'rose':
            return 'bg-rose-500/15 text-rose-300 border-rose-500/30';
        case 'blue':
            return 'bg-blue-500/15 text-blue-300 border-blue-500/30';
        case 'slate':
            return 'bg-slate-700/30 text-slate-300 border-slate-600/40';
        default:
            return 'bg-slate-800 text-slate-200 border-slate-700';
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Fondasi Bahasa Inggris (18 Bab)" />

        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
            <!-- Hero Header Section -->
            <div class="relative overflow-hidden rounded-3xl border border-slate-800 bg-gradient-to-br from-slate-900 via-slate-900/90 to-slate-950 p-6 sm:p-8 shadow-2xl">
                <!-- Background Accent Glows -->
                <div class="absolute -top-24 -right-24 w-80 h-80 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-cyan-500/10 rounded-full blur-3xl pointer-events-none"></div>

                <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="space-y-3 max-w-2xl">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold tracking-wider uppercase border border-emerald-500/30 bg-emerald-500/10 text-emerald-400">
                            <span>🌱</span>
                            <span>Pilar Learn · Level A1 – B1</span>
                        </div>
                        <h1 class="text-3xl sm:text-4xl font-extrabold text-white tracking-tight">
                            Fondasi Bahasa Inggris
                        </h1>
                        <p class="text-slate-300 text-sm sm:text-base leading-relaxed">
                            Buku pegangan interaktif logika bahasa. Kuasai cara berpikir penutur asli, pola kalimat natural, dan tenses tanpa hafalan rumus kaku yang membingungkan.
                        </p>
                    </div>

                    <!-- Progress Summary Card -->
                    <div class="lg:w-80 w-full p-5 rounded-2xl border border-slate-800/80 bg-slate-900/80 backdrop-blur-sm space-y-4 shadow-inner">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-400">Progres Pemahaman</span>
                            <span :class="['px-2.5 py-0.5 rounded-full text-xs font-semibold border', progressBadge.class]">
                                {{ progressBadge.label }}
                            </span>
                        </div>

                        <div class="space-y-2">
                            <div class="flex justify-between items-baseline">
                                <span class="text-2xl font-black text-white">{{ completedCount }} <span class="text-sm font-normal text-slate-400">/ {{ totalChapters }} Bab</span></span>
                                <span class="text-lg font-bold text-emerald-400">{{ progressPercent }}%</span>
                            </div>
                            <div class="w-full h-3 rounded-full bg-slate-800 overflow-hidden p-0.5">
                                <div
                                    class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-cyan-400 transition-all duration-500 ease-out"
                                    :style="{ width: `${progressPercent}%` }"
                                ></div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-1 text-xs text-slate-400">
                            <span>18 Bab Inti Mandiri</span>
                            <button
                                v-if="completedCount > 0"
                                @click="showResetModal = true"
                                class="text-slate-400 hover:text-rose-400 underline transition-colors"
                            >
                                Reset Progres
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Controls & Filters Bar -->
            <div class="space-y-4">
                <!-- Search & Global Accordion Actions -->
                <div class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between">
                    <!-- Search Input -->
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cari topik, konsep, masalah (contoh: tenses, to be, plural)..."
                            class="w-full pl-10 pr-4 py-2.5 bg-slate-900/90 border border-slate-800 rounded-xl text-sm text-slate-200 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500 transition-all"
                        />
                        <button
                            v-if="searchQuery"
                            @click="searchQuery = ''"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-white"
                        >
                            ✕
                        </button>
                    </div>

                    <!-- Global Expand/Collapse Buttons -->
                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            @click="expandAll"
                            class="px-3.5 py-2 rounded-xl text-xs font-medium border border-slate-800 bg-slate-900 text-slate-300 hover:text-white hover:border-slate-700 hover:bg-slate-800/80 transition-all flex items-center gap-1.5"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                            <span>Buka Semua</span>
                        </button>
                        <button
                            @click="collapseAll"
                            class="px-3.5 py-2 rounded-xl text-xs font-medium border border-slate-800 bg-slate-900 text-slate-300 hover:text-white hover:border-slate-700 hover:bg-slate-800/80 transition-all flex items-center gap-1.5"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                            </svg>
                            <span>Tutup Semua</span>
                        </button>
                    </div>
                </div>

                <!-- Stage Filter Pills & Focus Toggle -->
                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            @click="activeStageFilter = 'all'"
                            :class="[
                                'px-3 py-1.5 rounded-lg text-xs font-medium transition-all',
                                activeStageFilter === 'all'
                                    ? 'bg-emerald-500 text-slate-950 font-bold shadow-md shadow-emerald-500/20'
                                    : 'bg-slate-900 border border-slate-800 text-slate-400 hover:text-slate-200 hover:border-slate-700'
                            ]"
                        >
                            Semua Bab ({{ chapters.length }})
                        </button>
                        <button
                            v-for="stage in stages"
                            :key="stage.id"
                            @click="activeStageFilter = stage.id"
                            :class="[
                                'px-3 py-1.5 rounded-lg text-xs font-medium transition-all',
                                activeStageFilter === stage.id
                                    ? 'bg-emerald-500 text-slate-950 font-bold shadow-md shadow-emerald-500/20'
                                    : 'bg-slate-900 border border-slate-800 text-slate-400 hover:text-slate-200 hover:border-slate-700'
                            ]"
                        >
                            {{ stage.badge }}
                        </button>
                    </div>

                    <!-- Only uncompleted toggle -->
                    <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-400 hover:text-slate-200 select-none">
                        <input
                            type="checkbox"
                            v-model="filterOnlyUncompleted"
                            class="w-4 h-4 rounded bg-slate-900 border-slate-700 text-emerald-500 focus:ring-emerald-500/30 focus:ring-offset-0 focus:ring-offset-slate-950"
                        />
                        <span>Tampilkan yang belum dipahami saja</span>
                    </label>
                </div>
            </div>

            <!-- Empty Search State -->
            <div
                v-if="groupedStages.length === 0"
                class="text-center py-16 px-4 rounded-2xl border border-slate-800 bg-slate-900/50 space-y-3"
            >
                <div class="text-4xl">🔍</div>
                <h3 class="text-lg font-semibold text-slate-200">Tidak ada bab yang cocok</h3>
                <p class="text-slate-400 text-sm max-w-md mx-auto">
                    Coba sesuaikan kata kunci pencarian atau hilangkan filter tahap/status belum dipahami.
                </p>
                <button
                    @click="searchQuery = ''; activeStageFilter = 'all'; filterOnlyUncompleted = false"
                    class="mt-2 px-4 py-2 rounded-xl text-xs font-semibold bg-emerald-500 text-slate-950 hover:bg-emerald-400 transition-colors"
                >
                    Reset Filter
                </button>
            </div>

            <!-- Stage Groups & Accordion Chapters -->
            <div v-else class="space-y-10">
                <div
                    v-for="stage in groupedStages"
                    :key="stage.id"
                    class="space-y-4"
                >
                    <!-- Stage Section Header -->
                    <div class="flex items-center justify-between pb-2 border-b border-slate-800/80">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-slate-800 text-emerald-400 border border-slate-700">
                                    {{ stage.badge }}
                                </span>
                                <h2 class="text-lg sm:text-xl font-bold text-white tracking-tight">
                                    {{ stage.title }}
                                </h2>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-400">
                                {{ stage.description }}
                            </p>
                        </div>
                        <div class="hidden sm:block text-xs font-medium text-slate-500">
                            {{ stage.chapters.length }} Bab
                        </div>
                    </div>

                    <!-- Chapters Accordion List -->
                    <div class="space-y-3.5">
                        <div
                            v-for="chapter in stage.chapters"
                            :key="chapter.id"
                            :id="`chapter-card-${chapter.id}`"
                            :class="[
                                'rounded-2xl border transition-all duration-200 overflow-hidden',
                                completedChapterIds.includes(chapter.id)
                                    ? 'border-emerald-500/40 bg-slate-900/90 shadow-sm shadow-emerald-500/5'
                                    : 'border-slate-800 bg-slate-900/60 hover:border-slate-700'
                            ]"
                        >
                            <!-- Accordion Header Bar (Clickable) -->
                            <button
                                @click="toggleChapterAccordion(chapter.id)"
                                class="w-full text-left p-4 sm:p-5 flex items-start sm:items-center justify-between gap-4 focus:outline-none focus:ring-1 focus:ring-emerald-500/50 rounded-2xl group transition-colors"
                            >
                                <div class="flex items-start sm:items-center gap-3.5 flex-1 min-w-0">
                                    <!-- Number Pill -->
                                    <div
                                        :class="[
                                            'shrink-0 w-10 h-10 rounded-xl flex items-center justify-center font-mono font-bold text-sm transition-colors',
                                            completedChapterIds.includes(chapter.id)
                                                ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30'
                                                : 'bg-slate-800 text-slate-300 border border-slate-700 group-hover:border-slate-600'
                                        ]"
                                    >
                                        {{ chapter.number }}
                                    </div>

                                    <!-- Title & Subtitle -->
                                    <div class="min-w-0 flex-1 space-y-0.5">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="text-base">{{ chapter.icon }}</span>
                                            <h3 class="text-base sm:text-lg font-bold text-slate-100 group-hover:text-emerald-300 transition-colors">
                                                {{ chapter.title }}
                                            </h3>
                                        </div>
                                        <p class="text-xs sm:text-sm text-slate-400 line-clamp-1">
                                            {{ chapter.subtitle }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Right side badge & chevron -->
                                <div class="flex items-center gap-3 shrink-0">
                                    <!-- Completed Badge -->
                                    <span
                                        v-if="completedChapterIds.includes(chapter.id)"
                                        class="hidden xs:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                        </svg>
                                        <span>Paham</span>
                                    </span>
                                    <span
                                        v-else
                                        class="hidden xs:inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium text-slate-500 border border-slate-800 bg-slate-900/60"
                                    >
                                        Belum
                                    </span>

                                    <!-- Chevron Rotate Indicator -->
                                    <div
                                        :class="[
                                            'w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 group-hover:text-white transition-transform duration-300',
                                            isChapterExpanded(chapter.id) ? 'rotate-180 text-emerald-400' : ''
                                        ]"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                </div>
                            </button>

                            <!-- Accordion Expanded Body -->
                            <div
                                v-show="isChapterExpanded(chapter.id)"
                                class="px-4 pb-6 sm:px-6 sm:pb-7 pt-2 border-t border-slate-800/80 space-y-6"
                            >
                                <!-- Section 1: Masalah Nyata (The Dilemma) -->
                                <div class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/25 space-y-1.5">
                                    <div class="flex items-center gap-2 text-amber-400 text-xs font-bold uppercase tracking-wider">
                                        <span>😵</span>
                                        <span>Masalah Nyata yang Sering Dialami</span>
                                    </div>
                                    <p class="text-sm text-slate-200 leading-relaxed">
                                        {{ formatText(chapter.problem) }}
                                    </p>
                                </div>

                                <!-- Section 2: Konsep Kunci (Mental Model) -->
                                <div class="p-4 rounded-xl bg-indigo-500/10 border border-indigo-500/25 space-y-1.5">
                                    <div class="flex items-center gap-2 text-indigo-300 text-xs font-bold uppercase tracking-wider">
                                        <span>💡</span>
                                        <span>Logika & Intuisi Bahasa (Mental Model)</span>
                                    </div>
                                    <p class="text-sm sm:text-base text-slate-200 leading-relaxed font-normal">
                                        {{ formatText(chapter.concept) }}
                                    </p>
                                </div>

                                <!-- Section 3: Pola Rumus Visual (Syntax Blueprint) -->
                                <div v-if="chapter.pattern && chapter.pattern.length > 0" class="space-y-2">
                                    <div class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
                                        <span>🧩</span>
                                        <span>Pola Rumus Intuitif</span>
                                    </div>
                                    <div :class="[
                                        'grid gap-2.5',
                                        chapter.pattern.length >= 7 ? 'grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-7' :
                                        chapter.pattern.length === 5 ? 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-5' :
                                        chapter.pattern.length === 4 ? 'grid-cols-2 sm:grid-cols-4' :
                                        chapter.pattern.length === 3 ? 'grid-cols-1 sm:grid-cols-3' :
                                        'grid-cols-1 sm:grid-cols-2'
                                    ]">
                                        <div
                                            v-for="(pat, pIdx) in chapter.pattern"
                                            :key="pIdx"
                                            :class="[
                                                'p-3 rounded-xl border flex flex-col justify-between transition-all',
                                                patternColorClass(pat.color)
                                            ]"
                                        >
                                            <span class="font-bold text-sm tracking-wide">{{ pat.label }}</span>
                                            <span class="text-xs opacity-80 mt-1 leading-snug">{{ formatText(pat.role) }}</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Section 3B: Suffixes & Karakteristik Kata (Jika Ada) -->
                                <div v-if="chapter.suffixes && chapter.suffixes.length > 0" class="space-y-3">
                                    <div class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
                                        <span>🔍</span>
                                        <span>Karakteristik & Ciri Akhiran Kata (Suffixes Cheat Sheet)</span>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                                        <div
                                            v-for="(grp, gIdx) in chapter.suffixes"
                                            :key="gIdx"
                                            :class="[
                                                'p-4 rounded-xl border space-y-3 transition-all',
                                                patternColorClass(grp.color)
                                            ]"
                                        >
                                            <div class="font-bold text-xs uppercase tracking-wider border-b pb-2 border-current/20 flex items-center justify-between">
                                                <span>{{ grp.pos }}</span>
                                            </div>
                                            <div class="space-y-2.5 text-xs">
                                                <div v-for="(item, iIdx) in grp.list" :key="iIdx" class="space-y-0.5">
                                                    <span class="font-mono font-bold px-1.5 py-0.5 rounded bg-black/25 text-white inline-block text-[11px]">
                                                        {{ item.suffix }}
                                                    </span>
                                                    <p class="opacity-90 text-[11px] leading-snug">
                                                        {{ item.examples }}
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Section 4: Contoh Nyata & Perbandingan (Wrong vs Correct + Audio) -->
                                <div class="space-y-3">
                                    <div class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
                                        <span>💬</span>
                                        <span>Contoh Nyata & Perbandingan Alami</span>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                                        <div
                                            v-for="(ex, exIdx) in chapter.examples"
                                            :key="exIdx"
                                            class="p-4 rounded-xl border border-slate-800 bg-slate-950/60 space-y-3 flex flex-col justify-between"
                                        >
                                            <div class="space-y-2.5">
                                                <!-- Wrong Sentence -->
                                                <div class="flex items-start gap-2.5 text-xs text-rose-400/90 font-mono">
                                                    <span class="px-1.5 py-0.5 rounded bg-rose-500/15 border border-rose-500/30 font-bold shrink-0">✕ Kurang Tepat</span>
                                                    <span class="line-through text-slate-400">{{ ex.wrong }}</span>
                                                </div>

                                                <!-- Correct Sentence with Audio Button -->
                                                <div class="p-2.5 rounded-lg bg-emerald-500/10 border border-emerald-500/25 flex items-center justify-between gap-3">
                                                    <div class="space-y-0.5 min-w-0">
                                                        <div class="text-emerald-300 font-semibold text-sm sm:text-base leading-snug">
                                                            {{ ex.correct }}
                                                        </div>
                                                        <div class="text-xs text-slate-400 italic">
                                                            {{ ex.translation }}
                                                        </div>
                                                    </div>
                                                    <!-- Audio TTS trigger -->
                                                    <div class="shrink-0">
                                                        <AudioButton :word="ex.audio_text" size="sm" title="Dengarkan pengucapan kalimat" />
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Note / Logic rationale -->
                                            <div v-if="ex.note" class="text-xs text-slate-400 border-t border-slate-800/80 pt-2 flex items-start gap-1.5">
                                                <span class="text-emerald-400">☞</span>
                                                <span>{{ formatText(ex.note) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Section 5: Mini Reflex Check (3 Quizzes per chapter) -->
                                <div v-if="getChapterQuizzes(chapter).length > 0" class="p-4 sm:p-5 rounded-2xl border border-slate-800 bg-slate-950/80 space-y-4">
                                    <div class="flex items-center justify-between pb-2 border-b border-slate-800/80">
                                        <div class="flex items-center gap-2">
                                            <span class="text-base">🎯</span>
                                            <span class="text-xs sm:text-sm font-bold uppercase tracking-wider text-cyan-400">
                                                Tes Refleks Cepat ({{ getChapterQuizzes(chapter).length }} Latihan Mandiri)
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-2 text-xs">
                                            <span class="text-slate-400 hidden xs:inline">Skor Refleks:</span>
                                            <span
                                                :class="[
                                                    'font-mono font-bold px-2.5 py-0.5 rounded-full border text-xs',
                                                    getChapterScore(chapter.id) === getChapterQuizzes(chapter).length
                                                        ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30'
                                                        : getChapterScore(chapter.id) > 0
                                                        ? 'bg-cyan-500/15 text-cyan-400 border-cyan-500/30'
                                                        : 'bg-slate-800 text-slate-400 border-slate-700'
                                                ]"
                                            >
                                                {{ getChapterScore(chapter.id) }} / {{ getChapterQuizzes(chapter).length }} Benar
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Stacked 3 Reflex Questions -->
                                    <div class="space-y-4">
                                        <div
                                            v-for="(quizItem, qIdx) in getChapterQuizzes(chapter)"
                                            :key="qIdx"
                                            class="p-4 rounded-xl border border-slate-800/90 bg-slate-900/50 space-y-3"
                                        >
                                            <div class="flex items-start justify-between gap-3">
                                                <div class="flex items-start gap-2.5">
                                                    <span class="shrink-0 w-6 h-6 rounded-lg bg-cyan-500/15 border border-cyan-500/30 text-cyan-300 font-mono text-xs font-bold flex items-center justify-center">
                                                        {{ qIdx + 1 }}
                                                    </span>
                                                    <p class="text-xs sm:text-sm font-medium text-slate-200 leading-snug pt-0.5">
                                                        {{ formatText(quizItem.question) }}
                                                    </p>
                                                </div>
                                                <span v-if="getQuizAnswer(chapter.id, qIdx)" class="shrink-0 text-xs font-semibold">
                                                    <span v-if="getQuizAnswer(chapter.id, qIdx).isCorrect" class="text-emerald-400 flex items-center gap-1">
                                                        <span>✓ Benar</span>
                                                    </span>
                                                    <span v-else class="text-rose-400 flex items-center gap-1">
                                                        <span>✕ Evaluasi</span>
                                                    </span>
                                                </span>
                                            </div>

                                            <!-- Option buttons -->
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                <button
                                                    v-for="opt in quizItem.options"
                                                    :key="opt.id"
                                                    @click="selectQuizOption(chapter.id, qIdx, opt)"
                                                    :class="[
                                                        'p-3 rounded-xl text-left text-xs sm:text-sm font-medium border transition-all flex items-center justify-between gap-2.5',
                                                        getQuizAnswer(chapter.id, qIdx)?.selectedId === opt.id
                                                            ? opt.correct
                                                                ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500 ring-1 ring-emerald-500'
                                                                : 'bg-rose-500/20 text-rose-300 border-rose-500 ring-1 ring-rose-500'
                                                            : 'bg-slate-950/60 border-slate-800 text-slate-300 hover:border-slate-700 hover:bg-slate-850'
                                                    ]"
                                                >
                                                    <div class="flex items-center gap-2.5 min-w-0">
                                                        <span class="w-5 h-5 rounded-md bg-slate-800 text-xs font-mono font-bold flex items-center justify-center shrink-0">
                                                            {{ opt.id }}
                                                        </span>
                                                        <span class="leading-snug">{{ opt.text }}</span>
                                                    </div>
                                                    <span v-if="getQuizAnswer(chapter.id, qIdx)?.selectedId === opt.id" class="shrink-0 text-xs">
                                                        {{ opt.correct ? '✅' : '❌' }}
                                                    </span>
                                                </button>
                                            </div>

                                            <!-- Instant Feedback Banner -->
                                            <div
                                                v-if="getQuizAnswer(chapter.id, qIdx)"
                                                :class="[
                                                    'p-3 rounded-xl border text-xs sm:text-sm flex items-start justify-between gap-3',
                                                    getQuizAnswer(chapter.id, qIdx).isCorrect
                                                        ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-200'
                                                        : 'bg-rose-500/10 border-rose-500/30 text-rose-200'
                                                ]"
                                            >
                                                <div class="space-y-1">
                                                    <div class="font-bold flex items-center gap-1.5">
                                                        <span>{{ getQuizAnswer(chapter.id, qIdx).isCorrect ? '🎉 Tepat Sekali!' : '💡 Pikirkan Lagi!' }}</span>
                                                    </div>
                                                    <p class="leading-relaxed opacity-90">
                                                        {{ formatText(getQuizAnswer(chapter.id, qIdx).feedback) }}
                                                    </p>
                                                </div>
                                                <button
                                                    v-if="!getQuizAnswer(chapter.id, qIdx).isCorrect"
                                                    @click="resetQuizOption(chapter.id, qIdx)"
                                                    class="shrink-0 px-2.5 py-1 rounded-lg bg-slate-800 text-xs font-medium text-slate-300 hover:text-white"
                                                >
                                                    Coba Lagi
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Section 6: Action Footer -->
                                <div class="pt-3 border-t border-slate-800 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                                    <!-- Mark as Understood button -->
                                    <button
                                        @click="toggleChapterCompleted(chapter.id)"
                                        :class="[
                                            'px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold flex items-center justify-center gap-2 transition-all',
                                            completedChapterIds.includes(chapter.id)
                                                ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 hover:bg-emerald-500/30'
                                                : 'bg-emerald-500 text-slate-950 hover:bg-emerald-400 shadow-lg shadow-emerald-500/20'
                                        ]"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>{{ completedChapterIds.includes(chapter.id) ? 'Sudah Dipahami (Batalkan)' : 'Tandai Bab Ini Sudah Paham' }}</span>
                                    </button>

                                    <!-- Next Chapter Jump Button -->
                                    <button
                                        v-if="chapter.id < totalChapters"
                                        @click="nextChapter(chapter.id)"
                                        class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-medium text-slate-400 hover:text-white bg-slate-900 border border-slate-800 hover:border-slate-700 transition-all flex items-center justify-center gap-1.5"
                                    >
                                        <span>Lanjut Bab {{ String(chapter.id + 1).padStart(2, '0') }}</span>
                                        <span>→</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Reset Confirmation Modal -->
        <div
            v-if="showResetModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
        >
            <div class="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900 p-6 space-y-4 shadow-2xl">
                <h3 class="text-lg font-bold text-white">Reset Progres Fondasi?</h3>
                <p class="text-sm text-slate-300 leading-relaxed">
                    Semua tanda bab yang sudah dipahami dan riwayat kuis refleks cepat akan dikosongkan. Apakah Anda yakin ingin memulai dari awal?
                </p>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button
                        @click="showResetModal = false"
                        class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white bg-slate-800 hover:bg-slate-700 transition-colors"
                    >
                        Batal
                    </button>
                    <button
                        @click="resetAllProgress"
                        class="px-4 py-2 rounded-xl text-xs font-semibold text-rose-200 bg-rose-600 hover:bg-rose-500 transition-colors"
                    >
                        Ya, Reset Progres
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
