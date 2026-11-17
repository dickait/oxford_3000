<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps({
    puzzles: {
        type: Array,
        default: () => [],
    },
    skills: {
        type: Array,
        default: () => [],
    },
    personalBest: {
        type: Number,
        default: 0,
    },
});

const presets = [
    {
        id: 'quick',
        name: 'Quick Play',
        icon: '⚡',
        desc: '90 Detik · Campuran MOD-1 s/d MOD-6 · Normal',
        badge: '90s · Normal',
        mode: 'time',
        duration: 90,
        lives: 3,
        useDecoy: false,
        showHint: false,
        badgeColor: 'bg-indigo-500/20 text-indigo-300 border-indigo-500/30',
    },
    {
        id: 'learning',
        name: 'Learning Mode',
        icon: '🎓',
        desc: '120 Detik · Pembahasan MOD & 5 Nyawa Santai',
        badge: '120s · Santai',
        mode: 'time',
        duration: 120,
        lives: 5,
        useDecoy: false,
        showHint: true,
        badgeColor: 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30',
    },
    {
        id: 'speedrun',
        name: 'Speed Run',
        icon: '🔥',
        desc: '60 Detik · Tempo Cepat · Kejar Combo Multiplier',
        badge: '60s · Cepat',
        mode: 'time',
        duration: 60,
        lives: 3,
        useDecoy: false,
        showHint: false,
        badgeColor: 'bg-rose-500/20 text-rose-300 border-rose-500/30',
    },
    {
        id: 'survival',
        name: 'Survival Mode',
        icon: '💀',
        desc: 'Tanpa Waktu · 3 Nyawa (❤️❤️❤️) + Blok Pengecoh',
        badge: '3 Nyawa · Decoy',
        mode: 'survival',
        duration: 0,
        lives: 3,
        useDecoy: true,
        showHint: false,
        badgeColor: 'bg-amber-500/20 text-amber-300 border-amber-500/30',
    },
];

// Preset & TOEFL Lobby Options
const selectedPresetId = ref('quick');
const activeConfig = ref({ ...presets[0] });
const isCustomModalOpen = ref(false);

const selectedScope = ref('all'); // 'all' | 'cluster:X' | 'skill:ID'
const showModuleBadge = ref(true);
const showTrapHint = ref(true);
const enableDecoyOption = ref(false);
const showCapital = ref(true);

const customConfig = ref({
    mode: 'time',
    duration: 90,
    lives: 3,
    useDecoy: false,
    showHint: true,
});

const customBadge = computed(() => {
    const dur = customConfig.value.mode === 'time' ? `${customConfig.value.duration}s` : 'No Time';
    return `${dur} · ${customConfig.value.lives} ❤️`;
});

const customDesc = computed(() => {
    const typeLabel = customConfig.value.mode === 'time' ? 'Time Attack' : 'Survival';
    return `${typeLabel} · ${customConfig.value.useDecoy ? 'Decoy ON' : 'Tanpa Decoy'} · ${customConfig.value.showHint ? 'Pembahasan ON' : 'Ujian'}`;
});

// Game State
const gameState = ref('lobby'); // 'lobby' | 'playing' | 'gameover'
const score = ref(0);
const bestScore = ref(props.personalBest || 0);
const combo = ref(0);
const maxCombo = ref(0);
const lives = ref(3);
const timeLeft = ref(90);
const elapsedSeconds = ref(0);
const correctCount = ref(0);
const attemptCount = ref(0);
const feedbackState = ref(null);
const shakeSlot = ref(false);

// Power-Ups State
const powerUps = ref({
    lock: 1,
    freeze: 1,
    purge: 1,
    double: 1,
});
const freezeSecondsLeft = ref(0);
const isDoubleActive = ref(false);
const powerUpToast = ref(null);

// Puzzle State
const sessionQueue = ref([]);
const queueIndex = ref(0);
const currentPuzzle = ref(null);
const bankBlocks = ref([]);
const slotBlocks = ref([]);
const resultSummary = ref(null);

// Audio State (Web Audio API)
const sfxEnabled = ref(true);
const bgmEnabled = ref(true);
const isAudioMuted = computed(() => !sfxEnabled.value && !bgmEnabled.value);
let audioCtx = null;
let bgmTimer = null;
let bgmStep = 0;
let gameInterval = null;

const getAudioCtx = () => {
    if (!audioCtx && typeof window !== 'undefined') {
        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (Ctx) audioCtx = new Ctx();
    }
    if (audioCtx && audioCtx.state === 'suspended') {
        audioCtx.resume().catch(() => {});
    }
    return audioCtx;
};

const playTone = (freq, duration = 0.08, type = 'sine', gainVal = 0.08, delay = 0) => {
    if (!sfxEnabled.value) return;
    const ctx = getAudioCtx();
    if (!ctx) return;

    const now = ctx.currentTime + delay;
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = type;
    osc.frequency.setValueAtTime(freq, now);
    gain.gain.setValueAtTime(gainVal, now);
    gain.gain.exponentialRampToValueAtTime(0.001, now + duration);

    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start(now);
    osc.stop(now + duration);
};

const playTapSfx = () => playTone(540, 0.05, 'triangle', 0.06);
const playPowerUpSfx = () => {
    playTone(523.25, 0.08, 'sine', 0.08, 0);
    playTone(783.99, 0.14, 'triangle', 0.09, 0.07);
};
const playCorrectSfx = (currentCombo) => {
    const base = 440 + Math.min(currentCombo, 7) * 40;
    playTone(base, 0.1, 'sine', 0.09, 0);
    playTone(base * 1.25, 0.15, 'sine', 0.09, 0.07);
};
const playWrongSfx = () => {
    playTone(190, 0.14, 'sawtooth', 0.07, 0);
    playTone(145, 0.18, 'sawtooth', 0.07, 0.1);
};
const playFanfareSfx = () => {
    [523.25, 659.25, 783.99, 1046.5].forEach((freq, idx) => {
        playTone(freq, 0.16, 'triangle', 0.08, idx * 0.09);
    });
};

const startBgm = () => {
    stopBgm();
    if (!bgmEnabled.value) return;
    const notes = [261.63, 329.63, 392.0, 329.63, 293.66, 349.23, 440.0, 349.23];
    bgmTimer = setInterval(() => {
        if (!bgmEnabled.value || gameState.value !== 'playing') return;
        const ctx = getAudioCtx();
        if (!ctx) return;
        const freq = notes[bgmStep % notes.length];
        bgmStep += 1;
        const now = ctx.currentTime;
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(freq, now);
        gain.gain.setValueAtTime(0.024, now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.35);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(now);
        osc.stop(now + 0.36);
    }, 420);
};

const stopBgm = () => {
    if (bgmTimer) {
        clearInterval(bgmTimer);
        bgmTimer = null;
    }
};

const toggleAllAudio = () => {
    if (isAudioMuted.value) {
        sfxEnabled.value = true;
        bgmEnabled.value = true;
        playTapSfx();
    } else {
        sfxEnabled.value = false;
        bgmEnabled.value = false;
        stopBgm();
    }
};

const toggleSfx = () => {
    sfxEnabled.value = !sfxEnabled.value;
    if (sfxEnabled.value) playTapSfx();
};

const toggleBgm = () => {
    bgmEnabled.value = !bgmEnabled.value;
    if (bgmEnabled.value && gameState.value === 'playing') startBgm();
    else stopBgm();
};

const shuffleArray = (arr) => {
    const copy = [...arr];
    for (let i = copy.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [copy[i], copy[j]] = [copy[j], copy[i]];
    }
    return copy;
};

const filteredPuzzles = computed(() => {
    if (selectedScope.value === 'all') return props.puzzles;
    if (selectedScope.value.startsWith('cluster:')) {
        const cid = selectedScope.value.split(':')[1];
        return props.puzzles.filter((p) => String(p.cluster_id) === cid);
    }
    if (selectedScope.value.startsWith('skill:')) {
        const sid = selectedScope.value.split(':')[1];
        return props.puzzles.filter((p) => String(p.skill_id) === sid);
    }
    return props.puzzles;
});

const applyPreset = (preset) => {
    selectedPresetId.value = preset.id;
    activeConfig.value = { ...preset };
    enableDecoyOption.value = Boolean(preset.useDecoy);
};

const selectCustomMode = (openModal = false) => {
    selectedPresetId.value = 'custom';
    activeConfig.value = {
        id: 'custom',
        name: 'Custom Game',
        ...customConfig.value,
    };
    enableDecoyOption.value = Boolean(customConfig.value.useDecoy);
    if (openModal) isCustomModalOpen.value = true;
};

const applyCustomConfig = () => {
    selectCustomMode(false);
    isCustomModalOpen.value = false;
};

const showPowerUpNotice = (msg) => {
    powerUpToast.value = msg;
    setTimeout(() => {
        if (powerUpToast.value === msg) powerUpToast.value = null;
    }, 2200);
};

const loadNextPuzzle = () => {
    feedbackState.value = null;
    if (queueIndex.value >= sessionQueue.value.length) {
        sessionQueue.value = shuffleArray(sessionQueue.value);
        queueIndex.value = 0;
    }

    const puzzle = sessionQueue.value[queueIndex.value];
    queueIndex.value += 1;
    currentPuzzle.value = puzzle;

    const blocks = puzzle.chunks.map((text, idx) => ({
        id: `c-${puzzle.id}-${idx}`,
        text,
        isDecoy: false,
        locked: false,
    }));

    if (enableDecoyOption.value && puzzle.decoy) {
        blocks.push({
            id: `d-${puzzle.id}`,
            text: puzzle.decoy,
            isDecoy: true,
            locked: false,
        });
    }

    bankBlocks.value = shuffleArray(blocks);
    slotBlocks.value = [];
};

const startGame = () => {
    const pool = filteredPuzzles.value;
    if (pool.length === 0) return;

    sessionQueue.value = shuffleArray(pool);
    queueIndex.value = 0;
    score.value = 0;
    combo.value = 0;
    maxCombo.value = 0;
    lives.value = activeConfig.value.lives || 3;
    timeLeft.value = activeConfig.value.duration || 0;
    elapsedSeconds.value = 0;
    correctCount.value = 0;
    attemptCount.value = 0;
    freezeSecondsLeft.value = 0;
    isDoubleActive.value = false;
    powerUps.value = {
        lock: 1,
        freeze: activeConfig.value.mode === 'time' ? 1 : 0,
        purge: enableDecoyOption.value ? 1 : 0,
        double: 1,
    };
    resultSummary.value = null;
    gameState.value = 'playing';

    loadNextPuzzle();
    startBgm();

    clearInterval(gameInterval);
    gameInterval = setInterval(() => {
        elapsedSeconds.value += 1;
        if (freezeSecondsLeft.value > 0) {
            freezeSecondsLeft.value -= 1;
            return;
        }
        if (activeConfig.value.mode === 'time') {
            if (timeLeft.value > 0) timeLeft.value -= 1;
            if (timeLeft.value <= 0) endGame();
        }
    }, 1000);
};

// Power-Up Actions
const activateAutoLock = () => {
    if (powerUps.value.lock <= 0 || !currentPuzzle.value || feedbackState.value?.ok) return;
    const nextIdx = slotBlocks.value.length;
    if (nextIdx >= currentPuzzle.value.chunks.length) return;

    const targetText = currentPuzzle.value.chunks[nextIdx];
    const match = bankBlocks.value.find((b) => !b.isDecoy && b.text === targetText);
    if (!match) return;

    powerUps.value.lock -= 1;
    bankBlocks.value = bankBlocks.value.filter((b) => b.id !== match.id);
    slotBlocks.value.push({ ...match, locked: true });
    playPowerUpSfx();
    showPowerUpNotice('🔒 Auto-Lock aktif! 1 blok terkunci.');
};

const activateFreeze = () => {
    if (powerUps.value.freeze <= 0 || activeConfig.value.mode !== 'time') return;
    powerUps.value.freeze -= 1;
    freezeSecondsLeft.value += 10;
    playPowerUpSfx();
    showPowerUpNotice('❄️ Time Freeze! Timer dibekukan 10 detik.');
};

const activatePurgeDecoy = () => {
    if (powerUps.value.purge <= 0) return;
    const hasDecoyInBank = bankBlocks.value.some((b) => b.isDecoy);
    const hasDecoyInSlot = slotBlocks.value.some((b) => b.isDecoy);
    if (!hasDecoyInBank && !hasDecoyInSlot) {
        showPowerUpNotice('Tidak ada blok pengecoh di ronde ini.');
        return;
    }

    powerUps.value.purge -= 1;
    bankBlocks.value = bankBlocks.value.filter((b) => !b.isDecoy);
    slotBlocks.value = slotBlocks.value.filter((b) => !b.isDecoy);
    playPowerUpSfx();
    showPowerUpNotice('💣 Purge Decoy! Blok pengecoh dihancurkan.');
};

const activateDoubleScore = () => {
    if (powerUps.value.double <= 0 || isDoubleActive.value) return;
    powerUps.value.double -= 1;
    isDoubleActive.value = true;
    playPowerUpSfx();
    showPowerUpNotice('✨ 2x Score aktif untuk kalimat ini!');
};

const rewardRandomPowerUp = () => {
    const keys = ['lock', 'double'];
    if (activeConfig.value.mode === 'time') keys.push('freeze');
    if (enableDecoyOption.value) keys.push('purge');
    const picked = keys[Math.floor(Math.random() * keys.length)];
    powerUps.value[picked] += 1;
    const labels = {
        lock: '🔒 +1 Auto-Lock',
        freeze: '❄️ +1 Time Freeze',
        purge: '💣 +1 Purge Decoy',
        double: '✨ +1 2x Score',
    };
    showPowerUpNotice(`Combo Reward: ${labels[picked]}!`);
};

const moveToSlot = (block) => {
    if (gameState.value !== 'playing' || feedbackState.value?.ok) return;
    playTapSfx();
    bankBlocks.value = bankBlocks.value.filter((b) => b.id !== block.id);
    slotBlocks.value.push(block);
};

const moveToBank = (block) => {
    if (gameState.value !== 'playing' || feedbackState.value?.ok || block.locked) return;
    playTapSfx();
    slotBlocks.value = slotBlocks.value.filter((b) => b.id !== block.id);
    bankBlocks.value.push(block);
};

const resetCurrentSlots = () => {
    const unlocked = slotBlocks.value.filter((b) => !b.locked);
    if (unlocked.length === 0) return;
    playTapSfx();
    bankBlocks.value = [...bankBlocks.value, ...unlocked];
    slotBlocks.value = slotBlocks.value.filter((b) => b.locked);
    feedbackState.value = null;
};

const checkAnswer = () => {
    if (!currentPuzzle.value || slotBlocks.value.length === 0) return;

    attemptCount.value += 1;
    const userSentence = slotBlocks.value.map((b) => b.text).join(' ').trim();
    const targetSentence = currentPuzzle.value.full_sentence.trim();
    const hasDecoy = slotBlocks.value.some((b) => b.isDecoy);

    if (!hasDecoy && userSentence === targetSentence) {
        combo.value += 1;
        if (combo.value > maxCombo.value) maxCombo.value = combo.value;
        correctCount.value += 1;

        const basePoints = 100 + (combo.value - 1) * 25;
        const points = isDoubleActive.value ? basePoints * 2 : basePoints;
        isDoubleActive.value = false;
        score.value += points;
        playCorrectSfx(combo.value);

        if (combo.value > 0 && combo.value % 3 === 0) {
            rewardRandomPowerUp();
        }

        feedbackState.value = {
            ok: true,
            message: `Tepat! +${points} poin`,
            explanation: activeConfig.value.showHint ? currentPuzzle.value.explanation : null,
        };

        setTimeout(() => {
            if (gameState.value === 'playing') loadNextPuzzle();
        }, activeConfig.value.showHint ? 1700 : 750);
    } else {
        combo.value = 0;
        isDoubleActive.value = false;
        lives.value -= 1;
        playWrongSfx();
        shakeSlot.value = true;
        setTimeout(() => {
            shakeSlot.value = false;
        }, 400);

        feedbackState.value = {
            ok: false,
            message: hasDecoy
                ? '⚠️ Masih ada blok pengecoh di dalam susunan kalimat!'
                : '❌ Urutan frasa belum tepat. Cek kembali posisi Subjek, Verb, dan konektornya.',
        };

        if (lives.value <= 0) {
            setTimeout(() => endGame(), 600);
        }
    }
};

const endGame = async () => {
    clearInterval(gameInterval);
    stopBgm();
    gameState.value = 'gameover';
    playFanfareSfx();

    const accuracy = attemptCount.value > 0
        ? Math.round((correctCount.value / attemptCount.value) * 100)
        : 0;

    if (score.value > bestScore.value) {
        bestScore.value = score.value;
    }

    try {
        const res = await axios.post(route('games.sentence-scramble.complete'), {
            score: score.value,
            correct_count: correctCount.value,
            total_questions: attemptCount.value,
            accuracy,
            max_combo: maxCombo.value,
            duration_seconds: elapsedSeconds.value,
            mode: activeConfig.value.mode,
        });
        resultSummary.value = { ...res.data, accuracy };
    } catch {
        resultSummary.value = { accuracy, xp_earned: 0, is_new_high_score: false };
    }
};

const quitToLobby = () => {
    clearInterval(gameInterval);
    stopBgm();
    gameState.value = 'lobby';
};

const formattedTime = computed(() => {
    const mins = Math.floor(timeLeft.value / 60);
    const secs = timeLeft.value % 60;
    return `${mins}:${String(secs).padStart(2, '0')}`;
});

onMounted(() => {
    const onKeyDown = (e) => {
        if (e.key === 'Escape' && isCustomModalOpen.value) {
            isCustomModalOpen.value = false;
        }
    };
    window.addEventListener('keydown', onKeyDown);
    onUnmounted(() => window.removeEventListener('keydown', onKeyDown));
});

onUnmounted(() => {
    clearInterval(gameInterval);
    stopBgm();
});
</script>

<template>
    <Head title="Sentence Scramble · Pilar Play" />

    <AuthenticatedLayout :hide-navigation="gameState === 'playing'">
        <div class="max-w-5xl mx-auto w-full" :class="gameState === 'playing' ? 'p-3 sm:p-6' : ''">
            <!-- 1. LOBBY SCREEN (Spell Blaster Style, Compact Auto-Height) -->
            <div
                v-if="gameState === 'lobby'"
                class="relative overflow-hidden rounded-2xl sm:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950/80 to-slate-900 border border-indigo-500/30 p-3.5 sm:p-5 shadow-2xl shadow-indigo-950/50 text-center space-y-2.5 sm:space-y-3"
            >
                <!-- Ambient Glow -->
                <div class="pointer-events-none absolute -top-24 left-1/2 -translate-x-1/2 w-96 h-48 bg-gradient-to-r from-cyan-500/20 via-indigo-500/20 to-purple-500/20 blur-3xl rounded-full" />

                <!-- Top Bar: Engine Pill & Audio Status Pill -->
                <div class="relative flex items-center justify-between max-w-4xl mx-auto w-full">
                    <div class="inline-flex items-center space-x-1.5 sm:space-x-2 px-3 py-1 rounded-full bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 text-[11px] sm:text-xs font-bold uppercase tracking-wider">
                        <span>🧩 Structure Challenge</span>
                        <span>•</span>
                        <span class="hidden sm:inline">Sentence Scramble Engine</span>
                    </div>

                    <button
                        type="button"
                        @click="toggleAllAudio"
                        class="px-3 py-1 rounded-full border transition-all text-xs font-bold cursor-pointer flex items-center space-x-1.5 shadow-sm"
                        :class="isAudioMuted
                            ? 'bg-rose-500/20 border-rose-500/40 text-rose-300 hover:bg-rose-500/30'
                            : 'bg-slate-800/90 hover:bg-slate-700 border-slate-700 text-slate-300 hover:text-white'"
                    >
                        <span>{{ isAudioMuted ? '🔇' : '🔊' }}</span>
                        <span class="text-[11px]">{{ isAudioMuted ? 'Muted' : 'Audio On' }}</span>
                    </button>
                </div>

                <!-- Hero Title -->
                <div class="relative max-w-2xl mx-auto space-y-1">
                    <h1 class="text-2xl sm:text-3xl md:text-4xl font-black text-white tracking-tight">
                        Sentence <span class="text-transparent bg-clip-text bg-gradient-to-r from-cyan-400 via-indigo-300 to-purple-400">Scramble</span> 🧩
                    </h1>
                    <p class="text-slate-300 text-xs sm:text-sm leading-snug">
                        Susun ulang frasa TOEFL Structure yang teracak menjadi kalimat gramatikal sebelum waktu habis. Kumpulkan kombo untuk memicu Power-Up!
                    </p>
                </div>

                <!-- 5 Mode Cards (4 Presets + 1 Custom Game Card) -->
                <div class="relative space-y-1.5 max-w-4xl mx-auto text-left">
                    <div class="flex items-center justify-between px-1">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Pilih Mode Permainan:</span>
                        <span class="hidden sm:inline text-[11px] text-slate-500 font-medium">Klik card untuk memilih mode atau atur kustom</span>
                    </div>

                    <div class="grid grid-cols-2 lg:grid-cols-5 gap-2.5">
                        <div
                            v-for="p in presets"
                            :key="p.id"
                            @click="applyPreset(p)"
                            class="p-3 sm:p-3.5 rounded-2xl border transition-all cursor-pointer flex flex-col justify-between"
                            :class="selectedPresetId === p.id
                                ? 'bg-indigo-950/80 border-cyan-500 shadow-lg shadow-cyan-500/20 ring-1 ring-cyan-400/40 scale-[1.01]'
                                : 'bg-slate-900/60 border-slate-800 hover:border-slate-700'"
                        >
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-xl sm:text-2xl">{{ p.icon }}</span>
                                    <span
                                        v-if="selectedPresetId === p.id"
                                        class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-cyan-500/20 border border-cyan-400/40 text-cyan-300 text-[10px] font-black"
                                    >
                                        ✓
                                    </span>
                                </div>
                                <div>
                                    <h4 class="font-bold text-white text-xs sm:text-sm leading-tight">{{ p.name }}</h4>
                                    <div class="mt-1">
                                        <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-semibold border" :class="p.badgeColor">
                                            {{ p.badge }}
                                        </span>
                                    </div>
                                </div>
                                <p class="text-[11px] text-slate-400 leading-snug line-clamp-2">{{ p.desc }}</p>
                            </div>
                            <div
                                class="mt-2.5 pt-2 border-t border-slate-800/80 text-[11px] font-semibold flex items-center justify-between"
                                :class="selectedPresetId === p.id ? 'text-cyan-400' : 'text-slate-500'"
                            >
                                <span>{{ selectedPresetId === p.id ? 'Mode Aktif' : 'Pilih Mode' }}</span>
                                <span v-if="selectedPresetId === p.id">➔</span>
                            </div>
                        </div>

                        <!-- 5th Card: Custom Game -->
                        <div
                            @click="selectCustomMode(false)"
                            class="col-span-2 lg:col-span-1 p-3 sm:p-3.5 rounded-2xl border transition-all cursor-pointer flex flex-col justify-between"
                            :class="selectedPresetId === 'custom'
                                ? 'bg-indigo-950/80 border-cyan-500 shadow-lg shadow-cyan-500/20 ring-1 ring-cyan-400/40 scale-[1.01]'
                                : 'bg-slate-900/60 border-slate-800 hover:border-slate-700'"
                        >
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-xl sm:text-2xl">🛠️</span>
                                    <span
                                        v-if="selectedPresetId === 'custom'"
                                        class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-cyan-500/20 border border-cyan-400/40 text-cyan-300 text-[10px] font-black"
                                    >
                                        ✓
                                    </span>
                                </div>
                                <div>
                                    <h4 class="font-bold text-white text-xs sm:text-sm leading-tight">Custom Game</h4>
                                    <div class="mt-1">
                                        <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-semibold border bg-purple-500/20 text-purple-300 border-purple-500/30">
                                            {{ customBadge }}
                                        </span>
                                    </div>
                                </div>
                                <p class="text-[11px] text-slate-400 leading-snug line-clamp-2">{{ customDesc }}</p>
                            </div>
                            <div
                                class="mt-2.5 pt-2 border-t border-slate-800/80 text-[11px] font-semibold flex items-center justify-between"
                                :class="selectedPresetId === 'custom' ? 'text-cyan-400' : 'text-slate-500'"
                            >
                                <span>{{ selectedPresetId === 'custom' ? 'Mode Aktif' : 'Pilih Kustom' }}</span>
                                <button
                                    type="button"
                                    @click.stop="isCustomModalOpen = true"
                                    class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-md bg-indigo-500/20 hover:bg-indigo-500/40 text-indigo-300 hover:text-white border border-indigo-500/30 text-[10px] font-bold transition-colors cursor-pointer"
                                >
                                    <span>⚙️</span>
                                    <span>Atur</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Compact Side-by-Side: [Power-Ups] [Opsi TOEFL] -->
                <div class="relative max-w-4xl mx-auto w-full grid grid-cols-1 lg:grid-cols-2 gap-3 text-left">
                    <!-- Left: Special Power-Ups -->
                    <div class="p-3.5 rounded-2xl bg-slate-950/60 border border-slate-800/80 flex flex-col justify-between space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold text-slate-300 uppercase tracking-wider">🌟 Power-Ups Arena</span>
                            <span class="text-[10px] text-indigo-300 font-semibold">Combo x3 = +1 Acak</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div class="flex items-center space-x-2 p-2 rounded-xl bg-slate-900/80 border border-cyan-500/20 text-slate-200">
                                <span class="text-base">🔒</span>
                                <div>
                                    <div class="font-bold text-cyan-300 leading-tight">Auto-Lock</div>
                                    <div class="text-[10px] text-slate-400">Kunci 1 blok</div>
                                </div>
                            </div>
                            <div class="flex items-center space-x-2 p-2 rounded-xl bg-slate-900/80 border border-sky-500/20 text-slate-200">
                                <span class="text-base">❄️</span>
                                <div>
                                    <div class="font-bold text-sky-300 leading-tight">Freeze 10s</div>
                                    <div class="text-[10px] text-slate-400">Bekukan timer</div>
                                </div>
                            </div>
                            <div class="flex items-center space-x-2 p-2 rounded-xl bg-slate-900/80 border border-rose-500/20 text-slate-200">
                                <span class="text-base">💣</span>
                                <div>
                                    <div class="font-bold text-rose-300 leading-tight">Purge Decoy</div>
                                    <div class="text-[10px] text-slate-400">Hapus pengecoh</div>
                                </div>
                            </div>
                            <div class="flex items-center space-x-2 p-2 rounded-xl bg-slate-900/80 border border-amber-500/20 text-slate-200">
                                <span class="text-base">✨</span>
                                <div>
                                    <div class="font-bold text-amber-300 leading-tight">2x Score</div>
                                    <div class="text-[10px] text-slate-400">Poin ganda</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Opsi Fokus Materi & Bantuan TOEFL -->
                    <div class="p-3.5 rounded-2xl bg-slate-950/70 border border-slate-800/90 flex flex-col justify-between space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold text-cyan-300 uppercase tracking-wider">🎯 Opsi Materi TOEFL</span>
                            <span class="text-[11px] text-slate-400">
                                <strong class="text-white">{{ filteredPuzzles.length }}</strong> kalimat
                            </span>
                        </div>

                        <select
                            v-model="selectedScope"
                            class="w-full rounded-xl bg-slate-900 border border-slate-700 text-xs text-slate-100 px-3 py-2 focus:border-cyan-500 focus:ring-cyan-500"
                        >
                            <option value="all">🌐 Semua MOD (Campuran MOD-1 s/d MOD-6)</option>
                            <optgroup label="Per Klaster Utama">
                                <option value="cluster:1">⚡ Klaster 1 (MOD-1: Verb Mastery)</option>
                                <option value="cluster:2">🧱 Klaster 2 (MOD-2: Sentence Core)</option>
                                <option value="cluster:3">🔗 Klaster 3 (MOD-3: Clauses &amp; Connectors)</option>
                                <option value="cluster:4">🔄 Klaster 4 (MOD-4: Inversions)</option>
                                <option value="cluster:5">✂️ Klaster 5 (MOD-5: Reduced &amp; Dangling)</option>
                                <option value="cluster:6">⚖️ Klaster 6 (MOD-6: Parallel &amp; Word Form)</option>
                            </optgroup>
                            <optgroup label="Per Subpoint Spesifik">
                                <option v-for="s in skills" :key="s.id" :value="`skill:${s.id}`">
                                    {{ s.module_code }} · {{ s.title }}
                                </option>
                            </optgroup>
                        </select>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 pt-0.5">
                            <label class="inline-flex items-center space-x-1.5 text-[11px] text-slate-300 cursor-pointer">
                                <input type="checkbox" v-model="showModuleBadge" class="rounded bg-slate-900 border-slate-700 text-cyan-500 focus:ring-cyan-500" />
                                <span>Badge MOD</span>
                            </label>
                            <label class="inline-flex items-center space-x-1.5 text-[11px] text-slate-300 cursor-pointer">
                                <input type="checkbox" v-model="showTrapHint" class="rounded bg-slate-900 border-slate-700 text-cyan-500 focus:ring-cyan-500" />
                                <span>Trap Type</span>
                            </label>
                            <label class="inline-flex items-center space-x-1.5 text-[11px] text-slate-300 cursor-pointer">
                                <input type="checkbox" v-model="enableDecoyOption" class="rounded bg-slate-900 border-slate-700 text-rose-500 focus:ring-rose-500" />
                                <span>Decoy Block</span>
                            </label>
                            <label class="inline-flex items-center space-x-1.5 text-[11px] text-slate-300 cursor-pointer">
                                <input type="checkbox" v-model="showCapital" class="rounded bg-slate-900 border-slate-700 text-amber-500 focus:ring-amber-500" />
                                <span>Huruf Kapital</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Personal Best & Active Mode Preview + Start CTA (Compact Footer Row) -->
                <div class="relative max-w-4xl mx-auto w-full flex flex-col sm:flex-row items-center justify-between gap-2.5 pt-0.5">
                    <div class="flex items-center gap-2.5 w-full sm:w-auto justify-center">
                        <div class="px-3.5 py-2 rounded-xl bg-slate-950/80 border border-slate-800 text-center">
                            <span class="text-[10px] text-slate-400 uppercase font-semibold mr-1.5">Rekor:</span>
                            <span class="text-sm sm:text-base font-black text-amber-400">🏆 {{ bestScore.toLocaleString() }}</span>
                        </div>
                        <div class="px-3.5 py-2 rounded-xl bg-slate-950/80 border border-slate-800 text-center">
                            <span class="text-[10px] text-slate-400 uppercase font-semibold mr-1.5">Mode:</span>
                            <span class="text-xs sm:text-sm font-bold text-cyan-300">{{ activeConfig.name }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 w-full sm:w-auto">
                        <button
                            type="button"
                            @click="startGame"
                            :disabled="filteredPuzzles.length === 0"
                            class="flex-1 sm:flex-initial px-6 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 via-indigo-500 to-purple-600 hover:from-cyan-400 hover:via-indigo-400 hover:to-purple-500 disabled:opacity-40 text-white font-black text-sm shadow-lg shadow-indigo-600/30 active:scale-95 transition-all cursor-pointer"
                        >
                            🚀 Mulai Misi!
                        </button>
                        <Link
                            :href="route('toefl.practice.structure')"
                            class="px-4 py-2.5 rounded-xl bg-slate-800/80 hover:bg-slate-700 border border-slate-700 text-slate-200 font-semibold text-xs sm:text-sm transition-colors text-center shrink-0"
                        >
                            Latihan TOEFL
                        </Link>
                    </div>
                </div>
            </div>

            <!-- 2. PLAYING ARENA -->
            <div v-else-if="gameState === 'playing'" class="space-y-4">
                <!-- Arcade HUD -->
                <div class="rounded-2xl bg-slate-900/90 border border-slate-800 backdrop-blur-md p-3.5 sm:p-4 flex flex-wrap items-center justify-between gap-3 shadow-lg">
                    <div class="flex flex-wrap items-center gap-3 sm:gap-5 text-xs sm:text-sm tabular-nums">
                        <div class="px-3 py-1.5 rounded-xl bg-slate-950/80 border border-slate-800">
                            <span class="text-slate-400">Skor</span>
                            <strong class="ml-1.5 text-white text-base font-black">{{ score.toLocaleString() }}</strong>
                        </div>
                        <div class="px-3 py-1.5 rounded-xl bg-slate-950/80 border border-cyan-500/30">
                            <span class="text-slate-400">Combo</span>
                            <strong class="ml-1.5 text-cyan-400 font-black">🔥 x{{ combo }}</strong>
                        </div>
                        <div class="px-3 py-1.5 rounded-xl bg-slate-950/80 border border-rose-500/30">
                            <span class="text-rose-400 font-bold">{{ '❤️'.repeat(Math.max(0, lives)) }}</span>
                        </div>
                        <div
                            v-if="activeConfig.mode === 'time'"
                            class="px-3 py-1.5 rounded-xl bg-slate-950/80 border"
                            :class="freezeSecondsLeft > 0 ? 'border-sky-400 text-sky-300' : timeLeft <= 10 ? 'border-rose-500/50 text-rose-400' : 'border-amber-500/30 text-amber-300'"
                        >
                            <span class="font-black">
                                {{ freezeSecondsLeft > 0 ? `❄️ ${freezeSecondsLeft}s` : `⏱️ ${formattedTime}` }}
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="toggleSfx"
                            class="px-2.5 py-1.5 rounded-xl border text-xs font-bold transition-colors cursor-pointer"
                            :class="sfxEnabled ? 'bg-indigo-500/20 border-indigo-500/40 text-indigo-200' : 'bg-slate-950 border-slate-800 text-slate-500'"
                        >
                            SFX {{ sfxEnabled ? 'ON' : 'OFF' }}
                        </button>
                        <button
                            type="button"
                            @click="toggleBgm"
                            class="px-2.5 py-1.5 rounded-xl border text-xs font-bold transition-colors cursor-pointer"
                            :class="bgmEnabled ? 'bg-purple-500/20 border-purple-500/40 text-purple-200' : 'bg-slate-950 border-slate-800 text-slate-500'"
                        >
                            BGM {{ bgmEnabled ? 'ON' : 'OFF' }}
                        </button>
                        <button
                            type="button"
                            @click="quitToLobby"
                            class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-slate-200 cursor-pointer"
                        >
                            Keluar
                        </button>
                    </div>
                </div>

                <!-- Power-Up Action Bar -->
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-slate-950/70 border border-slate-800/90 px-3.5 py-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="activateAutoLock"
                            :disabled="powerUps.lock <= 0 || Boolean(feedbackState?.ok)"
                            class="min-h-[38px] px-3 py-1.5 rounded-xl border text-xs font-bold transition-all cursor-pointer disabled:opacity-35 bg-cyan-500/15 hover:bg-cyan-500/25 border-cyan-500/40 text-cyan-200"
                        >
                            🔒 Auto-Lock ({{ powerUps.lock }})
                        </button>
                        <button
                            v-if="activeConfig.mode === 'time'"
                            type="button"
                            @click="activateFreeze"
                            :disabled="powerUps.freeze <= 0"
                            class="min-h-[38px] px-3 py-1.5 rounded-xl border text-xs font-bold transition-all cursor-pointer disabled:opacity-35 bg-sky-500/15 hover:bg-sky-500/25 border-sky-500/40 text-sky-200"
                        >
                            ❄️ Freeze 10s ({{ powerUps.freeze }})
                        </button>
                        <button
                            v-if="enableDecoyOption"
                            type="button"
                            @click="activatePurgeDecoy"
                            :disabled="powerUps.purge <= 0"
                            class="min-h-[38px] px-3 py-1.5 rounded-xl border text-xs font-bold transition-all cursor-pointer disabled:opacity-35 bg-rose-500/15 hover:bg-rose-500/25 border-rose-500/40 text-rose-200"
                        >
                            💣 Purge Decoy ({{ powerUps.purge }})
                        </button>
                        <button
                            type="button"
                            @click="activateDoubleScore"
                            :disabled="powerUps.double <= 0 || isDoubleActive"
                            class="min-h-[38px] px-3 py-1.5 rounded-xl border text-xs font-bold transition-all cursor-pointer disabled:opacity-35"
                            :class="isDoubleActive
                                ? 'bg-amber-500/30 border-amber-400 text-amber-200 shadow-md shadow-amber-500/20'
                                : 'bg-amber-500/15 hover:bg-amber-500/25 border-amber-500/40 text-amber-200'"
                        >
                            ✨ {{ isDoubleActive ? '2x AKTIF!' : `2x Score (${powerUps.double})` }}
                        </button>
                    </div>

                    <div v-if="powerUpToast" class="text-xs font-bold text-amber-300 animate-pulse">
                        {{ powerUpToast }}
                    </div>
                </div>

                <!-- Sentence Slot Area -->
                <div
                    class="rounded-2xl bg-slate-900/90 border p-4 sm:p-5 space-y-3 shadow-xl transition-all"
                    :class="shakeSlot ? 'border-rose-500 shadow-rose-500/20' : 'border-slate-800'"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-400">
                            Susunan Kalimat (tap blok untuk memindahkan):
                        </span>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                v-if="showModuleBadge && currentPuzzle"
                                class="px-2 py-0.5 rounded-md bg-cyan-500/15 border border-cyan-500/30 text-[11px] font-mono font-bold text-cyan-300"
                            >
                                {{ currentPuzzle.module_code }}
                            </span>
                            <span
                                v-if="showTrapHint && currentPuzzle?.trap_type"
                                class="px-2 py-0.5 rounded-md bg-purple-500/15 border border-purple-500/30 text-[11px] font-semibold text-purple-300"
                            >
                                🎯 {{ currentPuzzle.trap_type }}
                            </span>
                        </div>
                    </div>

                    <div class="min-h-[92px] rounded-xl bg-slate-950/90 border border-slate-800 p-3 flex flex-wrap items-start gap-2">
                        <span v-if="slotBlocks.length === 0" class="text-sm text-slate-500 self-center mx-auto">
                            Tap blok frasa di bawah untuk mulai menyusun kalimat...
                        </span>

                        <button
                            v-for="block in slotBlocks"
                            :key="block.id"
                            type="button"
                            @click="moveToBank(block)"
                            class="min-h-[44px] px-3.5 py-2 rounded-xl border text-sm font-semibold text-left transition-all cursor-pointer"
                            :class="[
                                block.locked
                                    ? 'bg-emerald-500/20 border-emerald-400/60 text-emerald-200 cursor-default'
                                    : 'bg-indigo-500/20 hover:bg-indigo-500/30 border-indigo-400/50 text-white shadow-sm',
                                !showCapital ? 'lowercase' : ''
                            ]"
                        >
                            <span v-if="block.locked" class="mr-1">🔒</span>{{ block.text }}
                        </button>
                    </div>

                    <div
                        v-if="feedbackState"
                        class="rounded-xl px-4 py-3 text-xs sm:text-sm border"
                        :class="feedbackState.ok
                            ? 'bg-emerald-500/10 border-emerald-500/40 text-emerald-300'
                            : 'bg-rose-500/10 border-rose-500/40 text-rose-300'"
                    >
                        <div class="font-bold">{{ feedbackState.message }}</div>
                        <div v-if="feedbackState.explanation" class="mt-1.5 text-xs text-slate-300 whitespace-pre-line">
                            {{ feedbackState.explanation }}
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 pt-1">
                        <button
                            type="button"
                            @click="checkAnswer"
                            :disabled="slotBlocks.length === 0 || Boolean(feedbackState?.ok)"
                            class="min-h-[44px] px-6 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 disabled:opacity-40 text-white font-bold text-sm shadow-lg shadow-indigo-600/25 transition-all cursor-pointer"
                        >
                            ✓ Cek Kalimat
                        </button>
                        <button
                            type="button"
                            @click="resetCurrentSlots"
                            :disabled="slotBlocks.length === 0 || Boolean(feedbackState?.ok)"
                            class="min-h-[44px] px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 disabled:opacity-40 border border-slate-700 text-slate-200 text-sm font-semibold transition-colors cursor-pointer"
                        >
                            ↺ Reset
                        </button>
                    </div>
                </div>

                <!-- Phrase Bank -->
                <div class="rounded-2xl bg-slate-900/90 border border-slate-800 p-4 sm:p-5 shadow-xl">
                    <div class="text-xs font-semibold text-slate-400 mb-3">
                        Blok Frasa Tersedia:
                    </div>
                    <div class="flex flex-wrap gap-2.5">
                        <button
                            v-for="block in bankBlocks"
                            :key="block.id"
                            type="button"
                            @click="moveToSlot(block)"
                            class="min-h-[44px] px-3.5 py-2 rounded-xl bg-slate-950 hover:bg-slate-800 border border-slate-700 hover:border-cyan-500/60 text-slate-100 text-sm font-medium text-left transition-all cursor-pointer shadow-sm active:scale-95"
                            :class="{ 'lowercase': !showCapital }"
                        >
                            {{ block.text }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- 3. GAME OVER SCREEN -->
            <div v-else class="rounded-3xl bg-slate-900/90 border border-slate-800 p-6 sm:p-8 max-w-xl mx-auto text-center space-y-5 shadow-2xl">
                <div>
                    <div class="text-4xl mb-2">{{ resultSummary?.is_new_high_score ? '🏆' : '🎉' }}</div>
                    <h2 class="text-2xl font-black text-white">Misi Selesai!</h2>
                    <p v-if="resultSummary?.is_new_high_score" class="mt-1 text-sm font-bold text-amber-400">
                        Rekor Personal Best Baru Tercapai!
                    </p>
                </div>

                <div class="grid grid-cols-3 gap-3 text-center bg-slate-950/80 border border-slate-800 rounded-2xl p-4 tabular-nums">
                    <div>
                        <div class="text-xs text-slate-400">Skor Akhir</div>
                        <div class="mt-1 text-xl font-black text-white">{{ score.toLocaleString() }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-400">Kalimat Benar</div>
                        <div class="mt-1 text-xl font-black text-cyan-400">{{ correctCount }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-400">Max Combo</div>
                        <div class="mt-1 text-xl font-black text-amber-300">🔥 x{{ maxCombo }}</div>
                    </div>
                </div>

                <div v-if="resultSummary?.xp_earned" class="inline-block px-4 py-1.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-xs font-bold text-emerald-300">
                    +{{ resultSummary.xp_earned }} XP ditambahkan ke akun Anda
                </div>

                <div class="flex flex-wrap justify-center gap-3 pt-1">
                    <button
                        type="button"
                        @click="startGame"
                        class="min-h-[44px] px-6 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white font-bold text-sm shadow-lg shadow-indigo-600/25 cursor-pointer"
                    >
                        🔄 Main Lagi
                    </button>
                    <button
                        type="button"
                        @click="gameState = 'lobby'"
                        class="min-h-[44px] px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 font-semibold text-sm cursor-pointer"
                    >
                        Kembali ke Lobby
                    </button>
                </div>
            </div>
        </div>

        <!-- Custom Mode Modal -->
        <Modal :show="isCustomModalOpen" @close="isCustomModalOpen = false">
            <div class="p-6 bg-slate-900 text-slate-100 space-y-4">
                <h2 class="text-lg font-bold">🛠️ Pengaturan Custom Game</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Tipe Mode</label>
                        <select v-model="customConfig.mode" class="w-full min-h-[44px] rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 px-3">
                            <option value="time">⏱️ Time Attack</option>
                            <option value="survival">💀 Survival (Tanpa Waktu)</option>
                        </select>
                    </div>

                    <div v-if="customConfig.mode === 'time'">
                        <label class="block text-xs text-slate-400 mb-1">Durasi (Detik)</label>
                        <select v-model.number="customConfig.duration" class="w-full min-h-[44px] rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 px-3">
                            <option :value="60">60 Detik</option>
                            <option :value="90">90 Detik</option>
                            <option :value="120">120 Detik</option>
                            <option :value="180">180 Detik</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Jumlah Nyawa</label>
                        <select v-model.number="customConfig.lives" class="w-full min-h-[44px] rounded-xl bg-slate-950 border border-slate-700 text-sm text-slate-100 px-3">
                            <option :value="3">3 Nyawa (❤️❤️❤️)</option>
                            <option :value="5">5 Nyawa</option>
                            <option :value="10">10 Nyawa</option>
                        </select>
                    </div>
                </div>

                <div class="flex flex-col gap-2 pt-1">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-300 cursor-pointer">
                        <input type="checkbox" v-model="customConfig.useDecoy" class="rounded bg-slate-950 border-slate-700 text-cyan-500" />
                        <span>Sertakan 1 Blok Pengecoh (Decoy Block)</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-300 cursor-pointer">
                        <input type="checkbox" v-model="customConfig.showHint" class="rounded bg-slate-950 border-slate-700 text-cyan-500" />
                        <span>Tampilkan Pembahasan MOD saat Benar</span>
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-3">
                    <button
                        type="button"
                        @click="isCustomModalOpen = false"
                        class="min-h-[44px] px-4 py-2 rounded-xl bg-slate-800 border border-slate-700 text-sm text-slate-200 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="applyCustomConfig"
                        class="min-h-[44px] px-5 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white font-bold text-sm cursor-pointer"
                    >
                        Simpan Pengaturan
                    </button>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
