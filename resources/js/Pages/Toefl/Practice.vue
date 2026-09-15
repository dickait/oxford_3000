<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps({
    activeSection: {
        type: String,
        default: 'structure',
    },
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
    initialQuestions: {
        type: Array,
        default: () => [],
    },
});

// Navigation sub-tabs
const currentTab = ref('dashboard'); // 'dashboard' | 'practice' | 'history'

// Reactive dashboard stats (synced on session submit)
const userStats = ref({ ...props.stats });

// ==========================================
// PRACTICE SESSION ENGINE STATE
// ==========================================
const sessionActive = ref(false);
const sessionType = ref('standard'); // 'standard' | 'ai_drill' | 'custom'
const activeSkillId = ref(null);
const activeSkillTitle = ref('');
const activeModelName = ref(null);

const sessionQuestions = ref([]);
const currentIndex = ref(0);
const userAnswers = ref({}); // { [question_id]: { answer: 'A', time_taken: 12 } }

// Timer state
const sessionTimer = ref(0); // in seconds
const questionTimer = ref(0);
let sessionInterval = null;
let questionInterval = null;

// Submission & Results state
const isSubmitting = ref(false);
const showResultModal = ref(false);
const sessionResult = ref(null);

// Review session state
const showReviewModal = ref(false);
const reviewLoading = ref(false);
const activeReviewSession = ref(null);

// ==========================================
// AI LLM DRILL GENERATOR MODAL STATE
// ==========================================
const showAiModal = ref(false);
const ollamaHost = ref('http://localhost:11434');
const ollamaStatus = ref('idle'); // 'idle' | 'checking' | 'connected' | 'error'
const ollamaModels = ref([]);
const selectedModel = ref('qwen2.5:7b');
const aiSkillId = ref('');
const aiQuestionCount = ref(3); // Default 3 for snappy local generation
const aiGenerating = ref(false);
const aiElapsedSeconds = ref(0);
let aiInterval = null;
const aiErrorMessage = ref('');

// ==========================================
// COMPUTED PROPERTIES
// ==========================================
const currentQuestion = computed(() => {
    if (sessionQuestions.value.length === 0) return null;
    return sessionQuestions.value[currentIndex.value] || null;
});

const currentSelectedAnswer = computed(() => {
    if (!currentQuestion.value) return null;
    return userAnswers.value[currentQuestion.value.id]?.answer || null;
});

const totalQuestionsCount = computed(() => sessionQuestions.value.length);
const answeredQuestionsCount = computed(() => {
    return Object.values(userAnswers.value).filter(a => a && a.answer).length;
});

const progressPercentage = computed(() => {
    if (totalQuestionsCount.value === 0) return 0;
    return Math.round((answeredQuestionsCount.value / totalQuestionsCount.value) * 100);
});

// Scaled Score Badge Metadata
const scaledScoreBadge = computed(() => {
    const score = userStats.value.estimated_scaled_score || 31;
    if (score >= 65) return { label: 'Expert / Near-Native', color: 'text-emerald-400 bg-emerald-500/10 border-emerald-500/30' };
    if (score >= 58) return { label: 'Advanced Master', color: 'text-cyan-400 bg-cyan-500/10 border-cyan-500/30' };
    if (score >= 50) return { label: 'Upper Intermediate', color: 'text-blue-400 bg-blue-500/10 border-blue-500/30' };
    if (score >= 42) return { label: 'Intermediate', color: 'text-amber-400 bg-amber-500/10 border-amber-500/30' };
    if (score >= 35) return { label: 'Elementary', color: 'text-orange-400 bg-orange-500/10 border-orange-500/30' };
    return { label: 'Novice Learner', color: 'text-zinc-400 bg-zinc-500/10 border-zinc-500/30' };
});

// Format seconds into MM:SS or HH:MM
const formatTime = (seconds) => {
    const mins = Math.floor(seconds / 60);
    const secs = seconds % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
};

const formatTotalHours = (seconds) => {
    if (!seconds) return '0 m';
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    if (hours > 0) return `${hours}j ${minutes}m`;
    return `${minutes} menit`;
};

// Format sentence with underlined Part B segments and styled blank lines
const formatSentence = (sentence, type) => {
    if (!sentence) return '';
    if (type === 'part_b') {
        return sentence
            .replace(/\{([^}]+)\}\s*\(([A-D])\)/g, '<span class="underline decoration-cyan-400 decoration-2 font-bold text-cyan-100 underline-offset-4">$1</span> <span class="text-xs font-black text-cyan-400 font-sans tracking-tight bg-cyan-500/10 px-1 py-0.5 rounded border border-cyan-500/20">($2)</span>')
            .replace(/\[([A-D]):\s*([^\]]+)\]/g, '<span class="underline decoration-cyan-400 decoration-2 font-bold text-cyan-100 underline-offset-4">$2</span> <span class="text-xs font-black text-cyan-400 font-sans tracking-tight bg-cyan-500/10 px-1 py-0.5 rounded border border-cyan-500/20">($1)</span>');
    }
    return sentence.replace(/_{3,}/g, '<span class="inline-block min-w-[80px] text-center border-b-2 border-cyan-400 font-mono text-cyan-300 font-bold bg-cyan-500/10 px-2 py-0.5 rounded-sm">_______</span>');
};

// ==========================================
// PRACTICE SESSION CONTROLS
// ==========================================
const startPracticeSession = async (type = 'standard', skillId = null, questions = null, modelName = null) => {
    sessionType.value = type;
    activeSkillId.value = skillId;
    activeModelName.value = modelName;
    currentIndex.value = 0;
    userAnswers.value = {};
    sessionTimer.value = 0;
    questionTimer.value = 0;
    sessionResult.value = null;

    if (skillId) {
        const found = props.skills.find(s => s.id === skillId);
        activeSkillTitle.value = found ? found.title : '';
    } else {
        activeSkillTitle.value = type === 'ai_drill' ? 'AI Targeted Mix Drill' : 'Standard 15-Question Practice';
    }

    if (questions && questions.length > 0) {
        sessionQuestions.value = questions;
        launchSession();
    } else {
        try {
            const res = await axios.get('/toefl/api/questions', {
                params: { skill_id: skillId, limit: 15 }
            });
            if (res.data.status === 'success' && res.data.questions.length > 0) {
                sessionQuestions.value = res.data.questions;
                launchSession();
            }
        } catch (e) {
            console.error('Gagal memuat soal latihan:', e);
            alert('Gagal memuat soal. Silakan coba lagi.');
        }
    }
};

const launchSession = () => {
    sessionActive.value = true;
    currentTab.value = 'practice';
    startTimers();
};

const selectAnswer = (optionId) => {
    if (!currentQuestion.value || isSubmitting.value) return;

    const qId = currentQuestion.value.id;
    userAnswers.value[qId] = {
        answer: optionId,
        time_taken: questionTimer.value,
    };
};

const goToQuestion = (index) => {
    if (index >= 0 && index < sessionQuestions.value.length) {
        currentIndex.value = index;
        questionTimer.value = 0;
    }
};

const nextQuestion = () => {
    if (currentIndex.value < sessionQuestions.value.length - 1) {
        goToQuestion(currentIndex.value + 1);
    }
};

const prevQuestion = () => {
    if (currentIndex.value > 0) {
        goToQuestion(currentIndex.value - 1);
    }
};

const startTimers = () => {
    stopTimers();
    sessionInterval = setInterval(() => {
        sessionTimer.value++;
    }, 1000);

    questionInterval = setInterval(() => {
        questionTimer.value++;
    }, 1000);
};

const stopTimers = () => {
    if (sessionInterval) clearInterval(sessionInterval);
    if (questionInterval) clearInterval(questionInterval);
    sessionInterval = null;
    questionInterval = null;
};

const submitSession = async () => {
    if (isSubmitting.value) return;

    const unanswered = totalQuestionsCount.value - answeredQuestionsCount.value;
    if (unanswered > 0) {
        const confirmSubmit = confirm(`Masih ada ${unanswered} soal yang belum dijawab. Apakah Anda yakin ingin mengumpulkan latihan sekarang?`);
        if (!confirmSubmit) return;
    }

    isSubmitting.value = true;
    stopTimers();

    const answersPayload = sessionQuestions.value.map(q => {
        const ans = userAnswers.value[q.id];
        return {
            question_id: q.id,
            answer: ans?.answer || null,
            time_taken: ans?.time_taken || 0,
        };
    });

    try {
        const res = await axios.post('/toefl/api/practice/submit', {
            section: 'structure',
            session_type: sessionType.value,
            skill_id: activeSkillId.value,
            time_spent_seconds: sessionTimer.value,
            ai_model_used: activeModelName.value,
            answers: answersPayload,
        });

        if (res.data.status === 'success') {
            sessionResult.value = res.data.result;
            userStats.value = res.data.stats;
            showResultModal.value = true;
            sessionActive.value = false;
        }
    } catch (e) {
        console.error('Gagal mengirimkan latihan:', e);
        alert('Terjadi kesalahan saat mengumpulkan latihan. Silakan coba lagi.');
        startTimers();
    } finally {
        isSubmitting.value = false;
    }
};

const closeResultModal = () => {
    showResultModal.value = false;
    currentTab.value = 'dashboard';
};

// ==========================================
// SESSION REVIEW
// ==========================================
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
            timeout: 320000 // 320s to allow local model loading and generation
        });

        if (res.data.status === 'success' && res.data.questions.length > 0) {
            showAiModal.value = false;
            startPracticeSession('ai_drill', aiSkillId.value ? parseInt(aiSkillId.value, 10) : null, res.data.questions, selectedModel.value);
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

// Keyboard listener for fast answering (A, B, C, D, Arrows, Enter)
const handleKeydown = (e) => {
    if (!sessionActive.value || showResultModal.value || showAiModal.value || showReviewModal.value) return;

    const key = e.key.toUpperCase();
    if (['A', 'B', 'C', 'D'].includes(key)) {
        selectAnswer(key);
    } else if (e.key === 'ArrowRight') {
        nextQuestion();
    } else if (e.key === 'ArrowLeft') {
        prevQuestion();
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown);
    stopTimers();
});
</script>

<template>
    <Head title="TOEFL ITP Section 2: Structure & Written Expression Practice & Dashboard" />

    <AuthenticatedLayout>
        <Head title="TOEFL ITP Section 2: Structure & Written Expression Practice & Dashboard" />

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
            <!-- Breadcrumbs Navigation (Clean, Separated) -->
            <nav class="flex items-center gap-2 text-xs text-slate-400 select-none overflow-x-auto pb-1 scrollbar-none" aria-label="Breadcrumb">
                <Link :href="route('dashboard')" class="hover:text-slate-200 transition-colors shrink-0">
                    Dashboard
                </Link>
                <span class="text-slate-600 shrink-0">/</span>
                <span class="text-slate-400 shrink-0">
                    Pilar Master
                </span>
                <span class="text-slate-600 shrink-0">/</span>
                <span class="text-slate-400 shrink-0">
                    TOEFL ITP
                </span>
                <span class="text-slate-600 shrink-0">/</span>
                <Link :href="route('toefl.practice.structure')" class="hover:text-cyan-300 text-slate-300 transition-colors shrink-0">
                    Latihan Soal
                </Link>
                <span class="text-slate-600 shrink-0">/</span>
                <span class="text-cyan-300 font-semibold px-2.5 py-0.5 rounded-full bg-cyan-500/10 border border-cyan-500/30 shrink-0">
                    Section 2: Structure & Written Expression
                </span>
            </nav>

            <!-- Hero Header Card (Standard Card Layout) -->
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

                <!-- Sub Tabs Navigation -->
                <div class="flex items-center gap-2 mt-6 pt-5 border-t border-slate-800/80 overflow-x-auto">
                    <button
                        @click="currentTab = 'dashboard'"
                        :class="[
                            'px-4 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 shrink-0',
                            currentTab === 'dashboard'
                                ? 'bg-cyan-500 text-slate-950 font-black shadow-lg shadow-cyan-500/20 scale-[1.02]'
                                : 'bg-slate-800/60 text-slate-300 hover:text-white hover:bg-slate-800 border border-slate-700/60'
                        ]"
                    >
                        <span>📊</span>
                        <span>Dashboard & Progres</span>
                    </button>

                    <button
                        @click="currentTab = 'practice'"
                        :class="[
                            'px-4 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 shrink-0',
                            currentTab === 'practice'
                                ? 'bg-cyan-500 text-slate-950 font-black shadow-lg shadow-cyan-500/20 scale-[1.02]'
                                : 'bg-slate-800/60 text-slate-300 hover:text-white hover:bg-slate-800 border border-slate-700/60'
                        ]"
                    >
                        <span>🎯</span>
                        <span>Latihan Aktif</span>
                        <span v-if="sessionActive" class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    </button>

                    <button
                        @click="currentTab = 'history'"
                        :class="[
                            'px-4 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 shrink-0',
                            currentTab === 'history'
                                ? 'bg-cyan-500 text-slate-950 font-black shadow-lg shadow-cyan-500/20 scale-[1.02]'
                                : 'bg-slate-800/60 text-slate-300 hover:text-white hover:bg-slate-800 border border-slate-700/60'
                        ]"
                    >
                        <span>📜</span>
                        <span>Riwayat Sesi</span>
                        <span :class="['px-1.5 py-0.2 text-[10px] rounded-full font-bold', currentTab === 'history' ? 'bg-slate-950 text-cyan-300' : 'bg-slate-800 text-slate-400']">
                            {{ userStats.total_sessions || 0 }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- TAB CONTENT AREA -->
            <div>

                <!-- ========================================================= -->
                <!-- TAB 1: DASHBOARD & PROGRESS ANALYTICS                     -->
                <!-- ========================================================= -->
                <div v-if="currentTab === 'dashboard'" class="space-y-6">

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
                                    {{ userStats.estimated_scaled_score || 31 }}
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
                                    {{ userStats.overall_accuracy || 0 }}%
                                </span>
                            </div>
                            <p class="text-xs text-slate-400 mt-3">
                                <strong class="text-slate-200">{{ userStats.total_correct || 0 }}</strong> dari {{ userStats.total_questions || 0 }} soal terjawab benar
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
                                    {{ userStats.total_sessions || 0 }}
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
                                    {{ formatTotalHours(userStats.total_time_seconds) }}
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
                                @click="startPracticeSession('standard', null)"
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
                                v-for="skill in userStats.skill_mastery"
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
                                    @click="startPracticeSession('standard', skill.id)"
                                    class="mt-3.5 w-full py-1.5 rounded-lg text-[11px] font-bold bg-slate-800/80 text-slate-300 hover:text-cyan-400 hover:bg-slate-800 border border-slate-700/60 transition-all flex items-center justify-center gap-1.5"
                                >
                                    <span>🎯 Latih Skill Ini</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- SCORE PROGRESSION HISTORY -->
                    <div v-if="userStats.score_history && userStats.score_history.length > 0" class="rounded-2xl bg-slate-900/70 border border-slate-800/80 p-6 shadow-lg">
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
                                v-for="(sess, i) in userStats.score_history"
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
                </div>

                <!-- ========================================================= -->
                <!-- TAB 2: ACTIVE PRACTICE ENGINE                             -->
                <!-- ========================================================= -->
                <div v-if="currentTab === 'practice'" class="space-y-6">

                    <!-- IF NO ACTIVE SESSION IS RUNNING -->
                    <div v-if="!sessionActive" class="rounded-2xl bg-slate-900/80 border border-slate-800 p-8 text-center max-w-2xl mx-auto shadow-xl">
                        <div class="w-16 h-16 rounded-2xl bg-cyan-500/10 border border-cyan-500/20 text-cyan-400 flex items-center justify-center text-3xl mx-auto mb-4">
                            🎯
                        </div>
                        <h2 class="text-2xl font-black text-white">Siap Memulai Latihan?</h2>
                        <p class="text-xs text-slate-400 mt-2 max-w-md mx-auto leading-relaxed">
                            Pilih mode latihan standar atau gunakan AI Generator untuk drilling tak terbatas dengan model Ollama lokal Anda.
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-8">
                            <button
                                @click="startPracticeSession('standard', null)"
                                class="p-4 rounded-xl bg-slate-800 hover:bg-slate-750 border border-cyan-500/30 hover:border-cyan-500/60 text-left transition-all group"
                            >
                                <span class="text-xl block mb-2">📘</span>
                                <strong class="text-sm font-bold text-white group-hover:text-cyan-400 transition-colors block">
                                    Latihan Standar (15 Soal)
                                </strong>
                                <span class="text-[11px] text-slate-400 block mt-1">
                                    Bank soal resmi terkurasi mencakup Structure & Written Expression.
                                </span>
                            </button>

                            <button
                                @click="openAiGeneratorModal"
                                class="p-4 rounded-xl bg-slate-800 hover:bg-slate-750 border border-emerald-500/30 hover:border-emerald-500/60 text-left transition-all group"
                            >
                                <span class="text-xl block mb-2">⚡</span>
                                <strong class="text-sm font-bold text-white group-hover:text-emerald-400 transition-colors block">
                                    AI Targeted Drill (Ollama)
                                </strong>
                                <span class="text-[11px] text-slate-400 block mt-1">
                                    Generate 5-15 butir soal baru sesuai skill pilihan Anda secara offline.
                                </span>
                            </button>
                        </div>
                    </div>

                    <!-- ACTIVE PRACTICE EXAM CONTAINER -->
                    <div v-else class="space-y-6">

                        <!-- TOP SESSION STATUS BAR -->
                        <div class="rounded-2xl bg-slate-900/90 border border-slate-800/90 p-4 shadow-lg flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <div class="px-3 py-1 rounded-lg text-xs font-bold bg-cyan-500/10 text-cyan-400 border border-cyan-500/20">
                                    {{ activeSkillTitle }}
                                </div>
                                <span v-if="activeModelName" class="text-xs text-emerald-400 font-semibold flex items-center gap-1">
                                    <span>⚡</span> {{ activeModelName }}
                                </span>
                            </div>

                            <!-- Timers & Progress Info -->
                            <div class="flex items-center gap-4">
                                <div class="flex items-center gap-2 text-xs font-bold bg-slate-950 px-3 py-1.5 rounded-lg border border-slate-800">
                                    <span class="text-slate-400">⏱️ Total:</span>
                                    <span class="text-cyan-400 font-mono">{{ formatTime(sessionTimer) }}</span>
                                </div>

                                <div class="flex items-center gap-2 text-xs font-bold bg-slate-950 px-3 py-1.5 rounded-lg border border-slate-800">
                                    <span class="text-slate-400">⏳ Soal:</span>
                                    <span class="text-amber-400 font-mono">{{ formatTime(questionTimer) }}</span>
                                </div>

                                <button
                                    @click="submitSession"
                                    :disabled="isSubmitting"
                                    class="px-4 py-1.5 rounded-lg text-xs font-bold bg-gradient-to-r from-emerald-500 to-teal-500 text-slate-950 hover:from-emerald-400 hover:to-teal-400 shadow-md transition-all disabled:opacity-50"
                                >
                                    {{ isSubmitting ? 'Mengumpulkan...' : 'Selesai & Kumpulkan' }}
                                </button>
                            </div>
                        </div>

                        <!-- QUESTION PALETTE NAVIGATION BAR -->
                        <div class="rounded-xl bg-slate-900/70 border border-slate-800/80 p-3">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-bold text-slate-400">
                                    Navigasi Soal: <strong class="text-slate-200">{{ currentIndex + 1 }} / {{ totalQuestionsCount }}</strong>
                                </span>
                                <span class="text-xs text-slate-400 font-semibold">
                                    Terjawab: <strong class="text-cyan-400">{{ answeredQuestionsCount }}</strong> / {{ totalQuestionsCount }} ({{ progressPercentage }}%)
                                </span>
                            </div>

                            <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
                                <button
                                    v-for="(q, idx) in sessionQuestions"
                                    :key="q.id"
                                    @click="goToQuestion(idx)"
                                    :class="[
                                        'min-w-[32px] h-8 rounded-lg text-xs font-bold transition-all flex items-center justify-center border',
                                        currentIndex === idx
                                            ? 'bg-cyan-500 text-slate-950 border-cyan-400 shadow-md scale-105'
                                            : userAnswers[q.id]?.answer
                                                ? 'bg-slate-800 text-cyan-400 border-cyan-500/30'
                                                : 'bg-slate-950/60 text-slate-400 border-slate-800 hover:border-slate-700'
                                    ]"
                                >
                                    {{ idx + 1 }}
                                </button>
                            </div>
                        </div>

                        <!-- CURRENT QUESTION CARD -->
                        <div v-if="currentQuestion" class="rounded-2xl bg-slate-900/90 border border-slate-800 p-6 sm:p-8 shadow-xl">
                            <!-- Question Type & Trap Metadata -->
                            <div class="flex items-center justify-between gap-2 mb-4 border-b border-slate-800/80 pb-3">
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded text-[11px] font-bold uppercase tracking-wider bg-slate-800 text-cyan-400 border border-slate-700">
                                        {{ currentQuestion.type === 'part_a' ? 'Part A: Structure Completion' : 'Part B: Written Expression' }}
                                    </span>
                                    <span v-if="currentQuestion.skill_title" class="text-xs text-slate-400 font-medium">
                                        {{ currentQuestion.skill_title }}
                                    </span>
                                </div>

                                <span v-if="currentQuestion.trap_type" class="text-[11px] font-medium text-amber-400/90 bg-amber-500/10 px-2.5 py-0.5 rounded-full border border-amber-500/20">
                                    Trap: {{ currentQuestion.trap_type }}
                                </span>
                            </div>

                            <!-- Sentence Display -->
                            <div class="my-6 p-5 rounded-xl bg-slate-950/80 border border-slate-800/90">
                                <p class="text-base sm:text-lg font-medium text-slate-100 leading-relaxed font-serif" v-html="formatSentence(currentQuestion.sentence, currentQuestion.type)"></p>
                            </div>

                            <!-- Options A, B, C, D -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-6">
                                <button
                                    v-for="opt in currentQuestion.options"
                                    :key="opt.id"
                                    @click="selectAnswer(opt.id)"
                                    :class="[
                                        'p-4 rounded-xl text-left font-medium text-sm transition-all border flex items-start gap-3.5',
                                        currentSelectedAnswer === opt.id
                                            ? 'bg-cyan-500/15 border-cyan-400 text-cyan-300 shadow-md scale-[1.01]'
                                            : 'bg-slate-950/50 border-slate-800/90 text-slate-300 hover:bg-slate-800/50 hover:border-slate-700'
                                    ]"
                                >
                                    <span
                                        :class="[
                                            'w-7 h-7 rounded-lg text-xs font-bold flex items-center justify-center shrink-0 border',
                                            currentSelectedAnswer === opt.id
                                                ? 'bg-cyan-500 text-slate-950 border-cyan-400 font-black'
                                                : 'bg-slate-800 text-slate-400 border-slate-700'
                                        ]"
                                    >
                                        {{ opt.id }}
                                    </span>
                                    <span class="pt-0.5 leading-snug">{{ opt.text }}</span>
                                </button>
                            </div>

                            <!-- Question Navigation Controls -->
                            <div class="flex items-center justify-between mt-8 pt-6 border-t border-slate-800/80">
                                <button
                                    @click="prevQuestion"
                                    :disabled="currentIndex === 0"
                                    class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-800 text-slate-300 hover:bg-slate-700 disabled:opacity-40 disabled:cursor-not-allowed transition-all"
                                >
                                    ← Soal Sebelumnya
                                </button>

                                <span class="text-xs text-slate-500 font-medium hidden sm:inline-block">
                                    Shortcut: Tekan A, B, C, D atau Panah Kiri/Kanan
                                </span>

                                <button
                                    v-if="currentIndex < sessionQuestions.length - 1"
                                    @click="nextQuestion"
                                    class="px-5 py-2 rounded-xl text-xs font-bold bg-cyan-500 text-slate-950 hover:bg-cyan-400 shadow-md transition-all"
                                >
                                    Soal Berikutnya →
                                </button>
                                <button
                                    v-else
                                    @click="submitSession"
                                    class="px-5 py-2 rounded-xl text-xs font-bold bg-gradient-to-r from-emerald-500 to-teal-500 text-slate-950 hover:from-emerald-400 hover:to-teal-400 shadow-md transition-all"
                                >
                                    Selesai & Kumpulkan 🏁
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- TAB 3: SESSION HISTORY                                    -->
                <!-- ========================================================= -->
                <div v-if="currentTab === 'history'" class="space-y-6">
                    <div class="rounded-2xl bg-slate-900/70 border border-slate-800/80 p-6 shadow-lg">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h2 class="text-lg font-bold text-white flex items-center gap-2">
                                    <span>📜 Riwayat Sesi Latihan TOEFL Structure</span>
                                </h2>
                                <p class="text-xs text-slate-400 mt-0.5">
                                    Daftar seluruh sesi latihan yang telah selesai dikerjakan beserta pembahasan tiap butir soal.
                                </p>
                            </div>
                        </div>

                        <div v-if="userStats.recent_sessions && userStats.recent_sessions.length > 0" class="overflow-x-auto mt-4">
                            <table class="w-full text-left text-xs text-slate-300">
                                <thead class="bg-slate-950/80 text-slate-400 uppercase text-[10px] font-bold border-b border-slate-800">
                                    <tr>
                                        <th class="py-3 px-4">Tanggal & Waktu</th>
                                        <th class="py-3 px-4">Tipe Sesi</th>
                                        <th class="py-3 px-4">Fokus Skill / Model</th>
                                        <th class="py-3 px-4 text-center">Soal</th>
                                        <th class="py-3 px-4 text-center">Akurasi</th>
                                        <th class="py-3 px-4 text-center">Scaled Score</th>
                                        <th class="py-3 px-4 text-center">Durasi</th>
                                        <th class="py-3 px-4 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-800/60">
                                    <tr v-for="s in userStats.recent_sessions" :key="s.id" class="hover:bg-slate-800/30 transition-colors">
                                        <td class="py-3.5 px-4 font-medium text-slate-200 whitespace-nowrap">{{ s.completed_at }}</td>
                                        <td class="py-3.5 px-4">
                                            <span :class="['px-2 py-0.5 rounded text-[10px] font-bold uppercase', s.session_type === 'ai_drill' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/20']">
                                                {{ s.session_type === 'ai_drill' ? 'AI Drill' : 'Standard' }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 text-slate-400">
                                            {{ s.skill_title || s.ai_model_used || 'Mixed Practice' }}
                                        </td>
                                        <td class="py-3.5 px-4 text-center font-semibold text-slate-200">
                                            {{ s.correct_count }} / {{ s.total_questions }}
                                        </td>
                                        <td class="py-3.5 px-4 text-center">
                                            <span :class="['font-bold', s.accuracy_percentage >= 80 ? 'text-emerald-400' : s.accuracy_percentage >= 60 ? 'text-amber-400' : 'text-rose-400']">
                                                {{ Math.round(s.accuracy_percentage) }}%
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded bg-slate-800 text-cyan-300 font-bold border border-slate-700">
                                                {{ s.toefl_scaled_score }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 text-center text-slate-400">
                                            {{ formatTime(s.time_spent_seconds) }}
                                        </td>
                                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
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
                            Belum ada riwayat sesi latihan. Mulai latihan untuk mencatat kemajuan belajar Anda!
                        </div>
                    </div>
                </div>

            </div>

            <!-- ========================================================= -->
            <!-- MODAL: AI LLM DRILL GENERATOR CONFIGURATION               -->
            <!-- ========================================================= -->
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

            <!-- ========================================================= -->
            <!-- MODAL: RESULT SUBMISSION POPUP                            -->
            <!-- ========================================================= -->
            <div v-if="showResultModal && sessionResult" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-md animate-fade-in">
                <div class="rounded-2xl bg-slate-900 border border-slate-800 p-6 sm:p-8 max-w-2xl w-full shadow-2xl space-y-6 max-h-[90vh] overflow-y-auto">
                    <div class="text-center">
                        <div class="w-16 h-16 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center text-3xl mx-auto mb-3">
                            🏆
                        </div>
                        <h2 class="text-2xl font-black text-white">Sesi Latihan Selesai!</h2>
                        <p class="text-xs text-slate-400 mt-1">Hasil performa latihan Anda telah tercatat ke dalam database.</p>
                    </div>

                    <!-- Result KPIs -->
                    <div class="grid grid-cols-3 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-950 border border-slate-800 text-center">
                            <span class="text-[10px] uppercase font-bold text-slate-400">Skor Scaled</span>
                            <span class="text-2xl font-black text-white block mt-1">
                                {{ sessionResult.toefl_scaled_score }} <span class="text-xs text-slate-500 font-normal">/ 68</span>
                            </span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-950 border border-slate-800 text-center">
                            <span class="text-[10px] uppercase font-bold text-slate-400">Akurasi</span>
                            <span class="text-2xl font-black text-cyan-400 block mt-1">
                                {{ Math.round(sessionResult.accuracy_percentage) }}%
                            </span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-950 border border-slate-800 text-center">
                            <span class="text-[10px] uppercase font-bold text-slate-400">Benar / Total</span>
                            <span class="text-2xl font-black text-emerald-400 block mt-1">
                                {{ sessionResult.correct_count }} / {{ sessionResult.total_questions }}
                            </span>
                        </div>
                    </div>

                    <!-- Detailed Questions Breakdown -->
                    <div class="space-y-3">
                        <h4 class="text-xs font-bold text-slate-300 uppercase tracking-wider">Pembahasan Ringkas</h4>
                        <div
                            v-for="(item, idx) in sessionResult.detailed_results"
                            :key="idx"
                            :class="[
                                'p-4 rounded-xl border text-xs space-y-2',
                                item.is_correct
                                    ? 'bg-emerald-500/5 border-emerald-500/20'
                                    : 'bg-rose-500/5 border-rose-500/20'
                            ]"
                        >
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-200">#{{ idx + 1 }}. {{ item.skill_title || 'Structure Question' }}</span>
                                <span :class="['font-bold px-2 py-0.5 rounded text-[10px]', item.is_correct ? 'bg-emerald-500/20 text-emerald-400' : 'bg-rose-500/20 text-rose-400']">
                                    {{ item.is_correct ? '✓ Benar' : `✗ Salah (Kunci: ${item.correct_answer})` }}
                                </span>
                            </div>
                            <p class="text-slate-300 font-serif" v-html="formatSentence(item.sentence, item.type)"></p>
                            <div class="p-2.5 rounded-lg bg-slate-950/60 text-slate-400 text-[11px] leading-relaxed">
                                <strong class="text-slate-300">Penjelasan:</strong> {{ item.explanation }}
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-800 flex justify-end">
                        <button
                            @click="closeResultModal"
                            class="px-6 py-2.5 rounded-xl font-bold text-xs bg-cyan-500 text-slate-950 hover:bg-cyan-400 transition-all shadow-md"
                        >
                            Kembali ke Dashboard 📊
                        </button>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- MODAL: DETAILED SESSION REVIEW                            -->
            <!-- ========================================================= -->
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
