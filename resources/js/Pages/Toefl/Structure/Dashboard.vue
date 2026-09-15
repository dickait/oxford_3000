<script setup>
import { computed, onMounted, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';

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

// ==========================================
// AI LLM DRILL GENERATOR MODAL STATE
// ==========================================
const showAiModal = ref(false);
const ollamaHost = ref('http://localhost:11434');
const ollamaStatus = ref('idle'); // 'idle' | 'checking' | 'connected' | 'error'
const ollamaModels = ref([]);
const selectedModel = ref('qwen2.5:7b');
const aiSkillId = ref('');
const aiQuestionCount = ref(3);
const aiGenerating = ref(false);
const aiElapsedSeconds = ref(0);
let aiInterval = null;
const aiErrorMessage = ref('');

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

// ==========================================
// OLLAMA AI DRILL GENERATION
// ==========================================
const openAiGeneratorModal = async () => {
    showAiModal.value = true;
    aiErrorMessage.value = '';
    await checkOllamaConnection();
};

const checkOllamaConnection = async () => {
    ollamaStatus.value = 'checking';
    try {
        const res = await axios.get('/toefl/api/llm/models', {
            params: { host: ollamaHost.value }
        });
        if (res.data.status === 'connected') {
            ollamaStatus.value = 'connected';
            ollamaModels.value = res.data.models;
            if (ollamaModels.value.length > 0 && !selectedModel.value) {
                selectedModel.value = ollamaModels.value[0].name;
            }
        } else {
            ollamaStatus.value = 'error';
            aiErrorMessage.value = res.data.message || 'Gagal terhubung ke Ollama.';
        }
    } catch (e) {
        ollamaStatus.value = 'error';
        aiErrorMessage.value = 'Tidak dapat menghubungi backend Ollama.';
    }
};

const generateAndStartAiDrill = async () => {
    if (!selectedModel.value) {
        alert('Silakan pilih model AI terlebih dahulu.');
        return;
    }

    aiGenerating.value = true;
    aiErrorMessage.value = '';
    aiElapsedSeconds.value = 0;

    if (aiInterval) clearInterval(aiInterval);
    aiInterval = setInterval(() => {
        aiElapsedSeconds.value++;
    }, 1000);

    try {
        const res = await axios.post('/toefl/api/llm/generate-drill', {
            provider: 'ollama',
            host: ollamaHost.value,
            model: selectedModel.value,
            skill_id: aiSkillId.value ? parseInt(aiSkillId.value, 10) : null,
            count: parseInt(aiQuestionCount.value, 10),
        }, {
            timeout: 320000
        });

        if (res.data.status === 'success' && res.data.questions.length > 0) {
            showAiModal.value = false;
            // Store generated questions in sessionStorage and navigate to play page
            sessionStorage.setItem('vocab_toefl_custom_drill', JSON.stringify({
                type: 'ai_drill',
                model: selectedModel.value,
                skill_id: aiSkillId.value ? parseInt(aiSkillId.value, 10) : null,
                questions: res.data.questions,
            }));
            router.visit(route('toefl.practice.structure.play'));
        } else {
            aiErrorMessage.value = 'Gagal menghasilkan butir soal AI. Silakan coba lagi.';
        }
    } catch (e) {
        if (e.code === 'ECONNABORTED' || e.message?.includes('timeout')) {
            aiErrorMessage.value = 'Waktu inferensi habis (timeout). Coba pilih jumlah soal lebih sedikit (misal 3 soal) atau pastikan model sudah dimuat ke GPU/RAM.';
        } else {
            const msg = e.response?.data?.message || e.message || 'Terjadi kesalahan saat generate soal.';
            aiErrorMessage.value = msg;
        }
    } finally {
        aiGenerating.value = false;
        if (aiInterval) clearInterval(aiInterval);
        aiInterval = null;
    }
};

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
                    Dashboard Progres
                </span>
            </nav>

            <!-- Hero Header Card -->
            <div class="relative overflow-hidden rounded-3xl border border-slate-800 bg-gradient-to-br from-slate-900 via-slate-900/95 to-slate-950 p-6 sm:p-8 shadow-2xl">
                <div class="absolute -top-24 -right-24 w-80 h-80 bg-cyan-500/10 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>

                <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="space-y-3 max-w-2xl">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold tracking-wider uppercase border border-cyan-500/30 bg-cyan-500/10 text-cyan-400">
                            <span>🎯</span>
                            <span>Section 2 Engine · ETS Scaled Score 31 – 68</span>
                        </div>
                        <h1 class="text-3xl sm:text-4xl font-black text-white tracking-tight">
                            TOEFL Structure Practice Hub
                        </h1>
                        <p class="text-slate-300 text-sm sm:text-base leading-relaxed">
                            Manajemen latihan terarah, analitik penguasaan 12 skill, simulasi bank soal resmi, dan endless targeted drill dengan AI model lokal.
                        </p>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-800/90 text-slate-300 border border-slate-700">
                                🎯 Part A: 1–15 Completion
                            </span>
                            <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-800/90 text-slate-300 border border-slate-700">
                                🔍 Part B: 16–40 Written Expression
                            </span>
                            <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-800/90 text-slate-300 border border-slate-700">
                                ⏱️ Target Waktu: 37 dtk/soal
                            </span>
                        </div>
                    </div>

                    <!-- Top Action Buttons -->
                    <div class="flex flex-col sm:flex-row lg:flex-col gap-3 shrink-0">
                        <Link
                            :href="route('toefl.theory.structure')"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold bg-slate-800/90 text-slate-200 hover:text-white hover:bg-slate-700 border border-slate-700 transition-all shadow-md"
                        >
                            <span>🏛️</span>
                            <span>Buka Theory Codex</span>
                        </Link>

                        <button
                            @click="openAiGeneratorModal"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold bg-gradient-to-r from-emerald-500 to-teal-500 text-slate-950 hover:from-emerald-400 hover:to-teal-400 shadow-lg shadow-emerald-500/20 hover:scale-[1.02] active:scale-[0.98] transition-all"
                        >
                            <span>⚡</span>
                            <span>Generate AI Drill (Ollama)</span>
                        </button>
                    </div>
                </div>

                <!-- Sub Navigation Tabs -->
                <div class="flex items-center gap-2 mt-6 pt-5 border-t border-slate-800/80 flex-wrap">
                    <Link
                        :href="route('toefl.practice.structure')"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-cyan-500 text-slate-950 font-black shadow-lg shadow-cyan-500/20 scale-[1.02] transition-all flex items-center gap-2 shrink-0"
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
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-800/60 text-slate-300 hover:text-white hover:bg-slate-800 border border-slate-700/60 transition-all flex items-center gap-2 shrink-0"
                    >
                        <span>📜</span>
                        <span>Riwayat Sesi</span>
                        <span class="px-1.5 py-0.2 text-[10px] rounded-full bg-slate-800 text-slate-400 font-bold">
                            {{ props.stats.total_sessions || 0 }}
                        </span>
                    </Link>
                </div>
            </div>

            <!-- KPI METRIC CARDS -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Scaled Score Card -->
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 to-slate-900/60 border border-slate-800/80 p-5 shadow-lg">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Estimasi Scaled Score</span>
                        <span class="text-lg">🎯</span>
                    </div>
                    <div class="flex items-baseline gap-2 mt-2">
                        <span class="text-3xl sm:text-4xl font-black text-white tracking-tight">
                            {{ props.stats.estimated_scaled_score || 31 }}
                        </span>
                        <span class="text-sm font-semibold text-slate-500">/ 68</span>
                    </div>
                    <div class="mt-3">
                        <span :class="['inline-block px-2.5 py-1 rounded-md text-[11px] font-bold border', scaledScoreBadge.color]">
                            {{ scaledScoreBadge.label }}
                        </span>
                    </div>
                </div>

                <!-- Overall Accuracy Card -->
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 to-slate-900/60 border border-slate-800/80 p-5 shadow-lg">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Rata-Rata Akurasi</span>
                        <span class="text-lg">📈</span>
                    </div>
                    <div class="flex items-baseline gap-2 mt-2">
                        <span class="text-3xl sm:text-4xl font-black text-cyan-400 tracking-tight">
                            {{ props.stats.overall_accuracy || 0 }}%
                        </span>
                    </div>
                    <p class="text-xs text-slate-400 mt-3">
                        <strong class="text-slate-200">{{ props.stats.total_correct || 0 }}</strong> dari {{ props.stats.total_questions || 0 }} soal terjawab benar
                    </p>
                </div>

                <!-- Total Sessions Card -->
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 to-slate-900/60 border border-slate-800/80 p-5 shadow-lg">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Sesi Selesai</span>
                        <span class="text-lg">🏆</span>
                    </div>
                    <div class="flex items-baseline gap-2 mt-2">
                        <span class="text-3xl sm:text-4xl font-black text-white tracking-tight">
                            {{ props.stats.total_sessions || 0 }}
                        </span>
                        <span class="text-xs text-slate-500">sesi</span>
                    </div>
                    <p class="text-xs text-slate-400 mt-3">
                        Akumulasi latihan terstruktur & AI drill
                    </p>
                </div>

                <!-- Total Study Time Card -->
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 to-slate-900/60 border border-slate-800/80 p-5 shadow-lg">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Waktu Latihan</span>
                        <span class="text-lg">⏱️</span>
                    </div>
                    <div class="flex items-baseline gap-2 mt-2">
                        <span class="text-3xl sm:text-4xl font-black text-emerald-400 tracking-tight">
                            {{ formatTotalHours(props.stats.total_time_seconds) }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-400 mt-3">
                        Total jam fokus pengerjaan soal
                    </p>
                </div>
            </div>

            <!-- QUICK LAUNCH HERO BANNER -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Card Standard Practice -->
                <div class="rounded-2xl bg-gradient-to-br from-slate-900 via-slate-900/80 to-slate-950 border border-slate-800/80 p-6 flex flex-col justify-between hover:border-cyan-500/40 transition-all shadow-md group">
                    <div>
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-cyan-500/10 text-cyan-400 border border-cyan-500/20 mb-3">
                            <span>📘 Bank Soal Terstandar</span>
                        </div>
                        <h2 class="text-xl font-bold text-white group-hover:text-cyan-400 transition-colors">
                            Simulasi 15 Soal Acak
                        </h2>
                        <p class="text-xs text-slate-400 mt-2 leading-relaxed">
                            Kombinasi seimbang antara Part A (Sentence Completion) dan Part B (Written Expression) dengan pacing timer resmi TOEFL.
                        </p>
                    </div>
                    <button
                        @click="startStandardDrill()"
                        class="mt-6 w-full py-2.5 rounded-xl font-bold text-xs bg-slate-800 text-cyan-400 hover:bg-cyan-500 hover:text-slate-950 border border-cyan-500/30 transition-all flex items-center justify-center gap-2 shadow-sm"
                    >
                        <span>🎯 Mulai Latihan Standar</span>
                    </button>
                </div>

                <!-- Card AI Drill -->
                <div class="rounded-2xl bg-gradient-to-br from-slate-900 via-slate-900/80 to-slate-950 border border-slate-800/80 p-6 flex flex-col justify-between hover:border-emerald-500/40 transition-all shadow-md group">
                    <div>
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 mb-3">
                            <span>⚡ Infinite AI Generator</span>
                        </div>
                        <h2 class="text-xl font-bold text-white group-hover:text-emerald-400 transition-colors">
                            Drilling Terfokus Model Ollama
                        </h2>
                        <p class="text-xs text-slate-400 mt-2 leading-relaxed">
                            Generate soal tanpa batas menggunakan model AI lokal di komputer Anda (100% offline & gratis) pada skill yang paling lemah.
                        </p>
                    </div>
                    <button
                        @click="openAiGeneratorModal"
                        class="mt-6 w-full py-2.5 rounded-xl font-bold text-xs bg-emerald-500/10 text-emerald-400 hover:bg-emerald-500 hover:text-slate-950 border border-emerald-500/30 transition-all flex items-center justify-center gap-2 shadow-sm"
                    >
                        <span>⚡ Konfigurasi & Generate Drill</span>
                    </button>
                </div>
            </div>

            <!-- 12-SKILL MASTERY MATRIX -->
            <div class="rounded-2xl bg-slate-900/70 border border-slate-800/80 p-6 shadow-lg">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6">
                    <div>
                        <h2 class="text-lg font-bold text-white flex items-center gap-2">
                            <span>🧭 Matrix Penguasaan 12 Skill TOEFL Structure</span>
                        </h2>
                        <p class="text-xs text-slate-400 mt-0.5">
                            Pantau akurasi per modul rumus dan lakukan targeted drilling pada skill yang membutuhkan perbaikan.
                        </p>
                    </div>
                    <div class="flex items-center gap-3 text-[11px] font-semibold text-slate-400">
                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-400"></span> $\ge 80\%$ Master</span>
                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-amber-400"></span> $60-79\%$ Belajar</span>
                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-rose-400"></span> $< 60\%$ Lemah</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div
                        v-for="skill in props.stats.skill_mastery"
                        :key="skill.id"
                        class="rounded-xl bg-slate-950/60 border border-slate-800/80 p-4 flex flex-col justify-between hover:border-slate-700 transition-all"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-1.5">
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
                                            'h-full rounded-full transition-all duration-500',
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
                            class="mt-3.5 w-full py-1.5 rounded-lg text-[11px] font-bold bg-slate-800/80 text-slate-300 hover:text-cyan-400 hover:bg-slate-800 border border-slate-700/60 transition-all flex items-center justify-center gap-1.5"
                        >
                            <span>🎯 Latih Skill Ini</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- SCORE PROGRESSION HISTORY -->
            <div v-if="props.stats.score_history && props.stats.score_history.length > 0" class="rounded-2xl bg-slate-900/70 border border-slate-800/80 p-6 shadow-lg">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-lg font-bold text-white flex items-center gap-2">
                            <span>📈 Tren Progres 10 Sesi Terakhir</span>
                        </h2>
                        <p class="text-xs text-slate-400 mt-0.5">
                            Grafik pergerakan akurasi (%) dan estimasi skor TOEFL Anda dari waktu ke waktu.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-5 md:grid-cols-10 gap-2 mt-4">
                    <div
                        v-for="(sess, i) in props.stats.score_history"
                        :key="sess.id"
                        class="rounded-xl bg-slate-950/60 border border-slate-800 p-3 text-center hover:border-cyan-500/30 transition-all"
                    >
                        <span class="text-[10px] text-slate-500 block">Sesi #{{ i + 1 }}</span>
                        <span class="text-base font-black text-cyan-400 block mt-0.5">
                            {{ Math.round(sess.accuracy) }}%
                        </span>
                        <span class="text-[10px] font-semibold text-slate-400 block mt-1">
                            Skor: {{ sess.scaled_score }}
                        </span>
                        <span class="text-[9px] text-slate-500 block mt-0.5">{{ sess.date }}</span>
                    </div>
                </div>
            </div>

            <!-- MODAL: AI LLM DRILL GENERATOR CONFIGURATION -->
            <div v-if="showAiModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm animate-fade-in">
                <div class="rounded-2xl bg-slate-900 border border-slate-800 p-6 sm:p-8 max-w-lg w-full shadow-2xl space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                        <div class="flex items-center gap-2">
                            <span class="text-2xl">⚡</span>
                            <div>
                                <h3 class="text-base font-bold text-white">AI LLM Drill Generator</h3>
                                <p class="text-[11px] text-slate-400">Generate soal baru tak terbatas dengan Ollama Lokal</p>
                            </div>
                        </div>
                        <button @click="showAiModal = false" class="text-slate-400 hover:text-white text-lg">✕</button>
                    </div>

                    <!-- Ollama Status Bar -->
                    <div class="rounded-xl bg-slate-950/80 border border-slate-800 p-3.5 space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-400 font-semibold">Status Ollama Server:</span>
                            <span v-if="ollamaStatus === 'checking'" class="text-amber-400 flex items-center gap-1 font-bold">
                                ⏳ Memeriksa koneksi...
                            </span>
                            <span v-else-if="ollamaStatus === 'connected'" class="text-emerald-400 flex items-center gap-1 font-bold">
                                🟢 Terhubung ({{ ollamaModels.length }} model terpasang)
                            </span>
                            <span v-else class="text-rose-400 flex items-center gap-1 font-bold">
                                🔴 Terputus
                            </span>
                        </div>

                        <div class="flex gap-2">
                            <input
                                v-model="ollamaHost"
                                type="text"
                                placeholder="http://localhost:11434"
                                class="w-full text-xs bg-slate-900 border-slate-700 rounded-lg text-slate-200 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 py-1.5 px-2.5"
                            />
                            <button
                                @click="checkOllamaConnection"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-800 text-slate-300 hover:bg-slate-700 border border-slate-700 shrink-0"
                            >
                                Reconnect
                            </button>
                        </div>
                    </div>

                    <!-- Form Controls -->
                    <div class="space-y-4 text-xs">
                        <!-- Model Selector -->
                        <div>
                            <label class="block font-bold text-slate-300 mb-1">Pilih Model AI Ollama</label>
                            <select
                                v-model="selectedModel"
                                class="w-full bg-slate-950 border-slate-800 rounded-xl text-slate-200 text-xs py-2 px-3 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                            >
                                <option v-for="m in ollamaModels" :key="m.name" :value="m.name">
                                    {{ m.name }} ({{ m.size }})
                                </option>
                                <option v-if="ollamaModels.length === 0" value="qwen2.5:7b">qwen2.5:7b (Default)</option>
                                <option v-if="ollamaModels.length === 0" value="llama3.2:3b">llama3.2:3b</option>
                            </select>
                        </div>

                        <!-- Target Skill Selector -->
                        <div>
                            <label class="block font-bold text-slate-300 mb-1">Target Fokus Skill (Opsional)</label>
                            <select
                                v-model="aiSkillId"
                                class="w-full bg-slate-950 border-slate-800 rounded-xl text-slate-200 text-xs py-2 px-3 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                            >
                                <option value="">🎯 Campuran Semua Skill Structure & Written</option>
                                <option v-for="s in props.skills" :key="s.id" :value="s.id">
                                    {{ s.module_code }}: {{ s.title }}
                                </option>
                            </select>
                        </div>

                        <!-- Question Count -->
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="font-bold text-slate-300">Jumlah Butir Soal per Sesi</label>
                                <span class="text-[10px] text-emerald-400 font-semibold">Rekomendasi: 3 - 5 soal</span>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <button
                                    v-for="count in [3, 5, 10]"
                                    :key="count"
                                    type="button"
                                    @click="aiQuestionCount = count"
                                    :class="[
                                        'py-2 rounded-xl font-bold transition-all border text-center',
                                        aiQuestionCount === count
                                            ? 'bg-emerald-500/20 text-emerald-400 border-emerald-500/40'
                                            : 'bg-slate-950 text-slate-400 border-slate-800 hover:border-slate-700'
                                    ]"
                                >
                                    {{ count }} Soal
                                </button>
                            </div>
                            <p class="text-[10px] text-slate-500 mt-1.5 leading-relaxed">
                                💡 Semakin sedikit butir soal, semakin cepat proses inferensi lokal selesai.
                            </p>
                        </div>

                        <!-- Error Banner -->
                        <div v-if="aiErrorMessage" class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs leading-relaxed">
                            ⚠️ {{ aiErrorMessage }}
                        </div>
                    </div>

                    <!-- Modal Actions -->
                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-800">
                        <button
                            @click="showAiModal = false"
                            :disabled="aiGenerating"
                            class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white disabled:opacity-40"
                        >
                            Batal
                        </button>
                        <button
                            @click="generateAndStartAiDrill"
                            :disabled="aiGenerating"
                            class="px-5 py-2.5 rounded-xl text-xs font-bold bg-gradient-to-r from-emerald-500 to-teal-500 text-slate-950 hover:from-emerald-400 hover:to-teal-400 shadow-lg shadow-emerald-500/20 disabled:opacity-50 transition-all flex items-center gap-2"
                        >
                            <span v-if="aiGenerating" class="animate-spin text-sm">⏳</span>
                            <span v-if="aiGenerating">Inferensi AI Berjalan ({{ aiElapsedSeconds }}s)...</span>
                            <span v-else>⚡ Generate & Mulai Drill</span>
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
