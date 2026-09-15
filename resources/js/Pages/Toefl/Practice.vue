<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    activeSection: {
        type: String,
        default: 'structure',
    },
    practice: {
        type: Object,
        default: () => ({ questions: [] }),
    },
});

// Storage key
const STORAGE_PRACTICE_KEY = 'vocab_toefl_practice_progress_v1';

// Questions source
const allQuestions = computed(() => props.practice.questions || []);

// Filter states
const activeTypeFilter = ref('all'); // 'all', 'part_a', 'part_b'
const activeClusterFilter = ref('all'); // 'all', 1, 2, 3, 4, 5, 6
const currentIndex = ref(0);
const userAnswers = ref({}); // { [questionId]: { selected: 'A', isCorrect: true, answeredAt: timestamp } }

// Timer state (TOEFL ITP pacing: ~37 seconds per question for Section 2)
const timerEnabled = ref(false);
const timeLeft = ref(37);
let timerInterval = null;

// Read query params from URL on mount
onMounted(() => {
    try {
        const urlParams = new URLSearchParams(window.location.search);
        const clusterParam = urlParams.get('cluster');
        const typeParam = urlParams.get('type');

        if (clusterParam) {
            activeClusterFilter.value = parseInt(clusterParam, 10);
        }
        if (typeParam && ['part_a', 'part_b'].includes(typeParam)) {
            activeTypeFilter.value = typeParam;
        }

        const saved = localStorage.getItem(STORAGE_PRACTICE_KEY);
        if (saved) {
            userAnswers.value = JSON.parse(saved);
        }
    } catch (e) {
        console.warn('Gagal membaca data latihan lokal:', e);
    }

    resetTimer();
});

onUnmounted(() => {
    stopTimer();
});

// Filtered question pool
const filteredQuestions = computed(() => {
    return allQuestions.value.filter(q => {
        if (activeTypeFilter.value !== 'all' && q.type !== activeTypeFilter.value) {
            return false;
        }
        if (activeClusterFilter.value !== 'all' && q.cluster_id !== activeClusterFilter.value) {
            return false;
        }
        return true;
    });
});

// Ensure currentIndex stays within bounds when filters change
watch(filteredQuestions, (newList) => {
    if (currentIndex.value >= newList.length) {
        currentIndex.value = Math.max(0, newList.length - 1);
    }
    resetTimer();
});

// Current active question
const currentQuestion = computed(() => {
    if (filteredQuestions.value.length === 0) return null;
    return filteredQuestions.value[currentIndex.value] || null;
});

// Current question answer state
const currentAnswer = computed(() => {
    if (!currentQuestion.value) return null;
    return userAnswers.value[currentQuestion.value.id] || null;
});

const isAnswered = computed(() => !!currentAnswer.value);

// Overall Statistics for current filtered set
const totalInFilter = computed(() => filteredQuestions.value.length);
const answeredInFilter = computed(() => {
    return filteredQuestions.value.filter(q => !!userAnswers.value[q.id]).length;
});
const correctInFilter = computed(() => {
    return filteredQuestions.value.filter(q => userAnswers.value[q.id]?.isCorrect).length;
});
const accuracyPercent = computed(() => {
    if (answeredInFilter.value === 0) return 0;
    return Math.round((correctInFilter.value / answeredInFilter.value) * 100);
});

// Timer Management
const startTimer = () => {
    stopTimer();
    if (!timerEnabled.value || isAnswered.value) return;

    timeLeft.value = 37;
    timerInterval = setInterval(() => {
        if (timeLeft.value > 0) {
            timeLeft.value--;
        } else {
            stopTimer();
        }
    }, 1000);
};

const stopTimer = () => {
    if (timerInterval) {
        clearInterval(timerInterval);
        timerInterval = null;
    }
};

const resetTimer = () => {
    stopTimer();
    timeLeft.value = 37;
    if (timerEnabled.value && !isAnswered.value) {
        startTimer();
    }
};

const toggleTimer = () => {
    timerEnabled.value = !timerEnabled.value;
    if (timerEnabled.value) {
        resetTimer();
    } else {
        stopTimer();
    }
};

// Selection handler
const selectOption = (optionId) => {
    if (!currentQuestion.value || isAnswered.value) return;

    const correct = currentQuestion.value.correct;
    const isCorrect = optionId === correct;

    userAnswers.value = {
        ...userAnswers.value,
        [currentQuestion.value.id]: {
            selected: optionId,
            isCorrect,
            answeredAt: Date.now(),
        },
    };

    try {
        localStorage.setItem(STORAGE_PRACTICE_KEY, JSON.stringify(userAnswers.value));
    } catch (e) {
        console.warn('Gagal menyimpan hasil kuis:', e);
    }

    stopTimer();
};

// Navigation
const prevQuestion = () => {
    if (currentIndex.value > 0) {
        currentIndex.value--;
        resetTimer();
    }
};

const nextQuestion = () => {
    if (currentIndex.value < filteredQuestions.value.length - 1) {
        currentIndex.value++;
        resetTimer();
    }
};

const jumpToQuestion = (index) => {
    currentIndex.value = index;
    resetTimer();
};

const resetCurrentFilterAnswers = () => {
    if (!confirm('Hapus riwayat jawaban untuk kategori ini dan mulai ulang?')) return;
    const updated = { ...userAnswers.value };
    filteredQuestions.value.forEach(q => {
        delete updated[q.id];
    });
    userAnswers.value = updated;
    try {
        localStorage.setItem(STORAGE_PRACTICE_KEY, JSON.stringify(updated));
    } catch (e) {
        console.warn('Gagal reset jawaban:', e);
    }
    currentIndex.value = 0;
    resetTimer();
};

// Parse Part B Sentence to render interactive underline spans
const parsePartBSentence = (sentence) => {
    if (!sentence) return [];
    // Format: "The {scholarship committee} (A) evaluated {both} (B) ..."
    const regex = /\{([^}]+)\}\s*\(([ABCD])\)/g;
    const tokens = [];
    let lastIndex = 0;
    let match;

    while ((match = regex.exec(sentence)) !== null) {
        if (match.index > lastIndex) {
            tokens.push({
                type: 'text',
                content: sentence.substring(lastIndex, match.index),
            });
        }
        tokens.push({
            type: 'underline',
            text: match[1],
            id: match[2],
        });
        lastIndex = regex.lastIndex;
    }

    if (lastIndex < sentence.length) {
        tokens.push({
            type: 'text',
            content: sentence.substring(lastIndex),
        });
    }

    return tokens;
};

// Top Segmented Navigation Tabs
const toeflSections = [
    {
        id: 'structure',
        label: 'Section 2: Structure & Written Expression',
        shortLabel: 'Structure & Written',
        icon: '✍️',
        active: true,
        badge: null,
    },
    {
        id: 'listening',
        label: 'Section 1: Listening Comprehension',
        shortLabel: 'Listening',
        icon: '🎧',
        active: false,
        badge: 'Segera',
    },
    {
        id: 'reading',
        label: 'Section 3: Reading Comprehension',
        shortLabel: 'Reading',
        icon: '📖',
        active: false,
        badge: 'Segera',
    },
];
</script>

<template>
    <AuthenticatedLayout>
        <Head title="TOEFL Practice Engine · Drilling Soal" />

        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

            <!-- Horizontal Section Segmented Tab Bar -->
            <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-1.5 backdrop-blur shadow-lg flex flex-wrap gap-1">
                <template v-for="sec in toeflSections" :key="sec.id">
                    <div
                        v-if="sec.active"
                        class="flex-1 min-w-[220px] flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600/30 via-teal-600/20 to-transparent border border-emerald-500/40 text-emerald-200 font-bold text-xs sm:text-sm shadow-sm"
                    >
                        <span>{{ sec.icon }}</span>
                        <span>{{ sec.label }}</span>
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse ml-1"></span>
                    </div>

                    <div
                        v-else
                        class="flex-1 min-w-[200px] flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-slate-500 font-medium text-xs sm:text-sm opacity-60 cursor-not-allowed hover:bg-slate-800/30 transition-all select-none"
                        :title="`${sec.label} sedang dalam penyusunan bank soal master.`"
                    >
                        <span>{{ sec.icon }}</span>
                        <span class="truncate">{{ sec.shortLabel }}</span>
                        <span class="text-[9px] uppercase px-1.5 py-0.5 rounded-md bg-slate-800 text-slate-400 border border-slate-700 font-bold ml-1">
                            {{ sec.badge }}
                        </span>
                    </div>
                </template>
            </div>

            <!-- Header & Score Ribbon -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 p-5 rounded-3xl bg-slate-900/90 border border-slate-800 shadow-xl">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-500/10 border border-emerald-500/30 text-emerald-400">
                            🎯 Drilling Engine
                        </span>
                        <span class="text-xs text-slate-400">Section 2: Structure & Written Expression</span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">
                        Latihan Soal & Analisis Eliminasi
                    </h1>
                </div>

                <!-- Stats & Action Hub -->
                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex items-center gap-4 px-4 py-2 rounded-2xl bg-slate-950 border border-slate-800 text-xs">
                        <div>
                            <div class="text-[10px] text-slate-500 font-bold uppercase">Terjawab</div>
                            <div class="font-black text-white text-sm">
                                {{ answeredInFilter }} / {{ totalInFilter }}
                            </div>
                        </div>
                        <div class="h-6 w-px bg-slate-800"></div>
                        <div>
                            <div class="text-[10px] text-slate-500 font-bold uppercase">Akurasi</div>
                            <div class="font-black text-emerald-400 text-sm">
                                {{ accuracyPercent }}%
                            </div>
                        </div>
                    </div>

                    <!-- Timer Toggle Button -->
                    <button
                        type="button"
                        @click="toggleTimer"
                        class="flex items-center gap-2 px-3 py-2 rounded-2xl border text-xs font-bold transition"
                        :class="timerEnabled
                            ? 'bg-amber-500/20 text-amber-300 border-amber-500/40'
                            : 'bg-slate-800/80 text-slate-400 border-slate-700 hover:text-white'"
                        :title="timerEnabled ? 'Matikan mode timer ujian' : 'Aktifkan mode simulasi waktu (37 dtk/soal)'"
                    >
                        <span>⏱️</span>
                        <span>{{ timerEnabled ? `${timeLeft}s` : 'Mode Timer: Mati' }}</span>
                    </button>

                    <!-- Link to Theory Codex -->
                    <Link
                        :href="route('toefl.theory')"
                        class="flex items-center gap-1.5 px-3.5 py-2 rounded-2xl bg-slate-800 hover:bg-slate-700 text-cyan-300 border border-slate-700 text-xs font-semibold transition"
                    >
                        <span>🏛️</span>
                        <span class="hidden sm:inline">Teori Codex</span>
                    </Link>
                </div>
            </div>

            <!-- Filters Bar (Part A / Part B / All & Clusters) -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                <!-- Part Filter Tabs -->
                <div class="flex items-center p-1 rounded-2xl bg-slate-900 border border-slate-800 text-xs">
                    <button
                        type="button"
                        @click="activeTypeFilter = 'all'; currentIndex = 0"
                        class="px-3.5 py-1.5 rounded-xl font-bold transition"
                        :class="activeTypeFilter === 'all'
                            ? 'bg-cyan-500/20 text-cyan-300 shadow-sm border border-cyan-500/30'
                            : 'text-slate-400 hover:text-white'"
                    >
                        Semua Soal ({{ allQuestions.length }})
                    </button>
                    <button
                        type="button"
                        @click="activeTypeFilter = 'part_a'; currentIndex = 0"
                        class="px-3.5 py-1.5 rounded-xl font-bold transition"
                        :class="activeTypeFilter === 'part_a'
                            ? 'bg-cyan-500/20 text-cyan-300 shadow-sm border border-cyan-500/30'
                            : 'text-slate-400 hover:text-white'"
                    >
                        Part A: Sentence Completion (10)
                    </button>
                    <button
                        type="button"
                        @click="activeTypeFilter = 'part_b'; currentIndex = 0"
                        class="px-3.5 py-1.5 rounded-xl font-bold transition"
                        :class="activeTypeFilter === 'part_b'
                            ? 'bg-cyan-500/20 text-cyan-300 shadow-sm border border-cyan-500/30'
                            : 'text-slate-400 hover:text-white'"
                    >
                        Part B: Written Expression (10)
                    </button>
                </div>

                <!-- Cluster Filter Dropdown -->
                <div class="flex items-center gap-2">
                    <span class="text-xs text-slate-500 font-medium">Klaster:</span>
                    <select
                        v-model="activeClusterFilter"
                        @change="currentIndex = 0"
                        class="px-3 py-1.5 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 text-xs focus:outline-none focus:border-cyan-500"
                    >
                        <option value="all">Semua Klaster (1–6)</option>
                        <option :value="1">Klaster 1: Verb Mastery</option>
                        <option :value="2">Klaster 2: Sentence Structure</option>
                        <option :value="3">Klaster 3: Clauses & Connectors</option>
                        <option :value="4">Klaster 4: Inversion & Parallel</option>
                        <option :value="5">Klaster 5: Word Choice & PoS</option>
                        <option :value="6">Klaster 6: Comparatives & Quantifiers</option>
                    </select>
                </div>
            </div>

            <!-- Question Number Grid Pagination -->
            <div class="flex items-center gap-1.5 overflow-x-auto p-2 rounded-2xl bg-slate-900/60 border border-slate-800/80 scrollbar-thin scrollbar-thumb-slate-800">
                <button
                    v-for="(q, idx) in filteredQuestions"
                    :key="q.id"
                    type="button"
                    @click="jumpToQuestion(idx)"
                    class="w-8 h-8 rounded-xl text-xs font-bold shrink-0 transition-all flex items-center justify-center border"
                    :class="[
                        idx === currentIndex
                            ? 'ring-2 ring-cyan-400 border-cyan-400 text-white font-black scale-105'
                            : '',
                        userAnswers[q.id]
                            ? (userAnswers[q.id].isCorrect
                                ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40'
                                : 'bg-rose-500/20 text-rose-300 border-rose-500/40')
                            : (idx === currentIndex
                                ? 'bg-cyan-500/20 text-cyan-200'
                                : 'bg-slate-900 text-slate-400 border-slate-800 hover:border-slate-700 hover:text-white')
                    ]"
                >
                    {{ idx + 1 }}
                </button>
            </div>

            <!-- Active Question Card -->
            <div
                v-if="currentQuestion"
                class="rounded-3xl border border-slate-800 bg-gradient-to-b from-slate-900 via-slate-900 to-slate-950 p-6 sm:p-8 shadow-2xl space-y-6"
            >
                <!-- Question Meta Row -->
                <div class="flex items-center justify-between gap-4 pb-4 border-b border-slate-800/80 text-xs">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-lg bg-cyan-950/80 border border-cyan-500/30 text-cyan-300 font-mono font-bold">
                            Soal {{ currentIndex + 1 }} / {{ filteredQuestions.length }}
                        </span>
                        <span
                            class="px-2.5 py-1 rounded-lg font-semibold uppercase tracking-wider"
                            :class="currentQuestion.type === 'part_a'
                                ? 'bg-indigo-500/15 text-indigo-300 border border-indigo-500/30'
                                : 'bg-purple-500/15 text-purple-300 border border-purple-500/30'"
                        >
                            {{ currentQuestion.type === 'part_a' ? 'Part A: Sentence Completion' : 'Part B: Written Expression' }}
                        </span>
                        <span class="hidden sm:inline px-2 py-1 rounded-lg bg-slate-800 text-slate-400 font-mono">
                            {{ currentQuestion.module_code }}
                        </span>
                    </div>

                    <!-- Timer Bar if active -->
                    <div v-if="timerEnabled" class="flex items-center gap-2">
                        <span
                            class="font-mono font-black"
                            :class="timeLeft <= 10 ? 'text-rose-400 animate-pulse' : 'text-amber-300'"
                        >
                            ⏱️ {{ timeLeft }}s
                        </span>
                    </div>
                </div>

                <!-- Sentence Display -->
                <div class="space-y-2">
                    <div class="text-xs font-bold uppercase tracking-wider text-slate-500">
                        {{ currentQuestion.type === 'part_a'
                            ? 'Pilihlah satu kata atau frasa yang paling tepat untuk melengkapi kalimat:'
                            : 'Identifikasi satu bagian bergaris bawah (A, B, C, atau D) yang salah secara tata bahasa:'
                        }}
                    </div>

                    <!-- Part A: Standard Sentence with Blank -->
                    <div
                        v-if="currentQuestion.type === 'part_a'"
                        class="p-5 rounded-2xl bg-slate-950/80 border border-slate-800/90 text-base sm:text-lg text-slate-100 font-serif leading-relaxed tracking-wide shadow-inner"
                    >
                        {{ currentQuestion.sentence }}
                    </div>

                    <!-- Part B: Interactive Underlined Sentence -->
                    <div
                        v-else
                        class="p-5 rounded-2xl bg-slate-950/80 border border-slate-800/90 text-base sm:text-lg text-slate-100 font-serif leading-relaxed tracking-wide shadow-inner"
                    >
                        <template v-for="(tok, tIdx) in parsePartBSentence(currentQuestion.sentence)" :key="tIdx">
                            <span v-if="tok.type === 'text'">{{ tok.content }}</span>
                            <span
                                v-else-if="tok.type === 'underline'"
                                @click="selectOption(tok.id)"
                                class="inline-block px-1.5 py-0.5 mx-0.5 rounded cursor-pointer border-b-2 font-sans font-semibold transition-all duration-150 select-none"
                                :class="[
                                    currentAnswer?.selected === tok.id
                                        ? (tok.id === currentQuestion.correct
                                            ? 'bg-emerald-500/20 text-emerald-200 border-emerald-400 shadow-sm shadow-emerald-500/20'
                                            : 'bg-rose-500/20 text-rose-200 border-rose-400 shadow-sm shadow-rose-500/20')
                                        : 'border-slate-500 text-white hover:border-cyan-400 hover:bg-slate-800/80'
                                ]"
                                :title="`Pilih opsi (${tok.id})`"
                            >
                                {{ tok.text }}
                                <span class="text-xs font-bold text-cyan-400 ml-1">({{ tok.id }})</span>
                            </span>
                        </template>
                    </div>
                </div>

                <!-- Options Selection Grid -->
                <div class="space-y-3">
                    <div class="text-xs font-bold uppercase tracking-wider text-slate-500">
                        Pilihan Jawaban:
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <button
                            v-for="opt in (currentQuestion.type === 'part_a' ? currentQuestion.options : currentQuestion.underlines)"
                            :key="opt.id"
                            type="button"
                            @click="selectOption(opt.id)"
                            :disabled="isAnswered"
                            class="p-4 rounded-2xl border text-left flex items-start gap-3 transition-all duration-150 select-none"
                            :class="[
                                isAnswered
                                    ? (opt.id === currentQuestion.correct
                                        ? 'bg-emerald-500/15 border-emerald-500/50 text-emerald-200 ring-1 ring-emerald-500/40'
                                        : (currentAnswer?.selected === opt.id
                                            ? 'bg-rose-500/15 border-rose-500/50 text-rose-200 ring-1 ring-rose-500/40'
                                            : 'bg-slate-900/40 border-slate-800/60 text-slate-500 opacity-60'))
                                    : 'bg-slate-900/80 border-slate-800 hover:border-cyan-500/50 hover:bg-slate-800/70 text-slate-200 cursor-pointer hover:scale-[1.01]'
                            ]"
                        >
                            <span
                                class="w-7 h-7 rounded-xl flex items-center justify-center font-bold text-xs shrink-0 border transition-all"
                                :class="[
                                    isAnswered
                                        ? (opt.id === currentQuestion.correct
                                            ? 'bg-emerald-500 text-slate-950 border-emerald-400'
                                            : (currentAnswer?.selected === opt.id
                                                ? 'bg-rose-500 text-white border-rose-400'
                                                : 'bg-slate-800 text-slate-500 border-slate-700'))
                                        : 'bg-slate-800 text-cyan-300 border-slate-700'
                                ]"
                            >
                                {{ opt.id }}
                            </span>
                            <div class="flex-1 text-sm font-medium pt-0.5">
                                {{ opt.text }}
                            </div>
                        </button>
                    </div>
                </div>

                <!-- Instant Hard-Learning Explanation & Elimination Feedback -->
                <div
                    v-if="isAnswered"
                    class="space-y-4 pt-4 border-t border-slate-800/80 transition-all duration-300"
                >
                    <!-- Result Banner -->
                    <div
                        class="p-4 rounded-2xl flex items-start gap-3 border"
                        :class="currentAnswer.isCorrect
                            ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-200'
                            : 'bg-rose-500/10 border-rose-500/30 text-rose-200'"
                    >
                        <div class="text-2xl shrink-0">
                            {{ currentAnswer.isCorrect ? '🎉' : '⚠️' }}
                        </div>
                        <div class="space-y-1">
                            <div class="font-bold text-sm sm:text-base flex items-center gap-2">
                                <span>{{ currentAnswer.isCorrect ? 'Jawaban Benar!' : 'Kurang Tepat!' }}</span>
                                <span class="text-xs px-2 py-0.5 rounded-full font-mono font-bold bg-slate-900 border border-slate-800 text-white">
                                    Kunci: ({{ currentQuestion.correct }})
                                </span>
                                <span
                                    v-if="currentQuestion.fix"
                                    class="text-xs px-2 py-0.5 rounded-full font-mono font-bold bg-emerald-950 text-emerald-300 border border-emerald-500/40"
                                >
                                    Perbaikan: "{{ currentQuestion.fix }}"
                                </span>
                            </div>
                            <div class="text-xs text-slate-300">
                                Jebakan: <strong class="text-amber-300">{{ currentQuestion.trap_type }}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Detailed Elimination Rationale -->
                    <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800/90 space-y-2 text-xs sm:text-sm">
                        <div class="font-bold text-cyan-400 uppercase tracking-wider text-xs flex items-center gap-1.5">
                            <span>💡</span>
                            <span>Analisis & Eliminasi Lengkap</span>
                        </div>
                        <div class="text-slate-300 leading-relaxed whitespace-pre-line font-mono text-xs">
                            {{ currentQuestion.explanation }}
                        </div>
                    </div>

                    <!-- Direct link to Theory Codex for this module -->
                    <div class="flex items-center justify-between pt-1 text-xs">
                        <span class="text-slate-500">
                            Mau mempelajari rumus ini lebih dalam?
                        </span>
                        <Link
                            :href="route('toefl.theory')"
                            class="text-cyan-400 hover:text-cyan-300 underline font-semibold transition"
                        >
                            Buka Teori {{ currentQuestion.module_code }} ➔
                        </Link>
                    </div>
                </div>

                <!-- Navigation Controls -->
                <div class="flex items-center justify-between pt-4 border-t border-slate-800/80">
                    <button
                        type="button"
                        @click="prevQuestion"
                        :disabled="currentIndex === 0"
                        class="px-4 py-2 rounded-xl text-xs font-semibold border transition"
                        :class="currentIndex === 0
                            ? 'opacity-40 cursor-not-allowed bg-slate-900 border-slate-800 text-slate-500'
                            : 'bg-slate-800 hover:bg-slate-700 border-slate-700 text-white'"
                    >
                        ← Sebelumnya
                    </button>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="resetCurrentFilterAnswers"
                            class="px-3 py-2 rounded-xl text-xs text-slate-400 hover:text-rose-400 transition"
                            title="Mulai ulang latihan untuk kumpulan soal ini"
                        >
                            Reset Latihan
                        </button>

                        <button
                            type="button"
                            @click="nextQuestion"
                            :disabled="currentIndex === filteredQuestions.length - 1"
                            class="px-4 py-2 rounded-xl text-xs font-bold bg-cyan-600 hover:bg-cyan-500 text-white transition disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                            {{ currentIndex === filteredQuestions.length - 1 ? 'Selesai' : 'Selanjutnya →' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Empty State if filter yields 0 questions -->
            <div
                v-else
                class="text-center py-16 px-4 bg-slate-900/60 rounded-3xl border border-slate-800 space-y-3"
            >
                <div class="text-4xl">🎯</div>
                <h3 class="text-lg font-bold text-white">Tidak ada soal untuk filter ini</h3>
                <p class="text-sm text-slate-400 max-w-md mx-auto">
                    Kombinasi filter Part dan Klaster ini belum memiliki soal. Silakan pilih kombinasi lain atau reset filter.
                </p>
                <button
                    @click="activeTypeFilter = 'all'; activeClusterFilter = 'all'"
                    class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-white transition"
                >
                    Tampilkan Semua Soal
                </button>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
