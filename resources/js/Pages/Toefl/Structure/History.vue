<script setup>
import { computed, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps({
    sessions: {
        type: Array,
        default: () => [],
    },
    totalSessionsCount: {
        type: Number,
        default: 0,
    },
    overallAccuracy: {
        type: Number,
        default: 0,
    },
    estimatedScaledScore: {
        type: Number,
        default: 31,
    },
});

const showReviewModal = ref(false);
const reviewLoading = ref(false);
const activeReviewSession = ref(null);

const formatTime = (seconds) => {
    if (!seconds) return '00:00';
    const mins = Math.floor(seconds / 60);
    const secs = seconds % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
};

const formatSentence = (sentence, type) => {
    if (!sentence) return '';
    if (type === 'part_b') {
        return sentence
            .replace(/\{([^}]+)\}\s*\(([A-D])\)/g, '<span class="underline decoration-cyan-400 decoration-2 font-bold text-cyan-100 underline-offset-4">$1</span> <span class="text-xs font-black text-cyan-400 font-sans tracking-tight bg-cyan-500/10 px-1 py-0.5 rounded border border-cyan-500/20">($2)</span>')
            .replace(/\[([A-D]):\s*([^\]]+)\]/g, '<span class="underline decoration-cyan-400 decoration-2 font-bold text-cyan-100 underline-offset-4">$2</span> <span class="text-xs font-black text-cyan-400 font-sans tracking-tight bg-cyan-500/10 px-1 py-0.5 rounded border border-cyan-500/20">($1)</span>');
    }
    return sentence.replace(/_{3,}/g, '<span class="inline-block min-w-[80px] text-center border-b-2 border-cyan-400 font-mono text-cyan-300 font-bold bg-cyan-500/10 px-2 py-0.5 rounded-sm">_______</span>');
};

const openReviewSession = async (sessionId) => {
    reviewLoading.value = true;
    showReviewModal.value = true;
    activeReviewSession.value = null;

    try {
        const res = await axios.get(`/toefl/api/practice/sessions/${sessionId}`);
        if (res.data.status === 'success') {
            activeReviewSession.value = res.data.review;
        }
    } catch (e) {
        console.error('Gagal memuat detail review sesi:', e);
        alert('Gagal memuat data review sesi.');
        showReviewModal.value = false;
    } finally {
        reviewLoading.value = false;
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Riwayat Sesi Latihan · TOEFL ITP Section 2 Structure" />

        <div class="space-y-6">

            <!-- Breadcrumbs Navigation -->
            <nav class="flex items-center gap-2 text-xs text-slate-400 select-none flex-wrap" aria-label="Breadcrumb">
                <Link :href="route('dashboard')" class="hover:text-slate-200 transition-colors shrink-0">
                    Dashboard
                </Link>
                <span class="text-slate-600 shrink-0">/</span>
                <span class="text-slate-400 shrink-0">Pilar Master</span>
                <span class="text-slate-600 shrink-0">/</span>
                <span class="text-slate-400 shrink-0">TOEFL ITP</span>
                <span class="text-slate-600 shrink-0">/</span>
                <Link :href="route('toefl.practice.structure')" class="hover:text-cyan-300 text-slate-300 transition-colors shrink-0">
                    Latihan Soal
                </Link>
                <span class="text-slate-600 shrink-0">/</span>
                <span class="text-cyan-300 font-semibold px-2.5 py-0.5 rounded-full bg-cyan-500/10 border border-cyan-500/30 shrink-0">
                    Riwayat Sesi
                </span>
            </nav>

            <!-- Navigation Tabs Bar -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-800 pb-4">
                <div class="flex items-center gap-2 flex-wrap">
                    <Link
                        :href="route('toefl.practice.structure')"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-800/60 text-slate-300 hover:text-white hover:bg-slate-800 border border-slate-700/60 transition-all flex items-center gap-2 shrink-0"
                    >
                        <span>📊</span>
                        <span>Dashboard & Progres</span>
                    </Link>

                    <Link
                        :href="route('toefl.practice.structure.play')"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-800/60 text-slate-300 hover:text-white hover:bg-slate-800 border border-slate-700/60 transition-all flex items-center gap-2 shrink-0"
                    >
                        <span>🎯</span>
                        <span>Mulai Latihan</span>
                    </Link>

                    <Link
                        :href="route('toefl.practice.structure.history')"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-cyan-500 text-slate-950 font-black shadow-lg shadow-cyan-500/20 scale-[1.02] transition-all flex items-center gap-2 shrink-0"
                    >
                        <span>📜</span>
                        <span>Riwayat Sesi</span>
                        <span class="px-1.5 py-0.2 text-[10px] rounded-full bg-slate-950 text-cyan-300 font-bold">
                            {{ props.totalSessionsCount || 0 }}
                        </span>
                    </Link>
                </div>

                <Link
                    :href="route('toefl.theory.structure')"
                    class="self-start sm:self-auto inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-800 text-slate-300 hover:text-white border border-slate-700 transition-all shrink-0"
                >
                    <span>🏛️</span>
                    <span>Theory Codex</span>
                </Link>
            </div>

            <!-- SUMMARY STATS OVERVIEW -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="p-4 rounded-2xl bg-slate-900 border border-slate-800">
                    <span class="text-xs text-slate-400 font-semibold uppercase tracking-wider block">Total Sesi Latihan</span>
                    <span class="text-2xl font-black text-white mt-1 block">{{ props.totalSessionsCount || 0 }} Sesi</span>
                </div>
                <div class="p-4 rounded-2xl bg-slate-900 border border-slate-800">
                    <span class="text-xs text-slate-400 font-semibold uppercase tracking-wider block">Rata-Rata Akurasi</span>
                    <span class="text-2xl font-black text-cyan-400 mt-1 block">{{ props.overallAccuracy || 0 }}%</span>
                </div>
                <div class="p-4 rounded-2xl bg-slate-900 border border-slate-800">
                    <span class="text-xs text-slate-400 font-semibold uppercase tracking-wider block">Estimasi Scaled Score</span>
                    <span class="text-2xl font-black text-emerald-400 mt-1 block">{{ props.estimatedScaledScore || 31 }} / 68</span>
                </div>
            </div>

            <!-- SESSION HISTORY TABLE -->
            <div class="rounded-2xl bg-slate-900 border border-slate-800 shadow-xl overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-slate-800/80 flex items-center justify-between">
                    <div>
                        <h2 class="text-base sm:text-lg font-bold text-white flex items-center gap-2">
                            <span>📜</span>
                            <span>Daftar Sesi Selesai</span>
                        </h2>
                        <p class="text-xs text-slate-400 mt-0.5">
                            Daftar seluruh sesi latihan yang telah dikerjakan lengkap dengan rincian pembahasan.
                        </p>
                    </div>
                </div>

                <div v-if="props.sessions && props.sessions.length > 0" class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-300">
                        <thead class="bg-slate-950/80 text-slate-400 uppercase text-[10px] font-bold border-b border-slate-800">
                            <tr>
                                <th class="py-3 px-3 sm:px-4">Tanggal & Waktu</th>
                                <th class="py-3 px-2 sm:px-4">Tipe Sesi</th>
                                <th class="py-3 px-3 sm:px-4">Fokus Skill / Model</th>
                                <th class="py-3 px-2 sm:px-3 text-center">Soal</th>
                                <th class="py-3 px-2 sm:px-3 text-center">Akurasi</th>
                                <th class="py-3 px-2 sm:px-3 text-center">Scaled Score</th>
                                <th class="py-3 px-2 sm:px-3 text-center hidden md:table-cell">Durasi</th>
                                <th class="py-3 px-3 sm:px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            <tr v-for="s in props.sessions" :key="s.id" class="hover:bg-slate-800/30 transition-colors">
                                <td class="py-3.5 px-3 sm:px-4 font-medium text-slate-200 whitespace-nowrap">{{ s.completed_at }}</td>
                                <td class="py-3.5 px-2 sm:px-4">
                                    <span :class="['px-2 py-0.5 rounded text-[10px] font-bold uppercase inline-block', s.session_type === 'ai_drill' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/20']">
                                        {{ s.session_type === 'ai_drill' ? 'AI Drill' : 'Standard' }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3 sm:px-4 text-slate-300 max-w-[150px] sm:max-w-xs truncate" :title="s.skill_title || s.ai_model_used || 'Mixed Practice'">
                                    {{ s.skill_title || s.ai_model_used || 'Mixed Practice' }}
                                </td>
                                <td class="py-3.5 px-2 sm:px-3 text-center font-semibold text-slate-200 whitespace-nowrap">
                                    {{ s.correct_count }} / {{ s.total_questions }}
                                </td>
                                <td class="py-3.5 px-2 sm:px-3 text-center">
                                    <span :class="['font-bold', s.accuracy_percentage >= 80 ? 'text-emerald-400' : s.accuracy_percentage >= 60 ? 'text-amber-400' : 'text-rose-400']">
                                        {{ Math.round(s.accuracy_percentage) }}%
                                    </span>
                                </td>
                                <td class="py-3.5 px-2 sm:px-3 text-center">
                                    <span class="px-2 py-0.5 rounded bg-slate-800 text-cyan-300 font-bold border border-slate-700">
                                        {{ s.toefl_scaled_score }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-2 sm:px-3 text-center text-slate-400 hidden md:table-cell">
                                    {{ formatTime(s.time_spent_seconds) }}
                                </td>
                                <td class="py-3.5 px-3 sm:px-4 text-right whitespace-nowrap">
                                    <button
                                        @click="openReviewSession(s.id)"
                                        class="px-3 py-1 rounded-lg text-[11px] font-bold bg-slate-800 text-cyan-400 hover:bg-cyan-500 hover:text-slate-950 border border-cyan-500/30 transition-all shadow-sm"
                                    >
                                        🔍 Review Jawaban
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="text-center py-12 text-slate-500 text-xs">
                    Belum ada riwayat sesi latihan.
                    <div class="mt-3">
                        <Link
                            :href="route('toefl.practice.structure.play')"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-cyan-500 text-slate-950 hover:bg-cyan-400 transition-all shadow-md"
                        >
                            <span>🎯 Mulai Latihan Sekarang</span>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- MODAL: DETAILED SESSION REVIEW -->
            <div v-if="showReviewModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-md animate-fade-in">
                <div class="rounded-2xl bg-slate-900 border border-slate-800 p-6 sm:p-8 max-w-3xl w-full shadow-2xl space-y-6 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                        <div>
                            <h3 class="text-base font-bold text-white">Review Pembahasan Sesi</h3>
                            <p class="text-xs text-slate-400 mt-0.5">
                                {{ activeReviewSession?.completed_at }} • {{ activeReviewSession?.session_type }}
                            </p>
                        </div>
                        <button @click="showReviewModal = false" class="text-slate-400 hover:text-white text-lg">✕</button>
                    </div>

                    <div v-if="reviewLoading" class="text-center py-12 text-slate-400 text-xs">
                        ⏳ Memuat data pembahasan...
                    </div>

                    <div v-else-if="activeReviewSession" class="space-y-4">
                        <div class="grid grid-cols-3 gap-3">
                            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 text-center">
                                <span class="text-[10px] text-slate-400">Skor Scaled</span>
                                <span class="text-xl font-bold text-white block">{{ activeReviewSession.toefl_scaled_score }}</span>
                            </div>
                            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 text-center">
                                <span class="text-[10px] text-slate-400">Akurasi</span>
                                <span class="text-xl font-bold text-cyan-400 block">{{ Math.round(activeReviewSession.accuracy_percentage) }}%</span>
                            </div>
                            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 text-center">
                                <span class="text-[10px] text-slate-400">Benar / Total</span>
                                <span class="text-xl font-bold text-emerald-400 block">{{ activeReviewSession.correct_count }} / {{ activeReviewSession.total_questions }}</span>
                            </div>
                        </div>

                        <div class="space-y-3 pt-2">
                            <div
                                v-for="(ans, i) in activeReviewSession.answers"
                                :key="i"
                                :class="[
                                    'p-4 rounded-xl border text-xs space-y-2',
                                    ans.is_correct ? 'bg-emerald-500/5 border-emerald-500/20' : 'bg-rose-500/5 border-rose-500/20'
                                ]"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-200">#{{ i + 1 }}. {{ ans.skill_title || 'Structure Question' }}</span>
                                    <span :class="['font-bold px-2 py-0.5 rounded text-[10px]', ans.is_correct ? 'bg-emerald-500/20 text-emerald-400' : 'bg-rose-500/20 text-rose-400']">
                                        {{ ans.is_correct ? '✓ Benar' : `✗ Salah (Jawaban: ${ans.user_answer || '-'}, Kunci: ${ans.correct_answer})` }}
                                    </span>
                                </div>
                                <p class="text-slate-300 font-serif" v-html="formatSentence(ans.sentence, ans.type)"></p>
                                <div class="p-2.5 rounded-lg bg-slate-950/60 text-slate-400 text-[11px] leading-relaxed">
                                    <strong class="text-slate-300">Penjelasan:</strong> {{ ans.explanation }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
