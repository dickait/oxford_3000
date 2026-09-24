<script setup>
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            total_sessions: 0,
            total_questions: 0,
            total_correct: 0,
            overall_accuracy: 0,
            estimated_scaled_score: 31,
            total_time_seconds: 0,
            skill_mastery: [],
            score_history: [],
            recent_sessions: [],
        }),
    },
    skills: {
        type: Array,
        default: () => [],
    },
});

// Scaled Score Badge Metadata
const scaledScoreBadge = computed(() => {
    const score = props.stats.estimated_scaled_score || 31;
    if (score >= 65) return { label: 'Expert / Near-Native', color: 'text-emerald-400 bg-emerald-500/10 border-emerald-500/30' };
    if (score >= 58) return { label: 'Advanced Master', color: 'text-cyan-400 bg-cyan-500/10 border-cyan-500/30' };
    if (score >= 50) return { label: 'Upper Intermediate', color: 'text-blue-400 bg-blue-500/10 border-blue-500/30' };
    if (score >= 42) return { label: 'Intermediate', color: 'text-amber-400 bg-amber-500/10 border-amber-500/30' };
    if (score >= 35) return { label: 'Elementary', color: 'text-orange-400 bg-orange-500/10 border-orange-500/30' };
    return { label: 'Novice Learner', color: 'text-zinc-400 bg-zinc-500/10 border-zinc-500/30' };
});

const formatTotalHours = (seconds) => {
    if (!seconds) return '0 m';
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    if (hours > 0) return `${hours}j ${minutes}m`;
    return `${minutes} menit`;
};

// Summary metrics for score history
const highestRecentScore = computed(() => {
    if (!props.stats.score_history || props.stats.score_history.length === 0) return null;
    return Math.max(...props.stats.score_history.map(s => s.scaled_score || 0));
});

const averageRecentAccuracy = computed(() => {
    if (!props.stats.score_history || props.stats.score_history.length === 0) return null;
    const sum = props.stats.score_history.reduce((acc, curr) => acc + (curr.accuracy || 0), 0);
    return Math.round(sum / props.stats.score_history.length);
});

const startStandardDrill = (skillId = null) => {
    if (skillId) {
        router.visit(route('toefl.practice.structure.play', { skill_id: skillId }));
    } else {
        router.visit(route('toefl.practice.structure.play'));
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="TOEFL Structure Dashboard & Progres · Section 2" />

        <div class="space-y-6">

            <!-- Breadcrumbs Navigation -->
            <nav class="flex items-center gap-2 text-xs text-slate-400 select-none flex-wrap" aria-label="Breadcrumb">
                <Link :href="route('dashboard')" class="hover:text-slate-200 transition-colors shrink-0">
                    Dashboard
                </Link>
                <svg class="w-3.5 h-3.5 text-slate-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
                <span class="text-slate-400 shrink-0">Pilar Master</span>
                <svg class="w-3.5 h-3.5 text-slate-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
                <span class="text-slate-400 shrink-0">TOEFL ITP</span>
                <svg class="w-3.5 h-3.5 text-slate-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
                <Link :href="route('toefl.practice.structure')" class="hover:text-cyan-300 text-slate-300 transition-colors shrink-0">
                    Latihan Soal
                </Link>
                <svg class="w-3.5 h-3.5 text-slate-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
                <span class="text-cyan-300 font-semibold px-2.5 py-0.5 rounded-full bg-cyan-500/10 border border-cyan-500/30 shrink-0">
                    Dashboard Progres
                </span>
            </nav>

            <!-- Hero Header Card -->
            <div class="relative overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/90 p-6 sm:p-8 shadow-xl">
                <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="space-y-3 max-w-2xl">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold tracking-wider uppercase border border-cyan-500/30 bg-cyan-500/10 text-cyan-400">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10" stroke-width="2" />
                                <circle cx="12" cy="12" r="4" stroke-width="2" />
                            </svg>
                            <span>Section 2 Engine · ETS Scaled Score 31 – 68</span>
                        </div>
                        <h1 class="text-3xl sm:text-4xl font-extrabold text-white tracking-tight">
                            TOEFL Structure Practice Hub
                        </h1>
                        <p class="text-slate-300 text-sm sm:text-base leading-relaxed">
                            Manajemen latihan terarah, analitik penguasaan materi skill TOEFL Structure &amp; Written Expression, dan simulasi bank soal terstandar.
                        </p>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-800 text-slate-300 border border-slate-700">
                                Part A: 1–15 Completion
                            </span>
                            <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-800 text-slate-300 border border-slate-700">
                                Part B: 16–40 Written Expression
                            </span>
                            <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-800 text-slate-300 border border-slate-700">
                                Target Waktu: 37 dtk/soal
                            </span>
                        </div>
                    </div>

                    <!-- Top Action Button -->
                    <div class="flex flex-col sm:flex-row lg:flex-col gap-3 shrink-0">
                        <Link
                            :href="route('toefl.theory.structure')"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold bg-slate-800 text-slate-200 hover:text-white hover:bg-slate-700 border border-slate-700 transition-colors shadow-sm"
                        >
                            <svg class="w-4 h-4 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                            <span>Buka Theory Codex</span>
                        </Link>
                    </div>
                </div>

                <!-- Sub Navigation Tabs -->
                <div class="flex items-center gap-2 mt-6 pt-5 border-t border-slate-800 flex-wrap">
                    <Link
                        :href="route('toefl.practice.structure')"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-cyan-500 text-slate-950 shadow-md shadow-cyan-500/10 transition-colors flex items-center gap-2 shrink-0"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                        <span>Dashboard &amp; Progres</span>
                    </Link>

                    <Link
                        :href="route('toefl.practice.structure.play')"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-800/80 text-slate-300 hover:text-white hover:bg-slate-800 border border-slate-700/60 transition-colors flex items-center gap-2 shrink-0"
                    >
                        <svg class="w-4 h-4 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <polygon points="5 3 19 12 5 21 5 3" fill="currentColor" stroke-width="0" />
                        </svg>
                        <span>Mulai Latihan</span>
                    </Link>

                    <Link
                        :href="route('toefl.practice.structure.history')"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-800/80 text-slate-300 hover:text-white hover:bg-slate-800 border border-slate-700/60 transition-colors flex items-center gap-2 shrink-0"
                    >
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Riwayat Sesi</span>
                        <span class="px-2 py-0.5 text-[10px] rounded-full bg-slate-800 text-slate-300 font-semibold border border-slate-700">
                            {{ props.stats.total_sessions || 0 }}
                        </span>
                    </Link>
                </div>
            </div>

            <!-- KPI METRIC CARDS -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <!-- Scaled Score Card -->
                <div class="rounded-xl sm:rounded-2xl bg-slate-900 border border-slate-800 p-3.5 sm:p-5 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-1">
                            <span class="text-[10px] sm:text-xs font-semibold text-slate-400 uppercase tracking-wider line-clamp-1">Estimasi Skor</span>
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-cyan-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10" stroke-width="2" />
                                <circle cx="12" cy="12" r="4" stroke-width="2" />
                            </svg>
                        </div>
                        <div class="flex items-baseline gap-1 sm:gap-2 mt-2 sm:mt-3">
                            <span class="text-2xl sm:text-3xl font-black text-white tracking-tight">
                                {{ props.stats.estimated_scaled_score || 31 }}
                            </span>
                            <span class="text-xs sm:text-sm font-semibold text-slate-500">/ 68</span>
                        </div>
                    </div>
                    <div class="mt-2.5 sm:mt-3">
                        <span :class="['inline-block px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md text-[10px] sm:text-[11px] font-bold border truncate max-w-full', scaledScoreBadge.color]">
                            {{ scaledScoreBadge.label }}
                        </span>
                    </div>
                </div>

                <!-- Overall Accuracy Card -->
                <div class="rounded-xl sm:rounded-2xl bg-slate-900 border border-slate-800 p-3.5 sm:p-5 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-1">
                            <span class="text-[10px] sm:text-xs font-semibold text-slate-400 uppercase tracking-wider line-clamp-1">Rata-Rata Akurasi</span>
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                            </svg>
                        </div>
                        <div class="flex items-baseline gap-1 sm:gap-2 mt-2 sm:mt-3">
                            <span class="text-2xl sm:text-3xl font-black text-cyan-400 tracking-tight">
                                {{ props.stats.overall_accuracy || 0 }}%
                            </span>
                        </div>
                    </div>
                    <p class="text-[11px] sm:text-xs text-slate-400 mt-2 sm:mt-3 leading-tight">
                        <span class="sm:hidden font-medium text-slate-300">{{ props.stats.total_correct || 0 }}/{{ props.stats.total_questions || 0 }} benar</span>
                        <span class="hidden sm:inline"><strong class="text-slate-200">{{ props.stats.total_correct || 0 }}</strong> dari {{ props.stats.total_questions || 0 }} benar</span>
                    </p>
                </div>

                <!-- Total Sessions Card -->
                <div class="rounded-xl sm:rounded-2xl bg-slate-900 border border-slate-800 p-3.5 sm:p-5 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-1">
                            <span class="text-[10px] sm:text-xs font-semibold text-slate-400 uppercase tracking-wider line-clamp-1">Total Sesi</span>
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="flex items-baseline gap-1 sm:gap-2 mt-2 sm:mt-3">
                            <span class="text-2xl sm:text-3xl font-black text-white tracking-tight">
                                {{ props.stats.total_sessions || 0 }}
                            </span>
                            <span class="text-xs text-slate-500 font-medium">sesi</span>
                        </div>
                    </div>
                    <p class="text-[11px] sm:text-xs text-slate-400 mt-2 sm:mt-3 leading-tight">
                        <span class="sm:hidden">Sesi terstruktur</span>
                        <span class="hidden sm:inline">Latihan terstruktur</span>
                    </p>
                </div>

                <!-- Total Study Time Card -->
                <div class="rounded-xl sm:rounded-2xl bg-slate-900 border border-slate-800 p-3.5 sm:p-5 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-1">
                            <span class="text-[10px] sm:text-xs font-semibold text-slate-400 uppercase tracking-wider line-clamp-1">Waktu Latihan</span>
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="flex items-baseline gap-1 sm:gap-2 mt-2 sm:mt-3">
                            <span class="text-2xl sm:text-3xl font-black text-emerald-400 tracking-tight">
                                {{ formatTotalHours(props.stats.total_time_seconds) }}
                            </span>
                        </div>
                    </div>
                    <p class="text-[11px] sm:text-xs text-slate-400 mt-2 sm:mt-3 leading-tight">
                        <span class="sm:hidden">Fokus pengerjaan</span>
                        <span class="hidden sm:inline">Durasi fokus pengerjaan</span>
                    </p>
                </div>
            </div>

            <!-- SIMULASI SOAL HERO ACTION CARD -->
            <div class="rounded-2xl bg-slate-900 border border-slate-800 p-6 shadow-sm hover:border-slate-700 transition-colors">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="space-y-2 max-w-2xl">
                        <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-lg text-xs font-bold bg-cyan-500/10 text-cyan-400 border border-cyan-500/20">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                            <span>Bank Soal Terstandar</span>
                        </div>
                        <h2 class="text-xl sm:text-2xl font-bold text-white tracking-tight">
                            Simulasi Soal
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                            Kombinasi seimbang antara Part A (Sentence Completion) dan Part B (Written Expression) dengan pacing timer resmi TOEFL ITP.
                        </p>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-[11px] font-medium bg-slate-950 text-slate-300 border border-slate-800">
                                <span class="w-1.5 h-1.5 rounded-full bg-cyan-400"></span>
                                Part A &amp; Part B
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-[11px] font-medium bg-slate-950 text-slate-300 border border-slate-800">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                Timer Real-Time
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-[11px] font-medium bg-slate-950 text-slate-300 border border-slate-800">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                Pembahasan Mendalam
                            </span>
                        </div>
                    </div>

                    <div class="shrink-0 flex flex-col sm:flex-row md:flex-col gap-2">
                        <button
                            @click="startStandardDrill()"
                            class="px-6 py-3 rounded-xl font-bold text-xs sm:text-sm bg-cyan-500 text-slate-950 hover:bg-cyan-400 shadow-md shadow-cyan-500/10 transition-colors flex items-center justify-center gap-2"
                        >
                            <span>Mulai Simulasi Soal</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </button>
                        <span class="text-[11px] text-center text-slate-500">
                            15 butir soal · Evaluasi otomatis
                        </span>
                    </div>
                </div>
            </div>

            <!-- TREN PROGRES 10 SESI TERAKHIR (DIPINDAHKAN KE ATAS DENGAN UI FRIENDLY) -->
            <div class="rounded-2xl bg-slate-900 border border-slate-800 p-6 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-800">
                    <div>
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-cyan-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                            </svg>
                            <h2 class="text-lg font-bold text-white tracking-tight">
                                Tren Progres 10 Sesi Terakhir
                            </h2>
                        </div>
                        <p class="text-xs text-slate-400 mt-1">
                            Riwayat pergerakan akurasi dan estimasi scaled score TOEFL dari sesi latihan yang telah diselesaikan.
                        </p>
                    </div>

                    <!-- Quick Summary Indicators if History Exists -->
                    <div v-if="props.stats.score_history && props.stats.score_history.length > 0" class="flex items-center gap-3 shrink-0 flex-wrap">
                        <div v-if="highestRecentScore" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-800 text-xs">
                            <span class="text-slate-400 mr-1.5">Skor Terbaik:</span>
                            <span class="font-extrabold text-emerald-400">{{ highestRecentScore }}</span>
                            <span class="text-[10px] text-slate-500 font-medium">/ 68</span>
                        </div>
                        <div v-if="averageRecentAccuracy" class="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-800 text-xs">
                            <span class="text-slate-400 mr-1.5">Rata-rata:</span>
                            <span class="font-extrabold text-cyan-400">{{ averageRecentAccuracy }}%</span>
                        </div>
                    </div>
                </div>

                <!-- STATE A: Jika Data Sesi Tersedia -->
                <div v-if="props.stats.score_history && props.stats.score_history.length > 0" class="mt-4">
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
                        <div
                            v-for="(sess, i) in props.stats.score_history"
                            :key="sess.id || i"
                            class="group rounded-xl bg-slate-950/70 border border-slate-800 p-3.5 flex flex-col justify-between hover:border-slate-700 hover:bg-slate-950 transition-colors"
                        >
                            <div>
                                <div class="flex items-center justify-between gap-1 text-[11px] text-slate-400 mb-2">
                                    <span class="font-semibold text-slate-400">Sesi #{{ i + 1 }}</span>
                                    <span class="text-[10px] text-slate-500">{{ sess.date }}</span>
                                </div>

                                <div class="space-y-1">
                                    <div class="flex items-baseline justify-between">
                                        <span class="text-xs text-slate-400 font-medium">Skor</span>
                                        <span class="text-lg font-black text-white group-hover:text-cyan-400 transition-colors">
                                            {{ sess.scaled_score || 31 }}
                                            <span class="text-[10px] text-slate-500 font-normal">/ 68</span>
                                        </span>
                                    </div>

                                    <div class="flex items-center justify-between text-xs pt-1">
                                        <span class="text-slate-400">Akurasi</span>
                                        <span
                                            :class="[
                                                'font-bold px-1.5 py-0.5 rounded text-[11px]',
                                                sess.accuracy >= 80 ? 'text-emerald-400 bg-emerald-500/10' :
                                                sess.accuracy >= 60 ? 'text-amber-400 bg-amber-500/10' :
                                                'text-rose-400 bg-rose-500/10'
                                            ]"
                                        >
                                            {{ Math.round(sess.accuracy) }}%
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Mini progress bar -->
                            <div class="mt-3 pt-2.5 border-t border-slate-800/80">
                                <div class="flex items-center justify-between text-[10px] text-slate-500 mb-1">
                                    <span>Benar</span>
                                    <span class="font-medium text-slate-300">{{ sess.correct_count }}/{{ sess.total_questions }}</span>
                                </div>
                                <div class="h-1.5 w-full bg-slate-800 rounded-full overflow-hidden">
                                    <div
                                        :class="[
                                            'h-full rounded-full transition-all duration-300',
                                            sess.accuracy >= 80 ? 'bg-emerald-400' :
                                            sess.accuracy >= 60 ? 'bg-amber-400' :
                                            'bg-rose-400'
                                        ]"
                                        :style="{ width: `${sess.accuracy}%` }"
                                    ></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STATE B: Empty State Ramah UI (Ketika Belum Ada Sesi) -->
                <div v-else class="mt-6 py-8 px-4 rounded-xl bg-slate-950/40 border border-dashed border-slate-800 text-center flex flex-col items-center justify-center max-w-lg mx-auto">
                    <div class="w-12 h-12 rounded-full bg-slate-800/80 border border-slate-700/80 flex items-center justify-center text-slate-400 mb-3">
                        <svg class="w-6 h-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                    </div>
                    <h3 class="text-sm font-bold text-white mb-1">
                        Belum Ada Riwayat Sesi Latihan
                    </h3>
                    <p class="text-xs text-slate-400 leading-relaxed mb-4 max-w-sm">
                        Selesaikan simulasi soal pertama Anda untuk mulai mencatat grafik akurasi, pergerakan scaled score, dan analisis ketepatan waktu.
                    </p>
                    <button
                        @click="startStandardDrill()"
                        class="px-4 py-2 rounded-lg text-xs font-bold bg-slate-800 text-cyan-400 hover:bg-cyan-500 hover:text-slate-950 border border-cyan-500/30 transition-colors flex items-center gap-1.5"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <polygon points="5 3 19 12 5 21 5 3" fill="currentColor" stroke-width="0" />
                        </svg>
                        <span>Mulai Sesi Pertama Sekarang</span>
                    </button>
                </div>
            </div>

            <!-- SKILL MASTERY MATRIX -->
            <div class="rounded-2xl bg-slate-900 border border-slate-800 p-6 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
                    <div>
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-cyan-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                            </svg>
                            <h2 class="text-lg font-bold text-white tracking-tight">
                                Matriks Penguasaan Skill TOEFL Structure
                            </h2>
                        </div>
                        <p class="text-xs text-slate-400 mt-1">
                            Pantau akurasi per modul rumus dan lakukan targeted drilling pada skill yang membutuhkan perbaikan.
                        </p>
                    </div>
                    <div class="flex items-center gap-3 text-[11px] font-semibold text-slate-400 flex-wrap">
                        <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-400"></span> ≥ 80% Terkuasai</span>
                        <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-400"></span> 60% – 79% Belajar</span>
                        <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-400"></span> &lt; 60% Perlu Latihan</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div
                        v-for="skill in props.stats.skill_mastery"
                        :key="skill.id"
                        class="rounded-xl bg-slate-950/60 border border-slate-800 p-4 flex flex-col justify-between hover:border-slate-700 transition-colors"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-slate-800 text-cyan-400 border border-slate-700">
                                    {{ skill.module_code }}
                                </span>
                                <span
                                    :class="[
                                        'text-[10px] font-bold px-2 py-0.5 rounded-full border',
                                        skill.status === 'mastered' ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' :
                                        skill.status === 'learning' ? 'bg-amber-500/10 text-amber-400 border-amber-500/20' :
                                        skill.status === 'needs_practice' ? 'bg-rose-500/10 text-rose-400 border-rose-500/20' :
                                        'bg-slate-800 text-slate-400 border-slate-700'
                                    ]"
                                >
                                    {{ skill.status === 'mastered' ? 'Mastered' :
                                       skill.status === 'learning' ? 'Learning' :
                                       skill.status === 'needs_practice' ? 'Needs Practice' : 'Untested' }}
                                </span>
                            </div>

                            <h3 class="text-xs font-bold text-white line-clamp-1 mt-1" :title="skill.title">
                                {{ skill.title }}
                            </h3>
                            <p class="text-[11px] text-slate-400 line-clamp-1 mt-0.5">
                                {{ skill.subtitle || skill.formula }}
                            </p>

                            <!-- Progress Bar -->
                            <div class="mt-3">
                                <div class="flex items-center justify-between text-[10px] text-slate-400 mb-1">
                                    <span>Akurasi: <strong class="text-slate-200">{{ skill.accuracy }}%</strong></span>
                                    <span>{{ skill.correct_attempts }}/{{ skill.total_attempts }} Soal</span>
                                </div>
                                <div class="h-1.5 w-full bg-slate-800 rounded-full overflow-hidden">
                                    <div
                                        :class="[
                                            'h-full rounded-full transition-all duration-300',
                                            skill.accuracy >= 80 ? 'bg-emerald-400' :
                                            skill.accuracy >= 60 ? 'bg-amber-400' :
                                            skill.accuracy > 0 ? 'bg-rose-400' : 'bg-slate-700'
                                        ]"
                                        :style="{ width: `${skill.total_attempts === 0 ? 0 : skill.accuracy}%` }"
                                    ></div>
                                </div>
                            </div>
                        </div>

                        <!-- Action Drill Button -->
                        <button
                            @click="startStandardDrill(skill.id)"
                            class="mt-3.5 w-full py-1.5 rounded-lg text-[11px] font-bold bg-slate-800/80 text-slate-300 hover:text-cyan-400 hover:bg-slate-800 border border-slate-700/60 transition-colors flex items-center justify-center gap-1.5"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10" stroke-width="2" />
                                <circle cx="12" cy="12" r="3" stroke-width="2" />
                            </svg>
                            <span>Latih Skill Ini</span>
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
