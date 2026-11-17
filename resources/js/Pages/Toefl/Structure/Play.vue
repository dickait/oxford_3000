<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps({
    skills: {
        type: Array,
        default: () => [],
    },
    initialQuestions: {
        type: Array,
        default: () => [],
    },
    selectedSkillId: {
        type: [Number, String],
        default: null,
    },
});

// ==========================================
// STATE MACHINE: 'lobby' | 'playing'
// ==========================================
const viewMode = ref('lobby'); // 'lobby' | 'playing'

// ==========================================
// LOBBY SETUP PARAMETERS
// ==========================================
const practiceMode = ref('learning'); // 'learning' (instant feedback) | 'exam' (formal CBT simulation)
const selectedPreset = ref('standard'); // 'quick' | 'standard' | 'full' | 'custom'
const partType = ref('all'); // 'all' | 'part_a' | 'part_b'
const formSkillId = ref(props.selectedSkillId ? String(props.selectedSkillId) : '');
const questionCount = ref(15);
const timerMode = ref('standard'); // 'standard' (37s/soal) | 'stopwatch' (unlimited) | 'custom'
const customTimerMinutes = ref(15);
const showTrapBadge = ref(true);
const showFormulaHint = ref(true);
const showPartLabel = ref(true);
const showSkillLabel = ref(true);
const isLoadingQuestions = ref(false);
const showSectionGuide = ref(true);

// Active Session Engine State
const sessionType = ref('standard');
const activeSkillId = ref(null);
const activeSkillTitle = ref('');
const activeModelName = ref(null);

const sessionQuestions = ref([]);
const currentIndex = ref(0);
const userAnswers = ref({}); // { [question_id]: { answer: 'A', time_taken: 12 } }

// Timers
const sessionTimer = ref(0); // Elapsed seconds (count-up for stopwatch or submission tracking)
const countdownTimer = ref(0); // Remaining seconds for countdown mode
const isCountdown = ref(true);
const questionTimer = ref(0);
let sessionInterval = null;
let questionInterval = null;

// Submission & Results
const isSubmitting = ref(false);
const showResultModal = ref(false);
const sessionResult = ref(null);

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

const calculatedStandardTimeSeconds = computed(() => {
    return Math.max(questionCount.value * 37, 60);
});

const partACount = computed(() => {
    if (questionCount.value < 2) return questionCount.value;
    return Math.min(Math.max(Math.round(questionCount.value * (15 / 40)), 1), questionCount.value - 1);
});

const partBCount = computed(() => {
    return Math.max(0, questionCount.value - partACount.value);
});

// Format MM:SS
const formatTime = (seconds) => {
    const safeSecs = Math.max(0, Math.floor(seconds || 0));
    const mins = Math.floor(safeSecs / 60);
    const secs = safeSecs % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
};

// Sentence highlighter for Part A & Part B
const formatSentence = (sentence, type) => {
    if (!sentence) return '';
    if (type === 'part_b') {
        return sentence
            .replace(/\{([^}]+)\}\s*\(([A-D])\)/g, '<button type="button" class="part-b-token cursor-pointer inline-flex items-center gap-1 mx-1 px-1.5 py-0.5 rounded bg-cyan-500/10 hover:bg-cyan-500/25 border border-cyan-500/30 transition-all font-serif"><span class="underline decoration-cyan-400 decoration-2 font-bold text-cyan-100 underline-offset-4">$1</span><span class="text-[10px] font-black text-cyan-300 font-mono tracking-tight bg-slate-900/80 px-1 py-0.2 rounded border border-cyan-500/40">($2)</span></button>')
            .replace(/\[([A-D]):\s*([^\]]+)\]/g, '<button type="button" class="part-b-token cursor-pointer inline-flex items-center gap-1 mx-1 px-1.5 py-0.5 rounded bg-cyan-500/10 hover:bg-cyan-500/25 border border-cyan-500/30 transition-all font-serif"><span class="underline decoration-cyan-400 decoration-2 font-bold text-cyan-100 underline-offset-4">$2</span><span class="text-[10px] font-black text-cyan-300 font-mono tracking-tight bg-slate-900/80 px-1 py-0.2 rounded border border-cyan-500/40">($1)</span></button>');
    }
    return sentence.replace(/_{3,}/g, '<span class="inline-block min-w-[80px] text-center border-b-2 border-cyan-400 font-mono text-cyan-300 font-bold bg-cyan-500/10 px-2 py-0.5 rounded-sm">_______</span>');
};

// Explanation structured parser (Anti-slop: clean data parsing without fragile HTML string injection)
const parseExplanation = (text) => {
    if (!text) return { paragraphs: [], items: [], header: null };
    
    // Normalize newlines
    const clean = text.replace(/\\r\\n|\\r|\\n/g, '\n').trim();
    const lines = clean.split('\n');
    
    const paragraphs = [];
    const items = [];
    let header = null;
    let inList = false;
    let currentParagraph = '';

    for (let rawLine of lines) {
        const line = rawLine.trim();
        if (!line) {
            if (currentParagraph) {
                paragraphs.push(currentParagraph);
                currentParagraph = '';
            }
            continue;
        }

        if (line.startsWith('Eliminasi:') || line.startsWith('Analisis:')) {
            if (currentParagraph) {
                paragraphs.push(currentParagraph);
                currentParagraph = '';
            }
            header = line.replace(/:$/, '').trim();
            inList = true;
            continue;
        }

        if (inList || line.startsWith('- ') || line.startsWith('• ') || line.startsWith('* ')) {
            const content = line.replace(/^[-•*]\s*/, '').trim();
            if (content) {
                items.push(content);
            }
        } else {
            currentParagraph = currentParagraph ? `${currentParagraph} ${line}` : line;
        }
    }

    if (currentParagraph) {
        paragraphs.push(currentParagraph);
    }

    return { paragraphs, items, header };
};

// ==========================================
// PRESET SHORTCUTS
// ==========================================
// Auto-toggle hint labels based on mode
watch(practiceMode, (mode) => {
    if (mode === 'exam') {
        showPartLabel.value = false;
        showSkillLabel.value = false;
        showTrapBadge.value = false;
        showFormulaHint.value = false;
    } else {
        showPartLabel.value = true;
        showSkillLabel.value = true;
        showTrapBadge.value = true;
        showFormulaHint.value = true;
    }
});

const applyPreset = (preset) => {
    selectedPreset.value = preset;
    if (preset === 'quick') {
        practiceMode.value = 'learning';
        partType.value = 'all';
        questionCount.value = 5;
        timerMode.value = 'standard';
    } else if (preset === 'standard') {
        practiceMode.value = 'exam';
        partType.value = 'all';
        questionCount.value = 15;
        timerMode.value = 'standard';
    } else if (preset === 'full') {
        practiceMode.value = 'exam';
        partType.value = 'all';
        questionCount.value = 40;
        timerMode.value = 'standard';
    }
};

// ==========================================
// START PRACTICE SESSION FROM LOBBY
// ==========================================
const startPracticeFromLobby = async () => {
    isLoadingQuestions.value = true;
    try {
        const skillIdParam = formSkillId.value ? parseInt(formSkillId.value, 10) : null;
        const res = await axios.get('/toefl/api/questions', {
            params: {
                skill_id: skillIdParam,
                type: partType.value !== 'all' ? partType.value : null,
                limit: parseInt(questionCount.value, 10),
            }
        });

        if (res.data.status === 'success' && res.data.questions.length > 0) {
            sessionQuestions.value = res.data.questions;
            sessionType.value = 'standard';
            activeSkillId.value = skillIdParam;
            activeModelName.value = null;

            if (skillIdParam) {
                const found = props.skills.find(s => s.id === skillIdParam);
                activeSkillTitle.value = found ? found.title : 'Skill Focused Practice';
            } else {
                activeSkillTitle.value = partType.value === 'part_a' 
                    ? 'Part A Sentence Completion Drill' 
                    : partType.value === 'part_b' 
                        ? 'Part B Written Expression Drill' 
                        : 'Section 2 Mixed Practice';
            }

            // Setup Timers
            if (timerMode.value === 'standard') {
                isCountdown.value = true;
                countdownTimer.value = sessionQuestions.value.length * 37;
            } else if (timerMode.value === 'custom') {
                isCountdown.value = true;
                countdownTimer.value = (customTimerMinutes.value || 15) * 60;
            } else {
                isCountdown.value = false;
                countdownTimer.value = 0;
            }

            sessionTimer.value = 0;
            questionTimer.value = 0;
            currentIndex.value = 0;
            userAnswers.value = {};
            showResultModal.value = false;
            sessionResult.value = null;

            viewMode.value = 'playing';
            startTimers();
            saveActiveSession();
        } else {
            alert('Tidak dapat memuat soal untuk konfigurasi ini. Silakan coba lagi.');
        }
    } catch (e) {
        console.error('Gagal memuat soal:', e);
        alert('Terjadi kesalahan saat memuat soal.');
    } finally {
        isLoadingQuestions.value = false;
    }
};

// ==========================================
// SESSION PERSISTENCE (Page Refresh Resilient)
// ==========================================
const ACTIVE_SESSION_STORAGE_KEY = 'vocab_toefl_active_session';

const saveActiveSession = () => {
    if (viewMode.value !== 'playing' || sessionQuestions.value.length === 0 || showResultModal.value) {
        return;
    }
    try {
        const payload = {
            viewMode: viewMode.value,
            practiceMode: practiceMode.value,
            sessionType: sessionType.value,
            activeSkillId: activeSkillId.value,
            activeSkillTitle: activeSkillTitle.value,
            activeModelName: activeModelName.value,
            sessionQuestions: sessionQuestions.value,
            currentIndex: currentIndex.value,
            userAnswers: userAnswers.value,
            sessionTimer: sessionTimer.value,
            countdownTimer: countdownTimer.value,
            isCountdown: isCountdown.value,
            questionTimer: questionTimer.value,
            showTrapBadge: showTrapBadge.value,
            showFormulaHint: showFormulaHint.value,
            showPartLabel: showPartLabel.value,
            showSkillLabel: showSkillLabel.value,
            savedAt: Date.now(),
        };
        sessionStorage.setItem(ACTIVE_SESSION_STORAGE_KEY, JSON.stringify(payload));
    } catch (e) {
        console.error('Gagal menyimpan sesi aktif:', e);
    }
};

const clearActiveSession = () => {
    try {
        sessionStorage.removeItem(ACTIVE_SESSION_STORAGE_KEY);
    } catch (e) {}
};

const restoreActiveSession = () => {
    try {
        const raw = sessionStorage.getItem(ACTIVE_SESSION_STORAGE_KEY);
        if (!raw) return false;

        const data = JSON.parse(raw);
        if (data && data.viewMode === 'playing' && Array.isArray(data.sessionQuestions) && data.sessionQuestions.length > 0) {
            // Hitung selisih waktu detik saat halaman direfresh
            const elapsed = Math.max(0, Math.floor((Date.now() - (data.savedAt || Date.now())) / 1000));
            
            practiceMode.value = data.practiceMode || 'learning';
            sessionType.value = data.sessionType || 'standard';
            activeSkillId.value = data.activeSkillId || null;
            activeSkillTitle.value = data.activeSkillTitle || '';
            activeModelName.value = data.activeModelName || null;
            sessionQuestions.value = data.sessionQuestions;
            currentIndex.value = Math.min(data.currentIndex || 0, data.sessionQuestions.length - 1);
            userAnswers.value = data.userAnswers || {};
            isCountdown.value = data.isCountdown ?? true;
            
            if (isCountdown.value) {
                countdownTimer.value = Math.max(0, (data.countdownTimer || 0) - elapsed);
            } else {
                countdownTimer.value = 0;
            }
            sessionTimer.value = (data.sessionTimer || 0) + elapsed;
            questionTimer.value = (data.questionTimer || 0) + elapsed;
            
            showTrapBadge.value = data.showTrapBadge ?? true;
            showFormulaHint.value = data.showFormulaHint ?? true;
            showPartLabel.value = data.showPartLabel ?? true;
            showSkillLabel.value = data.showSkillLabel ?? true;

            showResultModal.value = false;
            sessionResult.value = null;
            viewMode.value = 'playing';

            startTimers();
            return true;
        }
    } catch (e) {
        console.error('Gagal memulihkan sesi aktif:', e);
    }
    return false;
};

// ==========================================
// TIMER CONTROLS
// ==========================================
const startTimers = () => {
    stopTimers();
    sessionInterval = setInterval(() => {
        sessionTimer.value++;
        if (isCountdown.value) {
            if (countdownTimer.value > 0) {
                countdownTimer.value--;
            } else {
                // Time's up!
                stopTimers();
                alert('⏱️ Waktu pengerjaan telah habis! Sesi latihan akan otomatis dikumpulkan.');
                submitSession(true);
            }
        }
        if (sessionTimer.value % 5 === 0) {
            saveActiveSession();
        }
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

// ==========================================
// QUESTION ENGINE ACTIONS
// ==========================================
const selectAnswer = (optionId) => {
    if (!currentQuestion.value || isSubmitting.value) return;

    const qId = currentQuestion.value.id;
    userAnswers.value[qId] = {
        answer: optionId,
        time_taken: questionTimer.value,
    };
    saveActiveSession();
};

const goToQuestion = (index) => {
    if (index >= 0 && index < sessionQuestions.value.length) {
        currentIndex.value = index;
        questionTimer.value = 0;
        saveActiveSession();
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

const returnToLobby = () => {
    if (viewMode.value === 'playing') {
        const confirmLeave = confirm('Apakah Anda yakin ingin keluar ke menu pengaturan? Progres sesi saat ini tidak akan disimpan.');
        if (!confirmLeave) return;
    }
    stopTimers();
    clearActiveSession();
    viewMode.value = 'lobby';
    sessionStorage.removeItem('vocab_toefl_custom_drill');
};

// ==========================================
// SUBMISSION & RESULTS
// ==========================================
const submitSession = async (force = false) => {
    if (isSubmitting.value) return;

    if (!force) {
        const unanswered = totalQuestionsCount.value - answeredQuestionsCount.value;
        if (unanswered > 0) {
            const confirmSubmit = confirm(`Masih ada ${unanswered} soal yang belum dijawab. Apakah Anda yakin ingin mengumpulkan latihan sekarang?`);
            if (!confirmSubmit) return;
        }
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
            showResultModal.value = true;
            clearActiveSession();
            sessionStorage.removeItem('vocab_toefl_custom_drill');
        }
    } catch (e) {
        console.error('Gagal submit latihan:', e);
        alert('Gagal mengirimkan jawaban latihan. Silakan coba lagi.');
        startTimers(); // Resume timer if failed
    } finally {
        isSubmitting.value = false;
    }
};

// Check for AI generated drill on mount
const checkInitialCustomDrill = () => {
    const customDrillRaw = sessionStorage.getItem('vocab_toefl_custom_drill');
    if (customDrillRaw) {
        try {
            const customDrill = JSON.parse(customDrillRaw);
            if (customDrill.questions && customDrill.questions.length > 0) {
                sessionType.value = customDrill.type || 'ai_drill';
                activeModelName.value = customDrill.model || null;
                activeSkillId.value = customDrill.skill_id || null;
                sessionQuestions.value = customDrill.questions;
                practiceMode.value = 'exam';
                isCountdown.value = true;
                countdownTimer.value = sessionQuestions.value.length * 37;
                sessionTimer.value = 0;
                questionTimer.value = 0;
                currentIndex.value = 0;
                userAnswers.value = {};

                if (activeSkillId.value) {
                    const found = props.skills.find(s => s.id === activeSkillId.value);
                    activeSkillTitle.value = found ? found.title : 'Targeted Skill Drill';
                } else {
                    activeSkillTitle.value = `AI Drill (${customDrill.model || 'Local Model'})`;
                }

                viewMode.value = 'playing';
                startTimers();
                saveActiveSession();
                return true;
            }
        } catch (e) {
            console.error('Error parsing custom drill:', e);
        }
    }
    return false;
};

// ==========================================
// MOBILE FLOATING HUD OBSERVER (< lg)
// ==========================================
const timerCardRef = ref(null);
const isTimerCardVisible = ref(true);
let timerCardObserver = null;

const initTimerObserver = () => {
    if (timerCardObserver) {
        timerCardObserver.disconnect();
        timerCardObserver = null;
    }

    if (typeof window === 'undefined' || !('IntersectionObserver' in window)) return;

    timerCardObserver = new IntersectionObserver((entries) => {
        const entry = entries[0];
        if (entry) {
            isTimerCardVisible.value = entry.isIntersecting;
        }
    }, {
        rootMargin: '0px 0px -75px 0px',
        threshold: 0,
    });

    if (timerCardRef.value) {
        timerCardObserver.observe(timerCardRef.value);
    }
};

const scrollToNavigation = () => {
    if (timerCardRef.value) {
        timerCardRef.value.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
};

watch(viewMode, (mode) => {
    if (mode === 'playing') {
        setTimeout(() => {
            initTimerObserver();
        }, 150);
    } else {
        if (timerCardObserver) {
            timerCardObserver.disconnect();
            timerCardObserver = null;
        }
        isTimerCardVisible.value = true;
    }
});

// Keyboard Shortcuts Listener
const handleKeydown = (e) => {
    if (viewMode.value !== 'playing' || showResultModal.value) return;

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
    const restored = restoreActiveSession();
    if (!restored) {
        const loadedAi = checkInitialCustomDrill();
        if (!loadedAi && props.selectedSkillId) {
            formSkillId.value = String(props.selectedSkillId);
        }
    }

    window.addEventListener('keydown', handleKeydown);
    window.addEventListener('beforeunload', saveActiveSession);

    if (viewMode.value === 'playing') {
        setTimeout(initTimerObserver, 150);
    }
});

onUnmounted(() => {
    saveActiveSession();
    stopTimers();
    if (timerCardObserver) {
        timerCardObserver.disconnect();
        timerCardObserver = null;
    }
    window.removeEventListener('keydown', handleKeydown);
    window.removeEventListener('beforeunload', saveActiveSession);
});
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Latihan Interaktif · TOEFL ITP Section 2 Structure" />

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
                    {{ viewMode === 'lobby' ? 'Pengaturan Parameter Latihan' : 'Sesi Latihan Berjalan' }}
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

                    <button
                        type="button"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-cyan-500 text-slate-950 font-black shadow-lg shadow-cyan-500/20 scale-[1.02] transition-all flex items-center gap-2 shrink-0 cursor-default"
                    >
                        <span>🎯</span>
                        <span>Latihan Aktif</span>
                        <span v-if="viewMode === 'playing'" class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    </button>

                    <Link
                        :href="route('toefl.practice.structure.history')"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-800/60 text-slate-300 hover:text-white hover:bg-slate-800 border border-slate-700/60 transition-all flex items-center gap-2 shrink-0"
                    >
                        <span>📜</span>
                        <span>Riwayat Sesi</span>
                    </Link>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        v-if="viewMode === 'playing'"
                        @click="returnToLobby"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-800 text-rose-300 hover:bg-rose-500/20 border border-rose-500/30 transition-all shadow-sm"
                    >
                        <span>⚙️</span>
                        <span>Atur Ulang Parameter</span>
                    </button>

                    <Link
                        :href="route('toefl.theory.structure')"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-slate-800 text-slate-300 hover:text-white border border-slate-700 transition-all shrink-0"
                    >
                        <span>🏛️</span>
                        <span>Theory Codex</span>
                    </Link>
                </div>
            </div>

            <!-- ================================================================= -->
            <!-- 1. LOBBY / PRE-FLIGHT SETUP VIEW                                  -->
            <!-- ================================================================= -->
            <!-- ================================================================= -->
            <!-- 1. LOBBY / PRE-FLIGHT SETUP VIEW (Optimized 2-Column Desktop Grid)-->
            <!-- ================================================================= -->
            <div v-if="viewMode === 'lobby'" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start animate-fade-in">

                <!-- LEFT COLUMN: MAIN CONFIGURATION PANEL (lg:col-span-7 xl:col-span-8) -->
                <div class="lg:col-span-7 xl:col-span-8 space-y-4">
                    <div class="rounded-2xl border border-slate-800 bg-slate-900 shadow-xl overflow-hidden">

                        <!-- Top Header Row: Preset Cepat & Mode Latihan (Integrated in 1 sleek section) -->
                        <div class="p-4 sm:p-5 border-b border-slate-800/80 bg-slate-950/40 space-y-3.5">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 items-start">
                                <!-- Preset Selector -->
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between h-6">
                                        <span class="text-[11px] font-bold uppercase tracking-widest text-slate-400">Preset Latihan</span>
                                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-slate-800 text-slate-300 font-semibold border border-slate-700">
                                            {{ selectedPreset === 'quick' ? '5 Soal' : selectedPreset === 'standard' ? '15 Soal' : selectedPreset === 'full' ? '40 Soal' : 'Kustom' }}
                                        </span>
                                    </div>
                                    <div class="grid grid-cols-3 p-1 rounded-xl bg-slate-950 border border-slate-800 gap-1 select-none h-11 items-center">
                                        <button
                                            type="button"
                                            @click="applyPreset('quick')"
                                            :class="[
                                                'h-full py-1.5 px-2 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5 text-center',
                                                selectedPreset === 'quick'
                                                    ? 'bg-cyan-500 text-slate-950 shadow font-black'
                                                    : 'text-slate-400 hover:text-white hover:bg-slate-900'
                                            ]"
                                        >
                                            <span>Quick</span>
                                            <span :class="['text-[10px] px-1 py-0.2 rounded font-semibold', selectedPreset === 'quick' ? 'bg-slate-950/20 text-slate-950' : 'bg-slate-800 text-slate-400']">5</span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="applyPreset('standard')"
                                            :class="[
                                                'h-full py-1.5 px-2 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5 text-center',
                                                selectedPreset === 'standard'
                                                    ? 'bg-cyan-500 text-slate-950 shadow font-black'
                                                    : 'text-slate-400 hover:text-white hover:bg-slate-900'
                                            ]"
                                        >
                                            <span>Standard</span>
                                            <span :class="['text-[10px] px-1 py-0.2 rounded font-semibold', selectedPreset === 'standard' ? 'bg-slate-950/20 text-slate-950' : 'bg-slate-800 text-slate-400']">15</span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="applyPreset('full')"
                                            :class="[
                                                'h-full py-1.5 px-2 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5 text-center',
                                                selectedPreset === 'full'
                                                    ? 'bg-cyan-500 text-slate-950 shadow font-black'
                                                    : 'text-slate-400 hover:text-white hover:bg-slate-900'
                                            ]"
                                        >
                                            <span>Full</span>
                                            <span :class="['text-[10px] px-1 py-0.2 rounded font-semibold', selectedPreset === 'full' ? 'bg-slate-950/20 text-slate-950' : 'bg-slate-800 text-slate-400']">40</span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Mode Selector (Learning vs Exam) -->
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between h-6">
                                        <span class="text-[11px] font-bold uppercase tracking-widest text-slate-400">Metode Pengerjaan</span>
                                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-slate-800 text-slate-300 font-semibold border border-slate-700">
                                            {{ practiceMode === 'learning' ? 'Review Instan' : 'Simulasi Ujian' }}
                                        </span>
                                    </div>
                                    <div class="grid grid-cols-2 p-1 rounded-xl bg-slate-950 border border-slate-800 gap-1 select-none h-11 items-center">
                                        <button
                                            type="button"
                                            @click="practiceMode = 'learning'"
                                            :class="[
                                                'h-full py-1.5 px-2 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5 text-center',
                                                practiceMode === 'learning'
                                                    ? 'bg-cyan-500/20 text-cyan-300 border border-cyan-500/40 shadow-sm font-black'
                                                    : 'text-slate-400 hover:text-white hover:bg-slate-900'
                                            ]"
                                        >
                                            <span>💡</span>
                                            <span>Mode Belajar</span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="practiceMode = 'exam'"
                                            :class="[
                                                'h-full py-1.5 px-2 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5 text-center',
                                                practiceMode === 'exam'
                                                    ? 'bg-indigo-500/20 text-indigo-300 border border-indigo-500/40 shadow-sm font-black'
                                                    : 'text-slate-400 hover:text-white hover:bg-slate-900'
                                            ]"
                                        >
                                            <span>⏱️</span>
                                            <span>Mode Ujian</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Single-line dynamic hint banner (No em dash, clean contrast) -->
                            <div class="text-[11px] text-slate-300 bg-slate-900/90 px-3 py-1.5 rounded-lg border border-slate-800 flex items-center justify-between">
                                <span v-if="practiceMode === 'learning'">
                                    <strong class="text-cyan-400 font-semibold">Mode Belajar:</strong> Kunci jawaban dan pembahasan instan tampil langsung setelah menjawab.
                                </span>
                                <span v-else>
                                    <strong class="text-indigo-400 font-semibold">Mode Ujian:</strong> Simulasi resmi CBT tanpa pembahasan di tengah tes. Estimasi skor ETS (31–68).
                                </span>
                                <span class="text-slate-400 font-mono text-[10px] shrink-0 ml-2">
                                    {{ timerMode === 'stopwatch' ? 'Timer Bebas' : timerMode === 'custom' ? '15:00 Menit' : formatTime(calculatedStandardTimeSeconds) }}
                                </span>
                            </div>
                        </div>

                        <!-- Main Parameters Grid -->
                        <div class="p-4 sm:p-5 space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <!-- Tipe Bagian Soal -->
                                <div class="space-y-1.5">
                                    <span class="text-[11px] font-bold uppercase tracking-widest text-slate-400">Tipe Soal</span>
                                    <div class="grid grid-cols-3 gap-1.5">
                                        <button
                                            v-for="opt in [{val: 'all', label: 'Semua'}, {val: 'part_a', label: 'Part A'}, {val: 'part_b', label: 'Part B'}]"
                                            :key="opt.val"
                                            type="button"
                                            @click="partType = opt.val; selectedPreset = 'custom'"
                                            :class="[
                                                'py-2 px-1 rounded-lg text-xs font-bold border transition-all text-center',
                                                partType === opt.val
                                                    ? 'bg-cyan-500 text-slate-950 border-cyan-400 shadow-sm'
                                                    : 'bg-slate-950/60 text-slate-300 border-slate-800 hover:border-slate-700 hover:text-white'
                                            ]"
                                        >
                                            {{ opt.label }}
                                        </button>
                                    </div>
                                </div>

                                <!-- Jumlah Butir Soal -->
                                <div class="space-y-1.5">
                                    <span class="text-[11px] font-bold uppercase tracking-widest text-slate-400">Jumlah Soal</span>
                                    <div class="grid grid-cols-6 gap-1.5">
                                        <button
                                            v-for="count in [5, 10, 15, 20, 25, 40]"
                                            :key="count"
                                            type="button"
                                            @click="questionCount = count; selectedPreset = 'custom'"
                                            :class="[
                                                'py-2 rounded-lg text-xs font-bold border transition-all text-center',
                                                questionCount === count
                                                    ? 'bg-cyan-500 text-slate-950 border-cyan-400 shadow-sm font-black'
                                                    : 'bg-slate-950/60 text-slate-300 border-slate-800 hover:border-slate-700 hover:text-white'
                                            ]"
                                        >
                                            {{ count }}
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                                <!-- Cakupan Skill / Modul -->
                                <div class="space-y-1.5">
                                    <span class="text-[11px] font-bold uppercase tracking-widest text-slate-400">Cakupan Skill</span>
                                    <select
                                        v-model="formSkillId"
                                        class="w-full rounded-lg bg-slate-950/80 border border-slate-800 text-xs text-white px-3 py-2 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 transition"
                                    >
                                        <option value="">Semua Modul (12 Skill)</option>
                                        <option v-for="s in props.skills" :key="s.id" :value="String(s.id)">
                                            {{ s.module_code }}: {{ s.title }}
                                        </option>
                                    </select>
                                </div>

                                <!-- Waktu Pengerjaan -->
                                <div class="space-y-1.5">
                                    <span class="text-[11px] font-bold uppercase tracking-widest text-slate-400">Batas Waktu</span>
                                    <div class="grid grid-cols-3 gap-1.5">
                                        <button
                                            type="button"
                                            @click="timerMode = 'standard'; selectedPreset = 'custom'"
                                            :class="[
                                                'py-2 rounded-lg text-[11px] font-bold border transition-all text-center',
                                                timerMode === 'standard'
                                                    ? 'bg-cyan-500 text-slate-950 border-cyan-400 shadow-sm'
                                                    : 'bg-slate-950/60 text-slate-300 border-slate-800 hover:border-slate-700 hover:text-white'
                                            ]"
                                        >
                                            {{ formatTime(calculatedStandardTimeSeconds) }}
                                        </button>
                                        <button
                                            type="button"
                                            @click="timerMode = 'stopwatch'; selectedPreset = 'custom'"
                                            :class="[
                                                'py-2 rounded-lg text-[11px] font-bold border transition-all text-center',
                                                timerMode === 'stopwatch'
                                                    ? 'bg-cyan-500 text-slate-950 border-cyan-400 shadow-sm'
                                                    : 'bg-slate-950/60 text-slate-300 border-slate-800 hover:border-slate-700 hover:text-white'
                                            ]"
                                        >
                                            Bebas
                                        </button>
                                        <button
                                            type="button"
                                            @click="timerMode = 'custom'; selectedPreset = 'custom'"
                                            :class="[
                                                'py-2 rounded-lg text-[11px] font-bold border transition-all text-center',
                                                timerMode === 'custom'
                                                    ? 'bg-cyan-500 text-slate-950 border-cyan-400 shadow-sm'
                                                    : 'bg-slate-950/60 text-slate-300 border-slate-800 hover:border-slate-700 hover:text-white'
                                            ]"
                                        >
                                            15 Menit
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Bantuan & Label Badges (Horizontal Compact Chips) -->
                            <div class="pt-2 border-t border-slate-800/80">
                                <span class="text-[11px] font-bold uppercase tracking-widest text-slate-400 block mb-2">Bantuan & Label Saat Mengerjakan</span>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                    <label class="flex items-center gap-2 p-2 rounded-lg bg-slate-950/60 border border-slate-800 hover:border-slate-700 cursor-pointer select-none transition">
                                        <input type="checkbox" v-model="showPartLabel" class="rounded-sm bg-slate-900 border-slate-700 text-cyan-500 focus:ring-cyan-500 w-3.5 h-3.5">
                                        <span class="text-xs text-slate-300">Label Part</span>
                                    </label>
                                    <label class="flex items-center gap-2 p-2 rounded-lg bg-slate-950/60 border border-slate-800 hover:border-slate-700 cursor-pointer select-none transition">
                                        <input type="checkbox" v-model="showSkillLabel" class="rounded-sm bg-slate-900 border-slate-700 text-cyan-500 focus:ring-cyan-500 w-3.5 h-3.5">
                                        <span class="text-xs text-slate-300">Label Skill</span>
                                    </label>
                                    <label class="flex items-center gap-2 p-2 rounded-lg bg-slate-950/60 border border-slate-800 hover:border-slate-700 cursor-pointer select-none transition">
                                        <input type="checkbox" v-model="showTrapBadge" class="rounded-sm bg-slate-900 border-slate-700 text-cyan-500 focus:ring-cyan-500 w-3.5 h-3.5">
                                        <span class="text-xs text-slate-300">Badge Jebakan</span>
                                    </label>
                                    <label class="flex items-center gap-2 p-2 rounded-lg bg-slate-950/60 border border-slate-800 hover:border-slate-700 cursor-pointer select-none transition">
                                        <input type="checkbox" v-model="showFormulaHint" class="rounded-sm bg-slate-900 border-slate-700 text-cyan-500 focus:ring-cyan-500 w-3.5 h-3.5">
                                        <span class="text-xs text-slate-300">Petunjuk Rumus</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- RIGHT COLUMN: SESSION SUMMARY & LAUNCH CTA (lg:col-span-5 xl:col-span-4) -->
                <div class="lg:col-span-5 xl:col-span-4">
                    <div class="lg:sticky lg:top-6 rounded-2xl border border-slate-800 bg-slate-900 shadow-xl overflow-hidden p-4 sm:p-5 space-y-4">

                        <!-- Header Ringkasan -->
                        <div class="flex items-center justify-between pb-3 border-b border-slate-800/80">
                            <div class="flex items-center gap-2">
                                <span class="text-base">📋</span>
                                <span class="text-xs font-bold uppercase tracking-wider text-white">Ringkasan Sesi</span>
                            </div>
                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-cyan-500/10 text-cyan-300 border border-cyan-500/30">
                                Siap Dimulai
                            </span>
                        </div>

                        <!-- Data List -->
                        <div class="space-y-2.5 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-400">Mode:</span>
                                <span class="text-slate-200 font-medium">
                                    {{ practiceMode === 'learning' ? 'Mode Belajar (Review Instan)' : 'Mode Ujian (Simulasi CBT)' }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-400">Jumlah Soal:</span>
                                <span class="text-slate-200 font-bold">{{ questionCount }} butir</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-400">Batas Waktu:</span>
                                <span class="text-slate-200 font-medium">
                                    {{ timerMode === 'stopwatch' ? 'Tanpa Batas Waktu' : timerMode === 'custom' ? '15:00 Menit' : formatTime(calculatedStandardTimeSeconds) }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-400">Tipe Bagian:</span>
                                <span class="text-cyan-300 font-semibold text-right">
                                    {{ partType === 'all' ? `Part A (${partACount}) & Part B (${partBCount})` : partType === 'part_a' ? `Hanya Part A (${questionCount})` : `Hanya Part B (${questionCount})` }}
                                </span>
                            </div>
                            <div v-if="formSkillId" class="flex items-center justify-between">
                                <span class="text-slate-400">Materi Skill:</span>
                                <span class="text-slate-200 font-medium text-right truncate max-w-[170px]" :title="props.skills.find(s => String(s.id) === String(formSkillId))?.title">
                                    {{ props.skills.find(s => String(s.id) === String(formSkillId))?.title || 'Skill Terpilih' }}
                                </span>
                            </div>
                        </div>

                        <!-- Panduan Tipe Soal (Section 2) Accordion / Info Box -->
                        <div class="rounded-xl bg-slate-950/70 border border-slate-800/80 p-3 space-y-2">
                            <button
                                type="button"
                                @click="showSectionGuide = !showSectionGuide"
                                class="w-full flex items-center justify-between text-[11px] font-bold text-slate-300 hover:text-white transition cursor-pointer select-none"
                            >
                                <span class="flex items-center gap-1.5">
                                    <span>ℹ️</span>
                                    <span>Panduan & Urutan Soal</span>
                                </span>
                                <span class="text-[10px] text-slate-400 font-mono">
                                    {{ showSectionGuide ? 'Tutup ▲' : 'Buka ▼' }}
                                </span>
                            </button>

                            <div v-show="showSectionGuide" class="pt-2 border-t border-slate-800/70 space-y-2 text-[11px] leading-relaxed text-slate-300 animate-fade-in">
                                <div class="text-[10px] text-cyan-300 font-medium bg-cyan-500/10 px-2 py-1 rounded border border-cyan-500/20">
                                    Urutan pengerjaan: Part A (No. 1–{{ partType === 'all' ? partACount : questionCount }}) dikerjakan di awal, kemudian dilanjutkan Part B.
                                </div>
                                <div class="flex items-start gap-1.5">
                                    <span class="px-1 py-0.2 rounded text-[10px] font-bold bg-cyan-500/15 text-cyan-300 border border-cyan-500/25 shrink-0 mt-0.5">Part A</span>
                                    <span><strong>Sentence Completion:</strong> Lengkapi kalimat rumpang dengan tata bahasa yang tepat.</span>
                                </div>
                                <div class="flex items-start gap-1.5">
                                    <span class="px-1 py-0.2 rounded text-[10px] font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/25 shrink-0 mt-0.5">Part B</span>
                                    <span><strong>Written Expression:</strong> Identifikasi opsi kata bergaris bawah yang keliru.</span>
                                </div>
                            </div>
                        </div>

                        <!-- CTA Button: Mulai Latihan (Right inside the summary card!) -->
                        <button
                            type="button"
                            @click="startPracticeFromLobby"
                            :disabled="isLoadingQuestions"
                            class="w-full py-3.5 rounded-xl bg-cyan-500 text-slate-950 text-sm font-black shadow-md shadow-cyan-500/20 hover:bg-cyan-400 active:scale-[0.99] transition-all flex items-center justify-center gap-2 min-h-[48px] cursor-pointer"
                        >
                            <svg v-if="isLoadingQuestions" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                            </svg>
                            <span v-if="isLoadingQuestions">Menyiapkan Soal...</span>
                            <span v-else class="flex items-center gap-2">
                                <span>Mulai Latihan · {{ questionCount }} Soal</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                </svg>
                            </span>
                        </button>

                    </div>
                </div>

            </div>

            <!-- ================================================================= -->
            <!-- 2. ACTIVE PRACTICE ENGINE VIEW (Layout Navigasi di Sebelah Kanan)  -->
            <!-- ================================================================= -->
            <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-6 animate-fade-in">
                
                <!-- ============================================================= -->
                <!-- LEFT / MAIN CONTENT: QUESTION & OPTIONS (col-span-8)          -->
                <!-- ============================================================= -->
                <div class="lg:col-span-8 space-y-6">
                    
                    <div v-if="currentQuestion" class="rounded-3xl border border-slate-800 bg-slate-900 p-6 sm:p-8 shadow-2xl space-y-6">
                        
                        <!-- Question Header Meta Bar -->
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800/80 pb-4">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-3 py-1 rounded-xl text-xs font-black bg-cyan-500 text-slate-950">
                                    Soal {{ currentIndex + 1 }} dari {{ totalQuestionsCount }}
                                </span>
                                <span v-if="showPartLabel" class="px-2.5 py-1 rounded-lg text-xs font-bold uppercase tracking-wider bg-slate-800 text-slate-300 border border-slate-700">
                                    {{ currentQuestion.type === 'part_b' ? 'Part B: Written Expression' : 'Part A: Sentence Completion' }}
                                </span>
                                <span v-if="showSkillLabel && currentQuestion.skill_title" class="px-2.5 py-1 rounded-lg text-xs font-medium bg-slate-800/60 text-slate-400 border border-slate-700/60">
                                    {{ currentQuestion.skill_title }}
                                </span>
                            </div>

                            <div class="flex items-center gap-2">
                                <span v-if="practiceMode === 'learning'" class="text-[11px] font-bold text-cyan-400 bg-cyan-500/10 px-2.5 py-1 rounded-full border border-cyan-500/30">
                                    💡 Instant Review
                                </span>
                                <span v-else class="text-[11px] font-bold text-indigo-400 bg-indigo-500/10 px-2.5 py-1 rounded-full border border-indigo-500/30">
                                    ⏱️ Exam Mode
                                </span>
                            </div>
                        </div>

                        <!-- Trap Indicator & Formula Hint (If enabled) -->
                        <div v-if="(showTrapBadge && currentQuestion.trap_type) || (showFormulaHint && currentQuestion.skill_formula)" class="flex flex-wrap gap-2 pt-1">
                            <span v-if="showTrapBadge && currentQuestion.trap_type" class="px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30 flex items-center gap-1.5">
                                <span>⚠️</span>
                                <span>Jebakan: {{ currentQuestion.trap_type }}</span>
                            </span>
                            <span v-if="showFormulaHint && currentQuestion.skill_formula" class="px-2.5 py-0.5 rounded-md text-[11px] font-mono font-medium bg-indigo-500/10 text-indigo-300 border border-indigo-500/30">
                                📐 {{ currentQuestion.skill_formula }}
                            </span>
                        </div>

                        <!-- Question Sentence -->
                        <div class="p-5 sm:p-6 rounded-2xl bg-slate-950/80 border border-slate-800/90 text-slate-100 text-base sm:text-lg leading-relaxed font-serif tracking-wide select-none">
                            <p v-html="formatSentence(currentQuestion.sentence, currentQuestion.type)"></p>
                        </div>

                        <!-- Options List (A, B, C, D) -->
                        <div class="space-y-3 pt-2">
                            <button
                                v-for="opt in currentQuestion.options"
                                :key="opt.id"
                                type="button"
                                @click="selectAnswer(opt.id)"
                                :class="[
                                    'w-full p-4 rounded-2xl border text-left transition-all flex items-center justify-between gap-4 cursor-pointer',
                                    // Study mode with instant feedback
                                    practiceMode === 'learning' && currentSelectedAnswer
                                        ? opt.id === currentQuestion.correct_answer
                                            ? 'bg-emerald-500/15 border-emerald-500 text-emerald-100 shadow-md shadow-emerald-500/10'
                                            : currentSelectedAnswer === opt.id
                                                ? 'bg-rose-500/15 border-rose-500 text-rose-100'
                                                : 'bg-slate-950/40 border-slate-800/60 text-slate-500 opacity-60'
                                        // Exam mode / Not answered yet
                                        : currentSelectedAnswer === opt.id
                                            ? 'bg-cyan-500/15 border-cyan-400 text-white shadow-lg shadow-cyan-500/10 ring-1 ring-cyan-400'
                                            : 'bg-slate-950/60 border-slate-800 text-slate-300 hover:border-slate-700 hover:bg-slate-950'
                                ]"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <span
                                        :class="[
                                            'w-7 h-7 rounded-xl flex items-center justify-center text-xs font-black shrink-0 transition-colors',
                                            practiceMode === 'learning' && currentSelectedAnswer
                                                ? opt.id === currentQuestion.correct_answer
                                                    ? 'bg-emerald-500 text-slate-950'
                                                    : currentSelectedAnswer === opt.id
                                                        ? 'bg-rose-500 text-white'
                                                        : 'bg-slate-800 text-slate-400'
                                                : currentSelectedAnswer === opt.id
                                                    ? 'bg-cyan-500 text-slate-950'
                                                    : 'bg-slate-800 text-slate-300'
                                        ]"
                                    >
                                        {{ opt.id }}
                                    </span>
                                    <span class="text-sm sm:text-base font-medium break-words leading-relaxed">{{ opt.text }}</span>
                                </div>

                                <div class="shrink-0 text-xs font-bold">
                                    <span v-if="practiceMode === 'learning' && currentSelectedAnswer && opt.id === currentQuestion.correct_answer" class="text-emerald-400">
                                        ✓ Kunci Jawaban
                                    </span>
                                    <span v-else-if="practiceMode === 'learning' && currentSelectedAnswer === opt.id && opt.id !== currentQuestion.correct_answer" class="text-rose-400">
                                        ✗ Pilihan Anda
                                    </span>
                                    <span v-else-if="currentSelectedAnswer === opt.id" class="text-cyan-400">
                                        ● Dipilih
                                    </span>
                                </div>
                            </button>
                        </div>

                        <!-- Instant Review Box (Only in Learning Mode & Answered) -->
                        <div
                            v-if="practiceMode === 'learning' && currentSelectedAnswer && currentQuestion.explanation"
                            class="p-5 rounded-2xl border bg-slate-950 text-slate-200 shadow-xl space-y-4 animate-fade-in"
                            :class="currentSelectedAnswer === currentQuestion.correct_answer ? 'border-emerald-500/40' : 'border-rose-500/40'"
                        >
                            <!-- Header Status -->
                            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                                <div class="flex items-center gap-2.5">
                                    <span
                                        class="w-5 h-5 rounded-full flex items-center justify-center text-xs font-black shrink-0"
                                        :class="currentSelectedAnswer === currentQuestion.correct_answer ? 'bg-emerald-500 text-slate-950' : 'bg-rose-500 text-white'"
                                    >
                                        {{ currentSelectedAnswer === currentQuestion.correct_answer ? '✓' : '✗' }}
                                    </span>
                                    <span class="font-bold text-sm" :class="currentSelectedAnswer === currentQuestion.correct_answer ? 'text-emerald-400' : 'text-rose-400'">
                                        {{ currentSelectedAnswer === currentQuestion.correct_answer ? 'Jawaban Anda Benar!' : 'Jawaban Anda Kurang Tepat' }}
                                    </span>
                                </div>
                                <div class="text-xs text-slate-400">
                                    Kunci Jawaban: <strong class="text-emerald-400 font-mono text-sm">({{ currentQuestion.correct_answer }})</strong>
                                </div>
                            </div>

                            <!-- Structured Explanation Body -->
                            <div class="space-y-3 text-xs leading-relaxed font-sans">
                                <!-- Main Rule / Context Paragraphs -->
                                <p
                                    v-for="(para, pIdx) in parseExplanation(currentQuestion.explanation).paragraphs"
                                    :key="'para-' + pIdx"
                                    class="text-slate-300 leading-relaxed"
                                >
                                    {{ para }}
                                </p>

                                <!-- Elimination / Analysis Section -->
                                <div
                                    v-if="parseExplanation(currentQuestion.explanation).items.length > 0"
                                    class="p-3.5 rounded-xl bg-slate-900 border border-slate-800/90 space-y-2 mt-2"
                                >
                                    <div class="font-semibold text-slate-200 text-xs">
                                        {{ parseExplanation(currentQuestion.explanation).header || 'Analisis Pilihan' }}:
                                    </div>
                                    <ul class="space-y-1.5 pl-1">
                                        <li
                                            v-for="(item, iIdx) in parseExplanation(currentQuestion.explanation).items"
                                            :key="'item-' + iIdx"
                                            class="text-slate-300 flex items-start gap-2 leading-relaxed"
                                        >
                                            <span class="text-slate-500 shrink-0 select-none">•</span>
                                            <span>{{ item }}</span>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Bottom Navigation Buttons -->
                        <div class="flex items-center justify-between pt-4 border-t border-slate-800">
                            <button
                                type="button"
                                @click="prevQuestion"
                                :disabled="currentIndex === 0"
                                class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-800 text-slate-300 hover:text-white hover:bg-slate-700 disabled:opacity-30 disabled:cursor-not-allowed transition"
                            >
                                ◀ Soal Sebelumnya
                            </button>

                            <span class="hidden sm:inline text-[11px] text-slate-500">
                                Keyboard: [A] [B] [C] [D] • Panah ◀ ▶
                            </span>

                            <button
                                v-if="currentIndex < totalQuestionsCount - 1"
                                type="button"
                                @click="nextQuestion"
                                class="px-5 py-2 rounded-xl text-xs font-bold bg-cyan-500 text-slate-950 hover:bg-cyan-400 font-black shadow-md shadow-cyan-500/20 transition"
                            >
                                Soal Selanjutnya ▶
                            </button>

                            <button
                                v-else
                                type="button"
                                @click="submitSession(false)"
                                :disabled="isSubmitting"
                                class="px-5 py-2 rounded-xl text-xs font-bold bg-gradient-to-r from-emerald-500 to-teal-500 text-slate-950 font-black shadow-lg shadow-emerald-500/25 hover:scale-105 transition"
                            >
                                🎯 Kumpulkan Sesi
                            </button>
                        </div>

                    </div>
                </div>

                <!-- ============================================================= -->
                <!-- RIGHT SIDEBAR: COMPACT STICKY PANEL (col-span-4)              -->
                <!-- ============================================================= -->
                <div class="lg:col-span-4">
                    <div ref="timerCardRef" class="lg:sticky lg:top-6 rounded-2xl border border-slate-800 bg-slate-900 shadow-xl overflow-hidden">

                        <!-- Timer Row -->
                        <div class="flex items-center justify-between p-4 border-b border-slate-800/80 bg-slate-950/30">
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                    {{ isCountdown ? 'Sisa Waktu' : 'Waktu' }}
                                </span>
                                <span
                                    :class="[
                                        'text-xl font-black font-mono tracking-tight',
                                        isCountdown && countdownTimer < 120 ? 'text-rose-400 animate-pulse' : 'text-cyan-400'
                                    ]"
                                >
                                    {{ isCountdown ? formatTime(countdownTimer) : formatTime(sessionTimer) }}
                                </span>
                            </div>
                            <span class="text-xs font-bold text-slate-400">
                                <span class="text-white">{{ answeredQuestionsCount }}</span> / {{ totalQuestionsCount }}
                            </span>
                        </div>

                        <!-- Progress Bar (thin) -->
                        <div class="h-1 w-full bg-slate-950">
                            <div
                                class="h-full bg-gradient-to-r from-cyan-500 to-emerald-500 transition-all duration-300"
                                :style="{ width: `${progressPercentage}%` }"
                            ></div>
                        </div>

                        <!-- Question Palette -->
                        <div class="p-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Navigasi Soal</span>
                                <div class="flex items-center gap-3 text-[9px] text-slate-500 font-medium">
                                    <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-cyan-500"></span>Aktif</span>
                                    <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-400"></span>Jawab</span>
                                    <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-slate-700"></span>Kosong</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-6 sm:grid-cols-8 gap-1.5">
                                <button
                                    v-for="(q, index) in sessionQuestions"
                                    :key="q.id"
                                    type="button"
                                    @click="goToQuestion(index)"
                                    :class="[
                                        'h-8 rounded-lg text-[11px] font-bold transition-all flex items-center justify-center',
                                        currentIndex === index
                                            ? 'bg-cyan-500 text-slate-950 font-black shadow-sm shadow-cyan-500/30 ring-1 ring-cyan-300'
                                            : userAnswers[q.id]?.answer
                                                ? practiceMode === 'learning'
                                                    ? userAnswers[q.id].answer === q.correct_answer
                                                        ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40'
                                                        : 'bg-rose-500/20 text-rose-300 border border-rose-500/40'
                                                    : 'bg-slate-800 text-cyan-300 border border-cyan-500/40'
                                                : 'bg-slate-950/80 text-slate-500 hover:text-white hover:bg-slate-800 border border-slate-800'
                                    ]"
                                >
                                    {{ index + 1 }}
                                </button>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="p-4 pt-0 space-y-2">
                            <button
                                type="button"
                                @click="submitSession(false)"
                                :disabled="isSubmitting"
                                class="w-full py-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 text-slate-950 text-xs font-black shadow-md shadow-emerald-500/15 hover:brightness-110 active:scale-[0.98] transition-all flex items-center justify-center gap-1.5"
                            >
                                <span>🎯</span>
                                <span>Kumpulkan Latihan</span>
                            </button>

                            <button
                                type="button"
                                @click="returnToLobby"
                                class="w-full py-2 rounded-xl text-slate-500 hover:text-slate-200 hover:bg-slate-800/80 text-[11px] font-medium transition flex items-center justify-center gap-1.5"
                            >
                                <span>⚙️</span>
                                <span>Atur Ulang Parameter</span>
                            </button>
                        </div>

                    </div>
                </div>

            </div>

            <!-- ================================================================= -->
            <!-- 3. MODAL: FINAL RESULT & ETS SCALED SCORE                         -->
            <!-- ================================================================= -->
            <div v-if="showResultModal && sessionResult" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-md animate-fade-in">
                <div class="rounded-3xl bg-slate-900 border border-slate-800 p-6 sm:p-8 max-w-lg w-full shadow-2xl space-y-6 text-center">
                    
                    <div class="w-16 h-16 rounded-full bg-gradient-to-tr from-cyan-500 to-emerald-400 flex items-center justify-center text-3xl mx-auto shadow-lg shadow-cyan-500/20">
                        🏆
                    </div>

                    <div class="space-y-1">
                        <h3 class="text-2xl font-black text-white tracking-tight">Sesi Latihan Selesai!</h3>
                        <p class="text-xs text-slate-400">Hasil pengerjaan Anda telah tersimpan secara permanen ke database.</p>
                    </div>

                    <!-- KPI Breakdown Cards -->
                    <div class="grid grid-cols-3 gap-3">
                        <div class="p-3.5 rounded-2xl bg-slate-950 border border-slate-800">
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Scaled Score</span>
                            <span class="text-2xl font-black text-cyan-400 mt-1 block">
                                {{ sessionResult.toefl_scaled_score }} <span class="text-xs text-slate-500 font-normal">/ 68</span>
                            </span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-950 border border-slate-800">
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Akurasi</span>
                            <span class="text-2xl font-black text-emerald-400 mt-1 block">
                                {{ Math.round(sessionResult.accuracy_percentage) }}%
                            </span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-950 border border-slate-800">
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Benar / Total</span>
                            <span class="text-2xl font-black text-white mt-1 block">
                                {{ sessionResult.correct_count }} / {{ sessionResult.total_questions }}
                            </span>
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-950/80 border border-slate-800 text-xs text-slate-400">
                        Durasi pengerjaan: <strong class="text-slate-200">{{ formatTime(sessionResult.time_spent_seconds) }}</strong>
                    </div>

                    <!-- Action Buttons -->
                    <div class="space-y-2 pt-2">
                        <Link
                            :href="route('toefl.practice.structure.history')"
                            class="w-full py-3 rounded-xl bg-gradient-to-r from-cyan-500 to-teal-500 text-slate-950 text-xs font-black shadow-lg shadow-cyan-500/20 hover:scale-[1.02] transition-all flex items-center justify-center gap-2"
                        >
                            <span>📜</span>
                            <span>Buka Riwayat & Review Pembahasan</span>
                        </Link>

                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                @click="returnToLobby"
                                class="py-2.5 rounded-xl bg-slate-800 text-slate-300 hover:text-white hover:bg-slate-700 text-xs font-bold transition"
                            >
                                🔄 Latihan Lagi
                            </button>
                            <Link
                                :href="route('toefl.practice.structure')"
                                class="py-2.5 rounded-xl bg-slate-800 text-slate-300 hover:text-white hover:bg-slate-700 text-xs font-bold transition flex items-center justify-center"
                            >
                                📊 Dashboard
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ================================================================= -->
            <!-- 4. MOBILE FLOATING MICRO HUD (< lg)                               -->
            <!-- Tampil melayang di top-center saat timer card keluar viewport     -->
            <!-- ================================================================= -->
            <Teleport to="body">
                <transition
                    enter-active-class="transition-all duration-300 ease-out"
                    enter-from-class="opacity-0 -translate-y-4 scale-95"
                    enter-to-class="opacity-100 translate-y-0 scale-100"
                    leave-active-class="transition-all duration-200 ease-in"
                    leave-from-class="opacity-100 translate-y-0 scale-100"
                    leave-to-class="opacity-0 -translate-y-4 scale-95"
                >
                    <div
                        v-if="viewMode === 'playing' && !isTimerCardVisible"
                        class="lg:hidden fixed top-16 left-1/2 -translate-x-1/2 z-30 flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-slate-900/90 border border-slate-700/80 shadow-2xl shadow-black/60 backdrop-blur-md select-none max-w-[92vw]"
                        role="status"
                        aria-live="polite"
                    >
                        <!-- Sisa Waktu / Elapsed Time -->
                        <div class="flex items-center gap-1.5 font-mono text-xs font-bold shrink-0">
                            <span class="text-sm leading-none">⏱️</span>
                            <span
                                :class="[
                                    isCountdown && countdownTimer < 120 ? 'text-rose-400 font-black animate-pulse' : 'text-cyan-400'
                                ]"
                            >
                                {{ isCountdown ? formatTime(countdownTimer) : formatTime(sessionTimer) }}
                            </span>
                        </div>

                        <!-- Divider -->
                        <div class="h-3.5 w-px bg-slate-700/80 shrink-0"></div>

                        <!-- Indikator Nomor Soal & Terjawab -->
                        <div class="text-[11px] font-semibold text-slate-300 truncate">
                            Soal <span class="text-white font-bold">{{ currentIndex + 1 }}</span>/{{ totalQuestionsCount }}
                            <span class="text-slate-400 text-[10px] ml-1">({{ answeredQuestionsCount }} terjawab)</span>
                        </div>

                        <!-- Quick Button to scroll to Palette -->
                        <button
                            type="button"
                            @click="scrollToNavigation"
                            class="p-1 rounded-md text-slate-400 hover:text-white hover:bg-slate-800 transition text-[10px] font-bold shrink-0 cursor-pointer"
                            title="Scroll ke Navigasi Soal"
                            aria-label="Scroll ke navigasi soal"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                    </div>
                </transition>
            </Teleport>

        </div>
    </AuthenticatedLayout>
</template>
