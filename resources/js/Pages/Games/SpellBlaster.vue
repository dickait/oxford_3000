<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AudioButton from '@/Components/AudioButton.vue';
import Modal from '@/Components/Modal.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps({
    words: {
        type: Array,
        required: true,
    },
    personalBest: {
        type: Number,
        default: 0,
    },
    selectedTier: {
        type: String,
        default: 'all',
    },
});

// Game Presets Configuration
const presets = [
    {
        id: 'quick',
        name: 'Quick Play',
        icon: '⚡',
        desc: '60 Detik · Kecepatan Normal · Campuran A1-C1',
        badge: '60s · Normal',
        mode: 'time',
        duration: 60,
        speedMultiplier: 1.2,
        tier: 'all',
        clueType: 'meaning',
        badgeColor: 'bg-indigo-500/20 text-indigo-300 border-indigo-500/30',
    },
    {
        id: 'learning',
        name: 'Learning Mode',
        icon: '🎓',
        desc: '90 Detik · Kecepatan Santai · Pemula (A1-A2)',
        badge: '90s · A1-A2',
        mode: 'time',
        duration: 90,
        speedMultiplier: 0.85,
        tier: 'beginner',
        clueType: 'meaning',
        badgeColor: 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30',
    },
    {
        id: 'speedrun',
        name: 'Speed Run',
        icon: '🔥',
        desc: '30 Detik · Kecepatan Cepat · Skor Tinggi',
        badge: '30s · Cepat',
        mode: 'time',
        duration: 30,
        speedMultiplier: 1.6,
        tier: 'all',
        clueType: 'meaning',
        badgeColor: 'bg-rose-500/20 text-rose-300 border-rose-500/30',
    },
    {
        id: 'survival',
        name: 'Survival Mode',
        icon: '💀',
        desc: 'Tanpa Waktu · 3 Nyawa (❤️❤️❤️) · Game Over jika 3 Salah',
        badge: '3 Nyawa · No Time',
        mode: 'survival',
        duration: 0,
        speedMultiplier: 1.2,
        tier: 'all',
        clueType: 'meaning',
        badgeColor: 'bg-amber-500/20 text-amber-300 border-amber-500/30',
    },
];

// Active Game Settings
const selectedPresetId = ref('quick');
const activeConfig = ref({ ...presets[0] });
const isCustomModalOpen = ref(false);

// Custom Configuration Form
const customConfig = ref({
    mode: 'time',
    duration: 60,
    speedMultiplier: 1.2,
    tier: 'all',
    clueType: 'meaning',
    lives: 3, // Custom HP up to 10
});

// Game State
const gameState = ref('ready'); // 'ready' | 'playing' | 'paused' | 'gameover'
const timeLeft = ref(60);
const lives = ref(3); // For Survival mode
const maxLives = computed(() => {
    if (activeConfig.value.mode === 'survival') {
        return activeConfig.value.lives || 3;
    }
    return 3;
});
const score = ref(0);
const combo = ref(0);
const maxCombo = ref(0);
const totalShots = ref(0);
const correctShots = ref(0);
const currentWordIndex = ref(0);
const currentLetterIndex = ref(0);
const completedWords = ref([]);
const isNewRecord = ref(false);
const xpEarned = ref(0);
const isSubmitting = ref(false);

// Power-ups State
const shieldCount = ref(0);
const isFreezeActive = ref(false);
const freezeTimeRemaining = ref(0);
const isDoubleScoreActive = ref(false);
const doubleScoreTimeRemaining = ref(0);

// Canvas Refs & Objects
const canvasRef = ref(null);
let resizeObserver = null;
let animationFrameId = null;
let timerInterval = null;
let powerupInterval = null;
let bubbles = [];
let particles = [];
let floatingTexts = [];
let lastSpawnTime = 0;
let screenShake = 0;

const getLogicalDimensions = () => {
    if (!canvasRef.value) return { width: 400, height: 500 };
    return {
        width: parseFloat(canvasRef.value.style.width) || canvasRef.value.width,
        height: parseFloat(canvasRef.value.style.height) || canvasRef.value.height,
    };
};

// Word Pool & Asynchronous Background Prefetching
// Utility Shuffle Array (Fisher-Yates)
const shuffleArray = (array) => {
    const arr = [...array];
    for (let i = arr.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [arr[i], arr[j]] = [arr[j], arr[i]];
    }
    return arr;
};

// Word Pool & Asynchronous Background Prefetching
const wordPool = ref(shuffleArray(props.words || []));
const playedWordIds = ref(new Set());
const isFetchingMore = ref(false);

// Rotasi dan kocok kata agar setiap sesi "Main Lagi" selalu menyajikan kosakata baru
const shuffleAndRotatePool = () => {
    // Catat ID kata yang sedang aktif dan yang sudah diselesaikan
    if (currentWord.value?.id) {
        playedWordIds.value.add(currentWord.value.id);
    }
    if (completedWords.value && completedWords.value.length > 0) {
        completedWords.value.forEach(w => {
            if (w.id) playedWordIds.value.add(w.id);
        });
    }

    const currentList = wordPool.value || [];
    const unplayed = currentList.filter(w => !playedWordIds.value.has(w.id));
    const played = currentList.filter(w => playedWordIds.value.has(w.id));

    // Jika kata unplayed masih ada, kocok dan tempatkan di depan
    if (unplayed.length > 0) {
        wordPool.value = [...shuffleArray(unplayed), ...shuffleArray(played)];
    } else {
        // Jika semua kata dalam sesi ini sudah pernah dimainkan, reset tracker dan kocok ulang seluruhnya
        playedWordIds.value.clear();
        wordPool.value = shuffleArray(currentList);
    }

    // Prefetch kata baru jika sisa kata yang belum dimainkan menipis
    checkPrefetchNextWords();
};

// Background Prefetch Kata saat tersisa sedikit
const checkPrefetchNextWords = async () => {
    const list = filteredWords.value;
    if (list.length === 0) return;

    const unplayedCount = list.filter(w => !playedWordIds.value.has(w.id)).length;
    const threshold = Math.max(5, Math.floor(list.length * 0.9));

    if ((currentWordIndex.value >= threshold || unplayedCount < 25) && !isFetchingMore.value) {
        isFetchingMore.value = true;
        try {
            const excludeIds = Array.from(playedWordIds.value).slice(-400);
            const res = await axios.get(route('games.spell-blaster.words'), {
                params: {
                    tier: activeConfig.value.tier || 'all',
                    exclude_ids: excludeIds.join(','),
                },
            });
            if (res.data && res.data.words && res.data.words.length > 0) {
                const existingIds = new Set(wordPool.value.map(w => w.id));
                const newUniqueWords = res.data.words.filter(w => !existingIds.has(w.id));
                if (newUniqueWords.length > 0) {
                    wordPool.value.push(...newUniqueWords);
                } else {
                    const reShuffled = shuffleArray(res.data.words);
                    wordPool.value.push(...reShuffled);
                }
            }
        } catch (err) {
            console.error('Failed to prefetch next words in background:', err);
        } finally {
            isFetchingMore.value = false;
        }
    }
};

// Filtered Words based on active tier
const filteredWords = computed(() => {
    if (!wordPool.value || wordPool.value.length === 0) return [];
    if (activeConfig.value.tier === 'beginner') {
        return wordPool.value.filter(w => ['A1', 'A2'].includes(w.cefr));
    }
    if (activeConfig.value.tier === 'intermediate') {
        return wordPool.value.filter(w => ['B1', 'B2'].includes(w.cefr));
    }
    if (activeConfig.value.tier === 'advanced') {
        return wordPool.value.filter(w => w.cefr === 'C1');
    }
    return wordPool.value;
});

// Current Active Word
const currentWord = computed(() => {
    const list = filteredWords.value.length > 0 ? filteredWords.value : wordPool.value;
    if (!list || list.length === 0) return null;
    return list[currentWordIndex.value % list.length];
});

// Target clean word string (uppercase letters only)
const targetWordStr = computed(() => {
    if (!currentWord.value) return '';
    return currentWord.value.word.replace(/[^A-Z]/gi, '').toUpperCase();
});

// Current next letter that player must shoot
const nextTargetLetter = computed(() => {
    if (!targetWordStr.value) return '';
    if (currentLetterIndex.value >= targetWordStr.value.length) return '';
    return targetWordStr.value[currentLetterIndex.value];
});

// Combo Multiplier
const comboMultiplier = computed(() => {
    let multi = 1.0;
    if (combo.value >= 15) multi = 3.0;
    else if (combo.value >= 10) multi = 2.0;
    else if (combo.value >= 6) multi = 1.5;
    else if (combo.value >= 3) multi = 1.2;

    if (isDoubleScoreActive.value) multi *= 2.0;
    return multi;
});

// Accuracy
const accuracy = computed(() => {
    if (totalShots.value === 0) return 100;
    return Math.round((correctShots.value / totalShots.value) * 100);
});

// Custom Description & Helpers
const customSpeedLabel = computed(() => {
    if (customConfig.value.speedMultiplier <= 0.85) return 'Santai';
    if (customConfig.value.speedMultiplier <= 1.2) return 'Normal';
    if (customConfig.value.speedMultiplier <= 1.6) return 'Cepat';
    return 'Ekstrem';
});

const customTierLabel = computed(() => {
    switch (customConfig.value.tier) {
        case 'beginner': return 'Pemula (A1-A2)';
        case 'intermediate': return 'Menengah (B1-B2)';
        case 'advanced': return 'Mahir (C1)';
        default: return 'Semua Level (A1-C1)';
    }
});

const customDesc = computed(() => {
    const modeText = customConfig.value.mode === 'survival'
        ? `${customConfig.value.lives || 3} HP (❤️ x${customConfig.value.lives || 3})`
        : `${customConfig.value.duration} Detik`;
    return `${modeText} · ${customSpeedLabel.value} · ${customTierLabel.value}`;
});

const customBadge = computed(() => {
    const modeText = customConfig.value.mode === 'survival'
        ? `${customConfig.value.lives || 3} HP`
        : `${customConfig.value.duration}s`;
    return `${modeText} · ${customSpeedLabel.value}`;
});

// CEFR and POS Badge Color Mappings
const getCefrBadgeClass = (level) => {
    switch (level?.toUpperCase()) {
        case 'A1': return 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40 shadow-emerald-500/10';
        case 'A2': return 'bg-sky-500/20 text-sky-300 border-sky-500/40 shadow-sky-500/10';
        case 'B1': return 'bg-purple-500/20 text-purple-300 border-purple-500/40 shadow-purple-500/10';
        case 'B2': return 'bg-amber-500/20 text-amber-300 border-amber-500/40 shadow-amber-500/10';
        case 'C1': return 'bg-rose-500/20 text-rose-300 border-rose-500/40 shadow-rose-500/10';
        default: return 'bg-indigo-500/20 text-indigo-300 border-indigo-500/40 shadow-indigo-500/10';
    }
};

const getPosBadgeClass = (pos) => {
    switch (pos?.toLowerCase()) {
        case 'noun': return 'bg-blue-500/20 text-blue-300 border-blue-500/40';
        case 'verb': return 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40';
        case 'adjective': return 'bg-amber-500/20 text-amber-300 border-amber-500/40';
        case 'adverb': return 'bg-purple-500/20 text-purple-300 border-purple-500/40';
        case 'pronoun': return 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40';
        case 'preposition': return 'bg-teal-500/20 text-teal-300 border-teal-500/40';
        default: return 'bg-slate-800/90 text-slate-300 border-slate-700/70';
    }
};

// Apply Preset
const applyPreset = (preset) => {
    playMenuClickSound();
    selectedPresetId.value = preset.id;
    activeConfig.value = { ...preset };
};

// Apply Custom Mode & Save
const selectCustomMode = (openModal = false) => {
    playMenuClickSound();
    selectedPresetId.value = 'custom';
    activeConfig.value = {
        id: 'custom',
        name: 'Custom Game',
        icon: '🛠️',
        desc: customDesc.value,
        ...customConfig.value,
    };
    if (openModal) {
        isCustomModalOpen.value = true;
    }
};

const saveCustomConfig = () => {
    playMenuClickSound();
    selectCustomMode(false);
    isCustomModalOpen.value = false;
};

// Audio Synthesizer (Web Audio API)
let audioCtx = null;
const isAudioMuted = ref(typeof window !== 'undefined' ? localStorage.getItem('spell_blaster_audio_muted') === 'true' : false);

const initAudio = () => {
    if (!audioCtx) {
        audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    }
};

const toggleAudioMute = () => {
    isAudioMuted.value = !isAudioMuted.value;
    if (typeof window !== 'undefined') {
        localStorage.setItem('spell_blaster_audio_muted', isAudioMuted.value ? 'true' : 'false');
    }
    if (!isAudioMuted.value) {
        initAudio();
        playTone(523.25, 'triangle', 0.08, 0.15); // Friendly feedback beep when unmuting
    }
};

const playTone = (freq, type = 'sine', duration = 0.1, gainVal = 0.15) => {
    if (isAudioMuted.value) return;
    try {
        if (!audioCtx) initAudio();
        if (audioCtx.state === 'suspended') audioCtx.resume();
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = type;
        osc.frequency.setValueAtTime(freq, audioCtx.currentTime);
        gain.gain.setValueAtTime(gainVal, audioCtx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.0001, audioCtx.currentTime + duration);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start();
        osc.stop(audioCtx.currentTime + duration);
    } catch (e) {}
};

// SFX: UI Menu & Preset Select
const playMenuClickSound = () => {
    playTone(600, 'sine', 0.04, 0.08);
};

// SFX: Countdown Beep & Launch
const playCountdownBeep = (isFinal = false) => {
    if (isFinal) {
        playTone(880, 'triangle', 0.25, 0.25); // A5
        setTimeout(() => playTone(1174.66, 'sine', 0.3, 0.2), 70); // D6
    } else {
        playTone(440, 'triangle', 0.12, 0.18); // A4
    }
};

// SFX: Gameplay Actions
const playCorrectSound = () => {
    playTone(523.25, 'triangle', 0.12, 0.2); // C5
    setTimeout(() => playTone(659.25, 'triangle', 0.15, 0.2), 60); // E5
};

const playStreakMilestoneSound = (streak) => {
    if (streak === 5) {
        playTone(587.33, 'triangle', 0.1, 0.2); // D5
        setTimeout(() => playTone(739.99, 'triangle', 0.15, 0.25), 70); // F#5
    } else if (streak === 10) {
        playTone(659.25, 'triangle', 0.1, 0.2); // E5
        setTimeout(() => playTone(830.61, 'triangle', 0.1, 0.25), 70); // G#5
        setTimeout(() => playTone(987.77, 'sine', 0.2, 0.3), 140); // B5
    } else if (streak >= 15) {
        playTone(783.99, 'triangle', 0.1, 0.25); // G5
        setTimeout(() => playTone(987.77, 'triangle', 0.12, 0.3), 80); // B5
        setTimeout(() => playTone(1174.66, 'sine', 0.15, 0.3), 160); // D6
        setTimeout(() => playTone(1567.98, 'sine', 0.25, 0.35), 240); // G6
    }
};

const playWordCompleteSound = () => {
    playTone(523.25, 'sine', 0.1, 0.25);
    setTimeout(() => playTone(659.25, 'sine', 0.1, 0.25), 80);
    setTimeout(() => playTone(783.99, 'sine', 0.1, 0.25), 160);
    setTimeout(() => playTone(1046.50, 'sine', 0.25, 0.3), 240);
};

const playPowerupSound = () => {
    playTone(440, 'sine', 0.1, 0.25);
    setTimeout(() => playTone(554.37, 'sine', 0.1, 0.25), 60);
    setTimeout(() => playTone(659.25, 'sine', 0.1, 0.25), 120);
    setTimeout(() => playTone(880, 'triangle', 0.2, 0.3), 180);
};

const playFreezeSound = () => {
    playTone(1318.51, 'sine', 0.1, 0.2); // E6
    setTimeout(() => playTone(1567.98, 'sine', 0.12, 0.25), 60); // G6
    setTimeout(() => playTone(2093.00, 'sine', 0.2, 0.25), 120); // C7
};

const playShieldDeflectSound = () => {
    playTone(330, 'triangle', 0.1, 0.25);
    setTimeout(() => playTone(880, 'sine', 0.15, 0.2), 40);
};

const playBombSound = () => {
    playTone(150, 'sawtooth', 0.3, 0.3);
    playTone(90, 'triangle', 0.4, 0.25);
};

const playMissSound = () => {
    playTone(180, 'sawtooth', 0.2, 0.2);
    playTone(140, 'sawtooth', 0.25, 0.15);
};

const playHurryUpTick = () => {
    playTone(440, 'sine', 0.04, 0.12);
    setTimeout(() => playTone(220, 'triangle', 0.05, 0.08), 40);
};

// SFX: Game End & Fanfares
const playVictoryFanfare = () => {
    playTone(523.25, 'triangle', 0.12, 0.25); // C5
    setTimeout(() => playTone(659.25, 'triangle', 0.12, 0.25), 100); // E5
    setTimeout(() => playTone(783.99, 'triangle', 0.12, 0.25), 200); // G5
    setTimeout(() => playTone(1046.50, 'triangle', 0.2, 0.3), 300); // C6
    setTimeout(() => playTone(1318.51, 'triangle', 0.2, 0.3), 420); // E6
    setTimeout(() => playTone(1567.98, 'sine', 0.4, 0.35), 540); // G6
};

const playCompletionChime = () => {
    playTone(587.33, 'sine', 0.15, 0.2); // D5
    setTimeout(() => playTone(739.99, 'sine', 0.15, 0.25), 120); // F#5
    setTimeout(() => playTone(880.00, 'sine', 0.3, 0.25), 240); // A5
};

const playDefeatSound = () => {
    playTone(349.23, 'sawtooth', 0.18, 0.2); // F4
    setTimeout(() => playTone(293.66, 'sawtooth', 0.18, 0.2), 150); // D4
    setTimeout(() => playTone(233.08, 'sawtooth', 0.22, 0.2), 300); // Bb3
    setTimeout(() => playTone(196.00, 'triangle', 0.35, 0.25), 450); // G3
};

// Mobile Virtual Keyboard Controller
const isKeyboardEnabled = ref(false);
const mobileInputRef = ref(null);
let isTogglingKeyboard = false;

const toggleMobileKeyboard = () => {
    isKeyboardEnabled.value = !isKeyboardEnabled.value;
    if (isKeyboardEnabled.value) {
        if (mobileInputRef.value) {
            mobileInputRef.value.focus({ preventScroll: true });
        }
    } else {
        if (mobileInputRef.value) {
            mobileInputRef.value.blur();
        }
        if (document.activeElement && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
    }
};

const onMobileInputBlur = () => {
    setTimeout(() => {
        if (document.activeElement !== mobileInputRef.value) {
            isKeyboardEnabled.value = false;
        }
    }, 120);
};

const handleMobileInput = (event) => {
    if (gameState.value !== 'playing') return;
    const value = event.target.value;
    if (!value) return;

    const char = value.slice(-1);
    if (/^[a-zA-Z]$/.test(char)) {
        shootLetter(char);
    } else if (char === ' ') {
        triggerSpacePowerup();
    }
    event.target.value = '';
};

const handleMobileInputKeyDown = (event) => {
    if (event.key === ' ' || event.code === 'Space') {
        event.preventDefault();
        triggerSpacePowerup();
    }
};

// Countdown & Launch Sequence
const isCountingDown = ref(false);
const countdownNumber = ref(3);
let countdownInterval = null;

const skipCountdown = () => {
    if (countdownInterval) clearInterval(countdownInterval);
    isCountingDown.value = false;
    playCountdownBeep(true);
    startActualGame();
};

const initiateGameStart = () => {
    initAudio();
    if (mobileInputRef.value) {
        mobileInputRef.value.blur();
    }
    if (document.activeElement && typeof document.activeElement.blur === 'function') {
        document.activeElement.blur();
    }
    isKeyboardEnabled.value = false;

    // Rotasi dan ganti kosakata baru agar sesi "Main Lagi" tidak mengulang kata yang sama
    shuffleAndRotatePool();

    gameState.value = 'playing';
    isCountingDown.value = true;
    countdownNumber.value = 3;
    playCountdownBeep(false);

    if (countdownInterval) clearInterval(countdownInterval);
    countdownInterval = setInterval(() => {
        countdownNumber.value--;
        if (countdownNumber.value > 0) {
            playCountdownBeep(false);
        } else if (countdownNumber.value === 0) {
            playCountdownBeep(true); // "GO!"
        } else {
            clearInterval(countdownInterval);
            isCountingDown.value = false;
            startActualGame();
        }
    }, 700);
};

const startActualGame = () => {
    timeLeft.value = activeConfig.value.duration || 60;
    lives.value = maxLives.value;
    score.value = 0;
    combo.value = 0;
    maxCombo.value = 0;
    totalShots.value = 0;
    correctShots.value = 0;
    currentWordIndex.value = 0;
    currentLetterIndex.value = 0;
    completedWords.value = [];
    isNewRecord.value = false;
    shieldCount.value = 0;
    isFreezeActive.value = false;
    freezeTimeRemaining.value = 0;
    isDoubleScoreActive.value = false;
    doubleScoreTimeRemaining.value = 0;
    bubbles = [];
    particles = [];
    floatingTexts = [];
    screenShake = 0;

    // Pastikan pool kata cukup jika tier tertentu dipilih
    if (filteredWords.value.length < 25) {
        checkPrefetchNextWords();
    }

    nextTick(() => {
        resizeCanvas();
        startLoops();
        setTimeout(resizeCanvas, 60);

        if (canvasRef.value?.parentElement && 'ResizeObserver' in window) {
            if (resizeObserver) resizeObserver.disconnect();
            resizeObserver = new ResizeObserver(() => {
                resizeCanvas();
            });
            resizeObserver.observe(canvasRef.value.parentElement);
        }
    });
};

// Start Game Entry point
const startGame = () => {
    initiateGameStart();
};

// WebKit / Safari environment detection for canvas emoji metric calibration
const isWebKit = typeof navigator !== 'undefined' && (
    (/AppleWebKit/i.test(navigator.userAgent) && !/Chrome/i.test(navigator.userAgent)) ||
    /iPad|iPhone|iPod/i.test(navigator.userAgent) ||
    (typeof navigator.vendor === 'string' && navigator.vendor.includes('Apple'))
);

// Target Word Bubble Tracking Helpers
// Cek apakah slot index tertentu dari kata target saat ini ada di dalam canvas
const isTargetSlotOnCanvas = (slotIdx) => {
    if (!currentWord.value || slotIdx === null || slotIdx === undefined) return false;
    return bubbles.some(b =>
        b.type === 'letter' &&
        b.isTarget &&
        b.targetWordId === currentWord.value.id &&
        b.targetSlotIndex === slotIdx
    );
};

// Dapatkan slot target berikutnya yang eligible untuk di-spawn
// Aturan: slot k belum ada di canvas.
// Jika k === currentLetterIndex, selalu eligible agar alur game lancar.
// Jika k > currentLetterIndex, eligible HANYA jika huruf sebelumnya (k - 1) SUDAH ada di dalam canvas.
const getNextEligibleTargetSlot = () => {
    if (!targetWordStr.value || gameState.value !== 'playing') return null;
    const len = targetWordStr.value.length;
    const currentIdx = currentLetterIndex.value;

    for (let k = currentIdx; k < len; k++) {
        if (isTargetSlotOnCanvas(k)) {
            continue;
        }
        if (k === currentIdx) {
            return k;
        } else {
            if (isTargetSlotOnCanvas(k - 1)) {
                return k;
            } else {
                break;
            }
        }
    }
    return null;
};

// Helper khusus untuk men-spawn huruf target berdasarkan slot index
const spawnTargetBubble = (slotIndex) => {
    if (!canvasRef.value || !targetWordStr.value || !currentWord.value) return;
    if (slotIndex < 0 || slotIndex >= targetWordStr.value.length) return;

    const letter = targetWordStr.value[slotIndex];
    spawnBubble(letter, true, slotIndex);
};

// Spawn Falling Items (Letter or Power-up Bubble)
const spawnBubble = (forcedLetter = null, isTarget = false, targetSlotIndex = null) => {
    if (!canvasRef.value) return;
    const canvas = canvasRef.value;
    const width = parseFloat(canvas.style.width) || canvas.width;
    const radius = Math.max(20, Math.min(28, width / 14));
    const x = radius + 6 + Math.random() * Math.max(10, width - radius * 2 - 12);
    const y = -radius - 10;

    // 12% Chance to spawn a special Power-up item if not forced
    const powerupChance = Math.random();
    if (!forcedLetter && powerupChance < 0.13) {
        const types = ['freeze', 'shield', 'multiplier', 'bomb'];
        if (activeConfig.value.mode === 'time') types.push('time');
        const powerType = types[Math.floor(Math.random() * types.length)];

        let icon = '❄';
        let borderColor = '#38bdf8';
        let bgColor = 'rgba(14, 165, 233, 0.4)';

        if (powerType === 'shield') {
            icon = '🛡';
            borderColor = '#fbbf24';
            bgColor = 'rgba(245, 158, 11, 0.4)';
        } else if (powerType === 'multiplier') {
            icon = '✨';
            borderColor = '#f472b6';
            bgColor = 'rgba(236, 72, 153, 0.4)';
        } else if (powerType === 'bomb') {
            icon = '💣';
            borderColor = '#ef4444';
            bgColor = 'rgba(239, 68, 68, 0.4)';
        } else if (powerType === 'time') {
            icon = '⏱';
            borderColor = '#34d399';
            bgColor = 'rgba(16, 185, 129, 0.4)';
        }

        bubbles.push({
            type: 'powerup',
            powerType,
            icon,
            x,
            y,
            radius: radius * 1.1,
            speed: 1.0 * activeConfig.value.speedMultiplier,
            color: { bg: bgColor, border: borderColor, text: '#ffffff' },
            wobble: Math.random() * Math.PI * 2,
            wobbleSpeed: 0.04,
        });
        return;
    }

    // Spawn Normal Letter or Target Letter
    let letter = forcedLetter;
    if (!letter) {
        const eligibleSlot = getNextEligibleTargetSlot();
        if (eligibleSlot !== null && Math.random() < 0.60) {
            letter = targetWordStr.value[eligibleSlot];
            isTarget = true;
            targetSlotIndex = eligibleSlot;
        } else {
            const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            letter = alphabet[Math.floor(Math.random() * alphabet.length)];
            isTarget = false;
            targetSlotIndex = null;
        }
    } else if (isTarget && targetSlotIndex === null && targetWordStr.value) {
        for (let i = currentLetterIndex.value; i < targetWordStr.value.length; i++) {
            if (targetWordStr.value[i] === letter && !isTargetSlotOnCanvas(i)) {
                targetSlotIndex = i;
                break;
            }
        }
        if (targetSlotIndex === null) {
            targetSlotIndex = currentLetterIndex.value;
        }
    }

    const colors = [
        { bg: 'rgba(99, 102, 241, 0.35)', border: '#818cf8', text: '#ffffff' },
        { bg: 'rgba(168, 85, 247, 0.35)', border: '#c084fc', text: '#ffffff' },
        { bg: 'rgba(14, 165, 233, 0.35)', border: '#38bdf8', text: '#ffffff' },
        { bg: 'rgba(236, 72, 153, 0.35)', border: '#f472b6', text: '#ffffff' },
    ];
    const color = colors[Math.floor(Math.random() * colors.length)];

    const baseSpeed = (1.0 + Math.min(1.6, (60 - timeLeft.value) * 0.02)) * activeConfig.value.speedMultiplier;
    const speed = baseSpeed + (Math.random() * 0.5);

    bubbles.push({
        type: 'letter',
        x,
        y,
        radius,
        letter,
        isTarget,
        targetSlotIndex: isTarget ? targetSlotIndex : null,
        targetWordId: isTarget && currentWord.value ? currentWord.value.id : null,
        speed,
        color,
        wobble: Math.random() * Math.PI * 2,
        wobbleSpeed: 0.03 + Math.random() * 0.03,
    });
};

// Create Particle Burst
const createExplosion = (x, y, color = '#818cf8', count = 16) => {
    for (let i = 0; i < count; i++) {
        const angle = Math.random() * Math.PI * 2;
        const speed = 1.5 + Math.random() * 4.5;
        particles.push({
            x,
            y,
            vx: Math.cos(angle) * speed,
            vy: Math.sin(angle) * speed,
            radius: 2 + Math.random() * 3,
            color,
            alpha: 1,
            decay: 0.02 + Math.random() * 0.03,
        });
    }
};

// Create Floating Score Popup
const createFloatingText = (text, x, y, color = '#34d399') => {
    floatingTexts.push({
        text,
        x,
        y,
        vy: -1.5,
        alpha: 1,
        color,
    });
};

// Activate Power-Up
const triggerPowerup = (hitBubble) => {
    const { powerType, x, y } = hitBubble;
    createExplosion(x, y, hitBubble.color.border, 24);
    playPowerupSound();

    if (powerType === 'freeze') {
        isFreezeActive.value = true;
        freezeTimeRemaining.value = 4;
        playFreezeSound();
        createFloatingText('❄️ FREEZE! (-50% Speed)', x, y, '#38bdf8');
        // Instantly drop current target letter if not already on screen
        if (!isTargetSlotOnCanvas(currentLetterIndex.value) && nextTargetLetter.value) {
            spawnTargetBubble(currentLetterIndex.value);
        }
    } else if (powerType === 'shield') {
        shieldCount.value = Math.min(3, shieldCount.value + 1);
        createFloatingText(`🛡️ SHIELD +1 (${shieldCount.value})`, x, y, '#fbbf24');
    } else if (powerType === 'multiplier') {
        isDoubleScoreActive.value = true;
        doubleScoreTimeRemaining.value = 8;
        createFloatingText('✨ DOUBLE SCORE x2 (8s)!', x, y, '#f472b6');
    } else if (powerType === 'bomb') {
        playBombSound();
        screenShake = 14;
        createFloatingText('💣 SMART BOMB BLAST!', x, y, '#ef4444');
        // Clear all distractor bubbles, keeping active target bubbles safe
        for (let i = bubbles.length - 1; i >= 0; i--) {
            const b = bubbles[i];
            if (b.type === 'letter' && (!b.isTarget || b.targetWordId !== currentWord.value?.id)) {
                createExplosion(b.x, b.y, '#ef4444', 8);
                bubbles.splice(i, 1);
            }
        }
    } else if (powerType === 'time') {
        timeLeft.value += 5;
        createFloatingText('⏱️ +5 SECONDS!', x, y, '#34d399');
    }
};

// Handle Successful Letter Hit
const handleCorrectHit = (hitBubble) => {
    totalShots.value++;
    correctShots.value++;
    combo.value++;
    if (combo.value > maxCombo.value) maxCombo.value = combo.value;

    const baseLetterScore = 100;
    const earnedPoints = Math.round(baseLetterScore * comboMultiplier.value);
    score.value += earnedPoints;

    createExplosion(hitBubble.x, hitBubble.y, '#34d399', 20);
    createFloatingText(`+${earnedPoints}`, hitBubble.x, hitBubble.y, '#34d399');

    if (combo.value === 5 || combo.value === 10 || combo.value === 15) {
        playStreakMilestoneSound(combo.value);
    } else {
        playCorrectSound();
    }

    currentLetterIndex.value++;

    if (currentLetterIndex.value >= targetWordStr.value.length) {
        handleWordCompleted();
    }
};

// CEFR Score Multiplier Helper
const getCefrMultiplier = (cefr) => {
    switch ((cefr || '').toUpperCase()) {
        case 'C1': return 2.2;
        case 'B2': return 1.8;
        case 'B1': return 1.5;
        case 'A2': return 1.2;
        default: return 1.0;
    }
};

// Handle Word Complete
const handleWordCompleted = () => {
    const cefrMultiplier = getCefrMultiplier(currentWord.value?.cefr);
    const wordBonus = Math.round(500 * cefrMultiplier * comboMultiplier.value);
    score.value += wordBonus;

    if (currentWord.value) {
        completedWords.value.push({
            id: currentWord.value.id,
            word: currentWord.value.word,
            meaning: currentWord.value.meaning,
            cefr: currentWord.value.cefr,
            pos: currentWord.value.pos,
        });
        if (currentWord.value.id) {
            playedWordIds.value.add(currentWord.value.id);
        }
    }

    if (canvasRef.value) {
        const { width: w, height: h } = getLogicalDimensions();
        const cx = w / 2;
        const cy = h / 3;
        createExplosion(cx, cy, '#fbbf24', 36);
        const cefrBadge = currentWord.value?.cefr ? ` (${currentWord.value.cefr})` : '';
        createFloatingText(`WORD BONUS +${wordBonus}!${cefrBadge} 🔥`, cx, cy, '#fbbf24');
    }

    playWordCompleteSound();

    // Speech Audio for English word pronunciation
    if (!isAudioMuted.value && 'speechSynthesis' in window && currentWord.value) {
        try {
            const utterance = new SpeechSynthesisUtterance(currentWord.value.word);
            utterance.lang = 'en-US';
            utterance.rate = 1.0;
            window.speechSynthesis.speak(utterance);
        } catch (e) {}
    }

    // Untag leftover target bubbles so they transition to neutral distractor bubbles for the next word
    for (const b of bubbles) {
        if (b.isTarget) {
            b.isTarget = false;
            b.targetSlotIndex = null;
            b.targetWordId = null;
        }
    }

    currentWordIndex.value++;
    currentLetterIndex.value = 0;
    checkPrefetchNextWords();
};

// Handle Miss / Wrong Letter
const handleMiss = (hitBubble = null) => {
    totalShots.value++;

    // Check Shield Protection
    if (shieldCount.value > 0) {
        shieldCount.value--;
        const { width: w, height: h } = getLogicalDimensions();
        const px = hitBubble ? hitBubble.x : w / 2;
        const py = hitBubble ? hitBubble.y : h / 2;
        createExplosion(px, py, '#fbbf24', 18);
        createFloatingText('🛡️ SHIELD PROTECTED!', px, py, '#fbbf24');
        playShieldDeflectSound();
        return;
    }

    combo.value = 0;
    screenShake = 12;
    playMissSound();

    if (hitBubble) {
        createExplosion(hitBubble.x, hitBubble.y, '#f87171', 14);
        createFloatingText('MISS!', hitBubble.x, hitBubble.y, '#f87171');
    } else if (canvasRef.value) {
        const { width: w, height: h } = getLogicalDimensions();
        createFloatingText('COMBO RESET!', w / 2, h / 2, '#f87171');
    }

    // Handle Survival Mode Life Deduction
    if (activeConfig.value.mode === 'survival') {
        lives.value--;
        if (lives.value <= 0) {
            endGame();
        }
    }
};

// Process Letter or Power-up Input
const shootLetter = (letterChar, sourceBubble = null) => {
    if (gameState.value !== 'playing') return;

    if (sourceBubble && sourceBubble.type === 'powerup') {
        const idx = bubbles.indexOf(sourceBubble);
        if (idx !== -1) bubbles.splice(idx, 1);
        triggerPowerup(sourceBubble);
        return;
    }

    const charUpper = letterChar.toUpperCase();

    if (charUpper === nextTargetLetter.value) {
        if (sourceBubble) {
            const idx = bubbles.indexOf(sourceBubble);
            if (idx !== -1) bubbles.splice(idx, 1);
            handleCorrectHit(sourceBubble);
        } else {
            const matchingBubbles = bubbles.filter(b => b.type === 'letter' && b.letter === charUpper);
            if (matchingBubbles.length > 0) {
                // Utamakan bubble target untuk slot yang sedang aktif, atau yang posisinya paling bawah
                matchingBubbles.sort((a, b) => {
                    const aIsCurrent = (a.isTarget && a.targetSlotIndex === currentLetterIndex.value) ? 1 : 0;
                    const bIsCurrent = (b.isTarget && b.targetSlotIndex === currentLetterIndex.value) ? 1 : 0;
                    if (aIsCurrent !== bIsCurrent) return bIsCurrent - aIsCurrent;
                    return b.y - a.y;
                });
                const targetB = matchingBubbles[0];
                const idx = bubbles.indexOf(targetB);
                if (idx !== -1) bubbles.splice(idx, 1);
                handleCorrectHit(targetB);
            } else {
                const { width: w, height: h } = getLogicalDimensions();
                const fakePos = {
                    x: w / 2,
                    y: h / 2,
                };
                handleCorrectHit(fakePos);
            }
        }
    } else {
        if (sourceBubble) {
            const idx = bubbles.indexOf(sourceBubble);
            if (idx !== -1) bubbles.splice(idx, 1);
            handleMiss(sourceBubble);
        } else {
            handleMiss(null);
        }
    }
};

// Canvas Pointer Click / Tap Handler
const handleCanvasPointer = (event) => {
    if (gameState.value !== 'playing') return;
    const canvas = canvasRef.value;
    if (!canvas) return;

    if (event.cancelable) {
        event.preventDefault();
    }

    const rect = canvas.getBoundingClientRect();
    const clientX = event.clientX ?? (event.touches && event.touches[0]?.clientX);
    const clientY = event.clientY ?? (event.touches && event.touches[0]?.clientY);
    if (clientX === undefined || clientY === undefined) return;

    // Direct CSS pixel coordinate within canvas
    const clickX = clientX - rect.left;
    const clickY = clientY - rect.top;

    for (let i = bubbles.length - 1; i >= 0; i--) {
        const b = bubbles[i];
        const currentX = b.x + Math.sin(b.wobble) * 4;
        const dist = Math.hypot(currentX - clickX, b.y - clickY);
        // Minimum 30px touch hit radius for comfortable mobile tapping
        const hitRadius = Math.max(b.radius * 1.35, 30);
        if (dist <= hitRadius) {
            if (b.type === 'powerup') {
                shootLetter('', b);
            } else {
                shootLetter(b.letter, b);
            }
            return;
        }
    }
};

// Spacebar Powerup Action
const triggerSpacePowerup = () => {
    const powerupBubbles = bubbles.filter(b => b.type === 'powerup');
    if (powerupBubbles.length > 0) {
        // Urutkan dari yang paling bawah (y terbesar)
        powerupBubbles.sort((a, b) => b.y - a.y);
        const targetPowerup = powerupBubbles[0];
        const idx = bubbles.indexOf(targetPowerup);
        if (idx !== -1) bubbles.splice(idx, 1);
        triggerPowerup(targetPowerup);
    }
};

// Keyboard Handler
const handleKeyDown = (event) => {
    if (gameState.value !== 'playing') return;

    // Jika sedang countdown, spasi atau enter langsung lewati countdown
    if (isCountingDown.value) {
        if (event.key === ' ' || event.code === 'Space' || event.key === 'Enter') {
            event.preventDefault();
            skipCountdown();
            return;
        }
    }

    // Abaikan jika fokus di form input lain di luar game
    if (event.target && event.target !== mobileInputRef.value && (event.target.tagName === 'INPUT' || event.target.tagName === 'TEXTAREA')) {
        return;
    }

    // Spacebar untuk mengklaim Power-up terdekat (paling bawah di arena)
    if (event.code === 'Space' || event.key === ' ') {
        event.preventDefault();
        triggerSpacePowerup();
        return;
    }

    if ((event.key >= 'a' && event.key <= 'z') || (event.key >= 'A' && event.key <= 'Z')) {
        // Jika mobileInputRef sedang fokus, handleMobileInput yang memproses agar tidak dobel
        if (event.target === mobileInputRef.value) {
            return;
        }
        shootLetter(event.key);
    }
};

// Game Over & API Submission
const endGame = async () => {
    if (mobileInputRef.value) {
        mobileInputRef.value.blur();
    }
    if (document.activeElement && typeof document.activeElement.blur === 'function') {
        document.activeElement.blur();
    }
    isKeyboardEnabled.value = false;
    gameState.value = 'gameover';
    clearInterval(timerInterval);
    clearInterval(powerupInterval);
    if (animationFrameId) cancelAnimationFrame(animationFrameId);

    isSubmitting.value = true;
    try {
        const playedDuration = activeConfig.value.mode === 'survival'
            ? 60
            : (activeConfig.value.duration - timeLeft.value || activeConfig.value.duration || 60);

        const payload = {
            score: score.value,
            correct_count: completedWords.value.length,
            total_questions: currentWordIndex.value + 1,
            accuracy: accuracy.value,
            max_combo: maxCombo.value,
            duration_seconds: playedDuration > 0 ? playedDuration : 60,
            completed_words: completedWords.value.map(w => ({
                word: w.word,
                cefr: w.cefr,
            })),
        };

        const res = await axios.post(route('games.spell-blaster.complete'), payload);
        if (res.data && res.data.success) {
            xpEarned.value = res.data.xp_earned;
            isNewRecord.value = res.data.is_new_high_score;
            if (isNewRecord.value) {
                playVictoryFanfare();
            } else if (activeConfig.value.mode === 'survival' && lives.value <= 0) {
                playDefeatSound();
            } else {
                playCompletionChime();
            }
        }
    } catch (err) {
        console.error('Failed to submit game session:', err);
        if (activeConfig.value.mode === 'survival' && lives.value <= 0) {
            playDefeatSound();
        } else {
            playCompletionChime();
        }
    } finally {
        isSubmitting.value = false;
    }
};

// Canvas Resize & Animation Loop
const resizeCanvas = () => {
    const canvas = canvasRef.value;
    if (!canvas) return;
    const parent = canvas.parentElement;
    if (!parent) return;

    const dpr = window.devicePixelRatio || 1;
    const width = parent.clientWidth;
    const height = parent.clientHeight || Math.min(560, Math.max(360, window.innerHeight * 0.55));

    if (width === 0 || height === 0) return;

    canvas.width = Math.round(width * dpr);
    canvas.height = Math.round(height * dpr);
    canvas.style.width = `${width}px`;
    canvas.style.height = `${height}px`;

    const ctx = canvas.getContext('2d');
    ctx.resetTransform();
    ctx.scale(dpr, dpr);
};

const startLoops = () => {
    // Timer Loop
    clearInterval(timerInterval);
    timerInterval = setInterval(() => {
        if (gameState.value === 'playing') {
            if (activeConfig.value.mode === 'time') {
                timeLeft.value--;
                if (timeLeft.value <= 10 && timeLeft.value > 0) {
                    playHurryUpTick();
                }
                if (timeLeft.value <= 0) {
                    endGame();
                }
            }
        }
    }, 1000);

    // Power-up Tick Loop
    clearInterval(powerupInterval);
    powerupInterval = setInterval(() => {
        if (gameState.value === 'playing') {
            if (isFreezeActive.value) {
                freezeTimeRemaining.value--;
                if (freezeTimeRemaining.value <= 0) isFreezeActive.value = false;
            }
            if (isDoubleScoreActive.value) {
                doubleScoreTimeRemaining.value--;
                if (doubleScoreTimeRemaining.value <= 0) isDoubleScoreActive.value = false;
            }
        }
    }, 1000);

    // Canvas Render Loop
    let lastTime = performance.now();
    const render = (now) => {
        const dt = (now - lastTime) / 1000;
        lastTime = now;

        updateAndDraw(now);

        if (gameState.value === 'playing') {
            animationFrameId = requestAnimationFrame(render);
        }
    };
    animationFrameId = requestAnimationFrame(render);
};

const updateAndDraw = (now) => {
    const canvas = canvasRef.value;
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const width = parseFloat(canvas.style.width) || canvas.width;
    const height = parseFloat(canvas.style.height) || canvas.height;

    // Screen Shake
    let offsetX = 0;
    let offsetY = 0;
    if (screenShake > 0) {
        offsetX = (Math.random() - 0.5) * screenShake;
        offsetY = (Math.random() - 0.5) * screenShake;
        screenShake *= 0.88;
        if (screenShake < 0.5) screenShake = 0;
    }

    ctx.save();
    ctx.translate(offsetX, offsetY);

    // Clear Canvas with subtle dark grid
    ctx.fillStyle = isFreezeActive.value ? '#051329' : '#090d16';
    ctx.fillRect(0, 0, width, height);

    // Subtle background grid lines
    ctx.strokeStyle = isFreezeActive.value ? 'rgba(56, 189, 248, 0.25)' : 'rgba(30, 41, 59, 0.4)';
    ctx.lineWidth = 1;
    const gridSize = 40;
    for (let x = 0; x < width; x += gridSize) {
        ctx.beginPath();
        ctx.moveTo(x, 0);
        ctx.lineTo(x, height);
        ctx.stroke();
    }
    for (let y = 0; y < height; y += gridSize) {
        ctx.beginPath();
        ctx.moveTo(0, y);
        ctx.lineTo(width, y);
        ctx.stroke();
    }

    // Freeze Aura Border if active
    if (isFreezeActive.value) {
        ctx.save();
        ctx.strokeStyle = 'rgba(56, 189, 248, 0.6)';
        ctx.lineWidth = 6;
        ctx.strokeRect(0, 0, width, height);
        ctx.restore();
    }

    // Spawn New Bubbles (Continuous flow even during freeze)
    const baseSpawnRate = Math.max(450, 850 - (60 - timeLeft.value) * 6);
    const spawnInterval = baseSpawnRate * (activeConfig.value.speedMultiplier ? (1 / Math.max(0.5, activeConfig.value.speedMultiplier)) : 1);
    if (now - lastSpawnTime > spawnInterval) {
        spawnBubble();
        // Pastikan huruf target aktif (currentLetterIndex) selalu ada di canvas agar pemain tidak buntu
        if (!isTargetSlotOnCanvas(currentLetterIndex.value) && nextTargetLetter.value) {
            spawnTargetBubble(currentLetterIndex.value);
        }
        lastSpawnTime = now;
    }

    // Update & Draw Bubbles (50% speed during freeze)
    for (let i = bubbles.length - 1; i >= 0; i--) {
        const b = bubbles[i];
        const actualSpeed = isFreezeActive.value ? b.speed * 0.5 : b.speed;
        b.y += actualSpeed;
        b.wobble += b.wobbleSpeed;
        const drawX = b.x + Math.sin(b.wobble) * 4;

        ctx.save();
        ctx.beginPath();
        ctx.arc(drawX, b.y, b.radius, 0, Math.PI * 2);

        if (b.type === 'powerup') {
            // Power-up Bubble Styling
            ctx.shadowColor = b.color.border;
            ctx.shadowBlur = 14;
            ctx.fillStyle = b.color.bg;
            ctx.fill();
            ctx.lineWidth = 2.5;
            ctx.strokeStyle = b.color.border;
            ctx.stroke();

            // Draw Icon (Dead-Center with cross-browser emoji & Safari metric calibration)
            ctx.shadowBlur = 0;
            const iconFontSize = Math.round(b.radius * 1.08);
            ctx.font = `${iconFontSize}px "Apple Color Emoji", "Segoe UI Emoji", "Noto Color Emoji", sans-serif`;
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';

            // Safari/WebKit renders Apple Color Emoji significantly lower than Latin textBaseline middle;
            // apply a calibrated -14% radius vertical offset to achieve true visual dead-center.
            const cleanIcon = (b.icon || '').replace(/\uFE0F/g, '');
            const yOffset = isWebKit ? -Math.round(b.radius * 0.14) : 0;
            ctx.fillText(cleanIcon, Math.round(drawX), Math.round(b.y + yOffset));
        } else {
            // Normal Letter Bubble Styling
            ctx.shadowColor = b.color.border;
            ctx.shadowBlur = 8;
            ctx.fillStyle = b.color.bg;
            ctx.fill();
            ctx.lineWidth = 1.5;
            ctx.strokeStyle = b.color.border;
            ctx.stroke();

            // Draw Letter Text
            ctx.fillStyle = '#ffffff';
            ctx.font = `bold ${Math.round(b.radius * 0.95)}px ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto`;
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(b.letter, drawX, b.y);
        }
        ctx.restore();

        // Remove if off-screen bottom
        if (b.y - b.radius > height) {
            bubbles.splice(i, 1);
        }
    }

    // Update & Draw Particles
    for (let i = particles.length - 1; i >= 0; i--) {
        const p = particles[i];
        p.x += p.vx;
        p.y += p.vy;
        p.alpha -= p.decay;

        if (p.alpha <= 0) {
            particles.splice(i, 1);
            continue;
        }

        ctx.save();
        ctx.globalAlpha = p.alpha;
        ctx.fillStyle = p.color;
        ctx.shadowColor = p.color;
        ctx.shadowBlur = 6;
        ctx.beginPath();
        ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();
    }

    // Update & Draw Floating Texts
    for (let i = floatingTexts.length - 1; i >= 0; i--) {
        const ft = floatingTexts[i];
        ft.y += ft.vy;
        ft.alpha -= 0.02;

        if (ft.alpha <= 0) {
            floatingTexts.splice(i, 1);
            continue;
        }

        ctx.save();
        ctx.globalAlpha = ft.alpha;
        ctx.fillStyle = ft.color;
        ctx.shadowColor = ft.color;
        ctx.shadowBlur = 8;
        ctx.font = 'bold 15px ui-sans-serif, system-ui, sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText(ft.text, ft.x, ft.y);
        ctx.restore();
    }

    ctx.restore();
};

onMounted(() => {
    window.addEventListener('keydown', handleKeyDown);
    window.addEventListener('resize', resizeCanvas);
});

onUnmounted(() => {
    if (countdownInterval) clearInterval(countdownInterval);
    if (mobileInputRef.value) {
        mobileInputRef.value.blur();
    }
    if (document.activeElement && typeof document.activeElement.blur === 'function') {
        document.activeElement.blur();
    }
    window.removeEventListener('keydown', handleKeyDown);
    window.removeEventListener('resize', resizeCanvas);
    clearInterval(timerInterval);
    clearInterval(powerupInterval);
    if (animationFrameId) cancelAnimationFrame(animationFrameId);
    if (audioCtx) {
        try { audioCtx.close(); } catch (e) {}
    }
});
</script>

<template>
    <Head title="Spell Blaster — Game Kosakata">
        <meta head-key="description" name="description" content="Uji kecepatan dan ketangkasan mengeja kosakata bahasa Inggris dengan meletuskan balon huruf. Kumpulkan power-up, raih combo tertinggi, dan menangkan XP!" />
        <meta head-key="og:title" property="og:title" content="Spell Blaster — Game Kosakata — VOCAB" />
        <meta head-key="og:description" property="og:description" content="Uji kecepatan dan ketangkasan mengeja kosakata bahasa Inggris dengan meletuskan balon huruf. Kumpulkan power-up, raih combo tertinggi, dan menangkan XP!" />
    </Head>

    <AuthenticatedLayout :hide-navigation="gameState === 'playing'">
        <div :class="gameState === 'playing' ? 'h-full max-h-[100dvh] flex flex-col p-1.5 sm:p-4 max-w-4xl mx-auto w-full overflow-hidden' : 'max-w-5xl mx-auto space-y-4 sm:space-y-6 pb-12'">
            <!-- 1. Lobby & Preset Selector Screen -->
            <div
                v-if="gameState === 'ready'"
                class="relative overflow-hidden rounded-2xl sm:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950/80 to-slate-900 border border-indigo-500/30 p-4 sm:p-8 md:p-10 shadow-2xl shadow-indigo-950/50 space-y-4 sm:space-y-6 text-center"
            >
                <div class="flex items-center justify-between max-w-4xl mx-auto">
                    <div class="inline-flex items-center space-x-1.5 sm:space-x-2 px-3 py-1 rounded-full bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 text-[11px] sm:text-xs font-bold uppercase tracking-wider">
                        <span>⚡ Speed Challenge</span>
                        <span>•</span>
                        <span>Spell Blaster Engine</span>
                    </div>

                    <!-- Master Audio Mute Toggle in Lobby -->
                    <button
                        type="button"
                        @click="toggleAudioMute"
                        :title="isAudioMuted ? 'Nyalakan Audio (Unmute)' : 'Matikan Audio (Mute)'"
                        class="px-3 py-1 rounded-full border transition-all text-xs font-bold cursor-pointer flex items-center space-x-1.5 shadow-sm"
                        :class="isAudioMuted
                            ? 'bg-rose-500/20 border-rose-500/40 text-rose-300 hover:bg-rose-500/30'
                            : 'bg-slate-800/90 hover:bg-slate-700 border-slate-700 text-slate-300 hover:text-white'"
                    >
                        <span>{{ isAudioMuted ? '🔇' : '🔊' }}</span>
                        <span class="text-[11px]">{{ isAudioMuted ? 'Muted' : 'Audio On' }}</span>
                    </button>
                </div>

                <div class="max-w-2xl mx-auto space-y-1.5 sm:space-y-2">
                    <h1 class="text-2xl sm:text-4xl md:text-5xl font-black text-white tracking-tight">
                        Spell <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 via-purple-300 to-pink-400">Blaster</span> 🚀
                    </h1>
                    <p class="text-slate-300 text-xs sm:text-sm md:text-base leading-relaxed px-1">
                        Tembak huruf yang jatuh secara berurutan untuk menyusun kata Oxford. Rebut power-ups spesial dan kumpulkan kombo multiplier tertinggi!
                    </p>
                </div>

                <!-- Presets Grid (2x2 Grid on Mobile for 4 Presets + 1 Full-width Custom Game Card) -->
                <div class="space-y-2 max-w-4xl mx-auto text-left">
                    <div class="flex items-center justify-between px-1">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Pilih Mode Permainan:</span>
                        <span class="hidden sm:inline text-[11px] text-slate-500 font-medium">Klik card untuk memilih mode atau sesuaikan konfigurasi</span>
                    </div>

                    <!-- 2 Columns on Mobile & Tablet (2x2 grid + 1 full-width card), 5 on Desktop -->
                    <div class="grid grid-cols-2 lg:grid-cols-5 gap-2 sm:gap-2.5">
                        <!-- 4 Preset Cards (Forms 2x2 Grid on Mobile) -->
                        <div
                            v-for="p in presets"
                            :key="p.id"
                            @click="applyPreset(p)"
                            class="p-2.5 sm:p-3.5 rounded-xl sm:rounded-2xl border transition-all cursor-pointer flex flex-col justify-between"
                            :class="selectedPresetId === p.id
                                ? 'bg-indigo-950/80 border-indigo-500 shadow-lg shadow-indigo-600/30 ring-1 ring-indigo-400/40 scale-[1.01]'
                                : 'bg-slate-900/60 border-slate-800 hover:border-slate-700'"
                        >
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-xl sm:text-2xl">{{ p.icon }}</span>
                                    <span
                                        v-if="selectedPresetId === p.id"
                                        class="inline-flex items-center justify-center w-4 h-4 sm:w-5 sm:h-5 rounded-full bg-indigo-500/20 border border-indigo-400/40 text-indigo-300 text-[10px] font-black"
                                    >
                                        ✓
                                    </span>
                                </div>
                                <div>
                                    <h4 class="font-bold text-white text-xs sm:text-sm leading-tight">{{ p.name }}</h4>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        <span
                                            class="inline-block px-1.5 py-0.5 rounded text-[9px] sm:text-[10px] font-semibold border"
                                            :class="p.badgeColor"
                                        >
                                            {{ p.badge || p.desc.split(' · ')[0] }}
                                        </span>
                                    </div>
                                </div>
                                <p class="text-[10px] sm:text-[11px] text-slate-400 leading-snug line-clamp-2">
                                    {{ p.desc }}
                                </p>
                            </div>
                            <div
                                class="mt-2.5 pt-1.5 sm:pt-2 border-t border-slate-800/80 text-[10px] sm:text-[11px] font-semibold flex items-center justify-between"
                                :class="selectedPresetId === p.id ? 'text-indigo-400' : 'text-slate-500'"
                            >
                                <span>{{ selectedPresetId === p.id ? 'Mode Aktif' : 'Pilih Mode' }}</span>
                                <span v-if="selectedPresetId === p.id" class="text-xs">➔</span>
                            </div>
                        </div>

                        <!-- 5th Card: Custom Game Card (Spans 2 columns on Mobile, 1 column on Desktop) -->
                        <div
                            @click="selectCustomMode(false)"
                            class="col-span-2 lg:col-span-1 p-2.5 sm:p-3.5 rounded-xl sm:rounded-2xl border transition-all cursor-pointer flex flex-col justify-between group"
                            :class="selectedPresetId === 'custom'
                                ? 'bg-indigo-950/80 border-indigo-500 shadow-lg shadow-indigo-600/30 ring-1 ring-indigo-400/40 scale-[1.01]'
                                : 'bg-slate-900/60 border-slate-800 hover:border-slate-700'"
                        >
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-xl sm:text-2xl">🛠️</span>
                                    <span
                                        v-if="selectedPresetId === 'custom'"
                                        class="inline-flex items-center justify-center w-4 h-4 sm:w-5 sm:h-5 rounded-full bg-indigo-500/20 border border-indigo-400/40 text-indigo-300 text-[10px] font-black"
                                    >
                                        ✓
                                    </span>
                                </div>
                                <div>
                                    <h4 class="font-bold text-white text-xs sm:text-sm leading-tight">Custom Game</h4>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        <span class="inline-block px-1.5 py-0.5 rounded text-[9px] sm:text-[10px] font-semibold border bg-purple-500/20 text-purple-300 border-purple-500/30">
                                            {{ customBadge }}
                                        </span>
                                    </div>
                                </div>
                                <p class="text-[10px] sm:text-[11px] text-slate-400 leading-snug line-clamp-2">
                                    {{ customDesc }}
                                </p>
                            </div>
                            <div
                                class="mt-2.5 pt-1.5 sm:pt-2 border-t border-slate-800/80 text-[10px] sm:text-[11px] font-semibold flex items-center justify-between"
                                :class="selectedPresetId === 'custom' ? 'text-indigo-400' : 'text-slate-500'"
                            >
                                <span>{{ selectedPresetId === 'custom' ? 'Mode Aktif' : 'Pilih Kustom' }}</span>
                                <button
                                    type="button"
                                    @click.stop="isCustomModalOpen = true"
                                    class="inline-flex items-center space-x-1 px-1.5 py-0.5 rounded-md bg-indigo-500/20 hover:bg-indigo-500/40 text-indigo-300 hover:text-white border border-indigo-500/30 text-[10px] font-bold transition-colors cursor-pointer"
                                    title="Ubah Konfigurasi Kustom"
                                >
                                    <span>⚙️</span>
                                    <span>Atur</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Special Power-ups Legend (Responsive Grid on Mobile) -->
                <div class="max-w-4xl mx-auto p-3 sm:p-4 rounded-xl sm:rounded-2xl bg-slate-950/60 border border-slate-800/80 text-left space-y-2">
                    <span class="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider">🌟 Special Power-Ups yang Muncul di Arena:</span>
                    <div class="grid grid-cols-3 sm:grid-cols-5 gap-1.5 sm:gap-2 text-[11px] sm:text-xs">
                        <div class="flex items-center space-x-1.5 p-1.5 rounded-lg bg-slate-900/60 border border-slate-800/60 text-slate-300">
                            <span class="text-sm sm:text-base">❄️</span>
                            <span class="text-[10px] sm:text-[11px]"><strong>Freeze</strong> (4s)</span>
                        </div>
                        <div class="flex items-center space-x-1.5 p-1.5 rounded-lg bg-slate-900/60 border border-slate-800/60 text-slate-300">
                            <span class="text-sm sm:text-base">🛡️</span>
                            <span class="text-[10px] sm:text-[11px]"><strong>Shield</strong> (Aman)</span>
                        </div>
                        <div class="flex items-center space-x-1.5 p-1.5 rounded-lg bg-slate-900/60 border border-slate-800/60 text-slate-300">
                            <span class="text-sm sm:text-base">✨</span>
                            <span class="text-[10px] sm:text-[11px]"><strong>x2 Score</strong> (8s)</span>
                        </div>
                        <div class="flex items-center space-x-1.5 p-1.5 rounded-lg bg-slate-900/60 border border-slate-800/60 text-slate-300">
                            <span class="text-sm sm:text-base">💣</span>
                            <span class="text-[10px] sm:text-[11px]"><strong>Bomb</strong> (Clear)</span>
                        </div>
                        <div class="col-span-2 sm:col-span-1 flex items-center justify-center sm:justify-start space-x-1.5 p-1.5 rounded-lg bg-slate-900/60 border border-slate-800/60 text-slate-300">
                            <span class="text-sm sm:text-base">⏱️</span>
                            <span class="text-[10px] sm:text-[11px]"><strong>+5s</strong> (Ekstra Waktu)</span>
                        </div>
                    </div>
                    <div class="pt-1.5 border-t border-slate-800/80 text-[10px] sm:text-[11px] text-indigo-300 font-medium flex items-center justify-center space-x-1.5 text-center">
                        <span>💡 <strong>Tip:</strong> Di keyboard tekan <kbd class="px-1.5 py-0.5 rounded bg-slate-800 border border-slate-700 font-mono text-amber-300 font-bold text-[10px]">SPASI</kbd> atau tap langsung di HP untuk merebut Power-Up!</span>
                    </div>
                </div>

                <!-- Personal Best Badge & Stats Preview (Grid 2 on mobile) -->
                <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center sm:justify-center sm:gap-6 max-w-sm sm:max-w-none mx-auto">
                    <div class="px-3 py-2 sm:px-4 sm:py-2.5 rounded-xl sm:rounded-2xl bg-slate-950/70 border border-slate-800 text-center">
                        <div class="text-[10px] sm:text-xs text-slate-400 uppercase font-semibold">Rekor Pribadi</div>
                        <div class="text-lg sm:text-2xl font-black text-amber-400 mt-0.5">🏆 {{ personalBest.toLocaleString() }}</div>
                    </div>
                    <div class="px-3 py-2 sm:px-4 sm:py-2.5 rounded-xl sm:rounded-2xl bg-slate-950/70 border border-slate-800 text-center">
                        <div class="text-[10px] sm:text-xs text-slate-400 uppercase font-semibold">Mode Aktif</div>
                        <div class="text-xs sm:text-sm font-bold text-indigo-300 mt-1 truncate">{{ activeConfig.name }}</div>
                    </div>
                </div>

                <!-- Start Button & Back Link (Thumb-friendly CTA on Mobile) -->
                <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-2.5 sm:gap-3">
                    <button
                        type="button"
                        @click="startGame"
                        class="order-1 sm:order-2 w-full sm:w-auto px-8 py-3.5 rounded-xl sm:rounded-2xl bg-gradient-to-r from-indigo-600 via-purple-600 to-pink-600 hover:from-indigo-500 hover:to-pink-500 text-white font-extrabold text-sm sm:text-base shadow-xl shadow-indigo-600/40 hover:scale-105 active:scale-95 transition-all cursor-pointer"
                    >
                        START BLASTING 🚀
                    </button>
                    <Link
                        :href="route('dashboard')"
                        class="order-2 sm:order-1 w-full sm:w-auto px-5 py-3 rounded-xl sm:rounded-2xl bg-slate-800/90 hover:bg-slate-700 text-slate-300 font-semibold text-xs sm:text-sm transition-colors"
                    >
                        ← Kembali ke Dashboard
                    </Link>
                </div>
            </div>

            <!-- 2. Active Game Arena (Full dynamic viewport, no scrolling) -->
            <div v-else class="flex-1 flex flex-col min-h-0 gap-1.5 sm:gap-2.5 overflow-hidden">
                <!-- Top HUD Row (Timer / Lives, Score, Combo Multiplier & Exit) -->
                <div class="shrink-0 grid grid-cols-3 items-center gap-1.5 p-2 sm:p-3 rounded-xl sm:rounded-2xl bg-slate-900/90 border border-slate-800 backdrop-blur-md">
                    <!-- Left: Timer or Survival Lives -->
                    <div class="flex items-center space-x-1.5 sm:space-x-2">
                        <!-- Mode Time -->
                        <template v-if="activeConfig.mode === 'time'">
                            <div
                                class="w-9 h-9 sm:w-11 sm:h-11 rounded-lg sm:rounded-xl flex items-center justify-center font-black text-sm sm:text-base border transition-all shrink-0"
                                :class="timeLeft <= 10
                                    ? 'bg-rose-500/20 border-rose-500 text-rose-400 animate-pulse'
                                    : 'bg-indigo-500/10 border-indigo-500/30 text-indigo-300'"
                            >
                                {{ timeLeft }}s
                            </div>
                            <div class="hidden sm:block text-left">
                                <div class="text-[9px] uppercase font-bold text-slate-400">Waktu</div>
                                <div class="text-xs text-slate-200 font-medium">Sisa {{ timeLeft }}s</div>
                            </div>
                        </template>

                        <!-- Mode Survival (Dynamic Lives / HP up to 10) -->
                        <template v-else>
                            <div class="flex items-center space-x-1 bg-slate-950/60 border border-slate-800 px-2.5 py-1 rounded-lg sm:rounded-xl">
                                <div class="text-[9px] uppercase font-bold text-slate-400">HP:</div>
                                <div class="flex items-center space-x-1 text-xs sm:text-sm font-black text-rose-400">
                                    <span>❤️</span>
                                    <span>{{ lives }}/{{ maxLives }}</span>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Score Center -->
                    <div class="text-center">
                        <div class="text-[9px] uppercase font-bold text-slate-400 tracking-wider">Score</div>
                        <div class="text-lg sm:text-2xl font-black text-white tracking-tight">
                            {{ score.toLocaleString() }}
                        </div>
                    </div>

                    <!-- Combo Multiplier, Audio Mute & Exit -->
                    <div class="flex items-center justify-end space-x-1 sm:space-x-1.5">
                        <div
                            class="px-2 py-1 rounded-lg sm:rounded-xl border text-right transition-all"
                            :class="combo >= 3
                                ? 'bg-orange-500/20 border-orange-500/50 text-orange-300 shadow-md shadow-orange-500/20 scale-105'
                                : 'bg-slate-950/60 border-slate-800 text-slate-400'"
                        >
                            <div class="text-[8px] sm:text-[9px] uppercase font-bold">
                                {{ combo > 0 ? `🔥 x${combo}` : 'Streak' }}
                            </div>
                            <div class="text-[11px] sm:text-xs font-black text-amber-400">
                                {{ comboMultiplier }}x
                            </div>
                        </div>

                        <!-- Top HUD Master Mute Button -->
                        <button
                            type="button"
                            @click="toggleAudioMute"
                            class="h-8 w-8 rounded-lg sm:rounded-xl border transition-colors cursor-pointer flex items-center justify-center shrink-0 text-xs"
                            :class="isAudioMuted
                                ? 'bg-rose-500/20 border-rose-500/50 text-rose-300'
                                : 'bg-slate-800/80 hover:bg-slate-700 border-slate-700/60 text-slate-400 hover:text-white'"
                            :title="isAudioMuted ? 'Nyalakan Suara (Unmute)' : 'Matikan Suara (Mute)'"
                        >
                            {{ isAudioMuted ? '🔇' : '🔊' }}
                        </button>

                        <button
                            type="button"
                            @click="endGame"
                            class="h-8 w-8 rounded-lg sm:rounded-xl bg-slate-800/80 hover:bg-rose-500/20 hover:text-rose-400 text-slate-400 text-xs font-bold transition-colors cursor-pointer flex items-center justify-center shrink-0"
                            title="Selesai / Keluar"
                        >
                            ✕
                        </button>
                    </div>
                </div>

                <!-- Clue Header & Word Slots (Unified Compact Card) -->
                <div
                    v-if="currentWord"
                    class="shrink-0 px-3 py-2 sm:p-3 rounded-xl sm:rounded-2xl bg-gradient-to-r from-slate-900 via-indigo-950/50 to-slate-900 border border-indigo-500/30 text-center space-y-1 shadow-lg"
                >
                    <div class="flex items-center justify-center flex-wrap gap-1.5 sm:gap-2 text-center">
                        <!-- CEFR Level Badge -->
                        <span
                            class="px-2 py-0.5 rounded-full text-[10px] sm:text-xs font-black uppercase tracking-wider border shadow-sm"
                            :class="getCefrBadgeClass(currentWord.cefr)"
                        >
                            {{ currentWord.cefr }}
                        </span>

                        <!-- Part of Speech (POS) Badge -->
                        <span
                            v-if="currentWord.pos"
                            class="px-2 py-0.5 rounded-full text-[10px] sm:text-xs font-semibold capitalize border shadow-sm"
                            :class="getPosBadgeClass(currentWord.pos)"
                        >
                            {{ currentWord.pos }}
                        </span>

                        <!-- Phonetic IPA Badge -->
                        <span
                            v-if="currentWord.ipa"
                            class="px-2.5 py-0.5 rounded-full bg-slate-950/70 border border-slate-700/60 font-mono text-[10px] sm:text-xs text-indigo-300/90 shadow-sm"
                        >
                            {{ currentWord.ipa }}
                        </span>
                    </div>

                    <!-- Clue: Meaning / Definition based on config -->
                    <h2 class="text-sm sm:text-lg font-black text-white tracking-tight leading-tight line-clamp-1">
                        {{ activeConfig.clueType === 'definition' && currentWord.definition ? currentWord.definition : currentWord.meaning }}
                    </h2>

                    <!-- Word Slots Progress (e.g. [ A ] [ B ] [ ? ] [ _ ]) -->
                    <div class="flex items-center justify-center flex-wrap gap-1 sm:gap-2 pt-0.5 max-w-full">
                        <template v-for="(char, idx) in targetWordStr" :key="idx">
                            <div
                                class="w-6 h-7 sm:w-8 sm:h-10 md:w-9 md:h-11 rounded-md sm:rounded-lg flex items-center justify-center font-black text-xs sm:text-sm md:text-base transition-all duration-150 shrink-0"
                                :class="[
                                    idx < currentLetterIndex
                                        ? 'bg-emerald-500/25 border-2 border-emerald-400 text-emerald-300 shadow-md shadow-emerald-500/20'
                                        : idx === currentLetterIndex
                                            ? 'bg-indigo-600/30 border-2 border-sky-400 text-white animate-pulse shadow-lg shadow-sky-400/30 scale-105'
                                            : 'bg-slate-900/90 border border-slate-700/60 text-slate-500'
                                ]"
                            >
                                {{ idx < currentLetterIndex ? char : (idx === currentLetterIndex ? '?' : '_') }}
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Canvas Game Arena with Floating Power-Up HUD Overlay (Dynamic Flex Fill) -->
                <div class="flex-1 min-h-0 relative w-full rounded-xl sm:rounded-2xl overflow-hidden border border-slate-800 bg-slate-950 shadow-2xl touch-none select-none">
                    <!-- Countdown 3.. 2.. 1.. GO! Overlay -->
                    <div
                        v-if="isCountingDown"
                        @click="skipCountdown"
                        class="absolute inset-0 z-50 flex flex-col items-center justify-center bg-slate-950/90 backdrop-blur-md cursor-pointer select-none animate-fade-in"
                    >
                        <div class="transform transition-all duration-200 scale-125 flex flex-col items-center space-y-2">
                            <span
                                class="font-black text-6xl sm:text-8xl tracking-tight animate-bounce"
                                :class="countdownNumber === 0 ? 'text-emerald-400' : 'text-amber-400'"
                            >
                                {{ countdownNumber === 0 ? 'GO! 🚀' : countdownNumber }}
                            </span>
                            <span class="text-xs sm:text-sm text-slate-300 font-medium">
                                {{ countdownNumber === 0 ? 'Hancurkan Bubble!' : 'Bersiap menembak...' }}
                            </span>
                        </div>
                        <span class="absolute bottom-5 text-[10px] sm:text-[11px] text-slate-500 hover:text-slate-300 transition-colors">
                            Tap / klik di mana saja untuk lewati (Skip)
                        </span>
                    </div>

                    <!-- Invisible Input for Mobile Virtual Keyboard -->
                    <input
                        ref="mobileInputRef"
                        type="text"
                        autocapitalize="none"
                        autocomplete="off"
                        autocorrect="off"
                        spellcheck="false"
                        inputmode="text"
                        class="absolute top-0 left-0 w-px h-px opacity-0 pointer-events-none -z-10"
                        tabindex="-1"
                        aria-hidden="true"
                        @input="handleMobileInput"
                        @keydown="handleMobileInputKeyDown"
                        @blur="onMobileInputBlur"
                    />

                    <!-- Floating Power-Up Badges Overlay (Top-Right, Zero Layout Shift) -->
                    <div
                        v-if="isFreezeActive || isDoubleScoreActive || shieldCount > 0"
                        class="absolute top-2.5 right-2.5 z-10 flex flex-col items-end gap-1 pointer-events-none"
                    >
                        <div
                            v-if="isFreezeActive"
                            class="px-2 py-0.5 rounded-full bg-sky-950/80 border border-sky-400 text-sky-200 text-[10px] sm:text-xs font-bold shadow-lg backdrop-blur-md animate-pulse flex items-center space-x-1"
                        >
                            <span>❄️ FREEZE</span>
                            <span class="text-white font-mono">({{ freezeTimeRemaining }}s)</span>
                        </div>
                        <div
                            v-if="isDoubleScoreActive"
                            class="px-2 py-0.5 rounded-full bg-pink-950/80 border border-pink-400 text-pink-200 text-[10px] sm:text-xs font-bold shadow-lg backdrop-blur-md animate-pulse flex items-center space-x-1"
                        >
                            <span>✨ 2x SCORE</span>
                            <span class="text-white font-mono">({{ doubleScoreTimeRemaining }}s)</span>
                        </div>
                        <div
                            v-if="shieldCount > 0"
                            class="px-2 py-0.5 rounded-full bg-amber-950/80 border border-amber-400 text-amber-200 text-[10px] sm:text-xs font-bold shadow-lg backdrop-blur-md flex items-center space-x-1"
                        >
                            <span>🛡️ SHIELD</span>
                            <span class="text-white font-mono">({{ shieldCount }})</span>
                        </div>
                    </div>

                    <canvas
                        ref="canvasRef"
                        class="w-full h-full cursor-crosshair block touch-none select-none"
                        @pointerdown.stop.prevent="handleCanvasPointer"
                    ></canvas>

                    <!-- Bottom-Left Vertical Badges: [spasi: tap power up] (atas) & [ketik: tap bubble] (bawah) -->
                    <div class="absolute bottom-2.5 left-2.5 sm:bottom-4 sm:left-4 z-20 pointer-events-none flex flex-col items-start space-y-1 sm:space-y-1.5">
                        <div class="flex items-center space-x-1.5 px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md sm:rounded-lg bg-slate-950/90 border border-slate-700/70 backdrop-blur-md shadow-md text-[11px] sm:text-xs text-slate-200">
                            <span class="px-1.5 py-0.2 rounded bg-amber-500/20 text-amber-300 font-mono font-bold text-[9.5px] sm:text-[10px] border border-amber-500/40 leading-tight">SPASI:</span>
                            <span class="font-medium whitespace-nowrap leading-tight">tap power up</span>
                        </div>
                        <div class="flex items-center space-x-1.5 px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md sm:rounded-lg bg-slate-950/90 border border-slate-700/70 backdrop-blur-md shadow-md text-[11px] sm:text-xs text-slate-200">
                            <span class="px-1.5 py-0.2 rounded bg-indigo-500/20 text-indigo-300 font-bold text-[9.5px] sm:text-[10px] border border-indigo-500/40 leading-tight">KETIK:</span>
                            <span class="font-medium whitespace-nowrap leading-tight">tap bubble</span>
                        </div>
                    </div>

                    <!-- Bottom-Right Action Controls (Keyboard Toggle for Mobile & Audio FAB) -->
                    <div
                        class="absolute bottom-2.5 right-2.5 sm:bottom-4 sm:right-4 z-20 flex items-center space-x-1.5 sm:space-x-2"
                        @pointerdown.stop
                        @click.stop
                    >
                        <!-- Pure Icon Keyboard Toggle Button (Hanya tampil di Mobile View, disembunyikan di Desktop) -->
                        <button
                            type="button"
                            @pointerdown.prevent
                            @click.stop="toggleMobileKeyboard"
                            :title="isKeyboardEnabled ? 'Matikan Keyboard Virtual' : 'Aktifkan Keyboard Virtual'"
                            :aria-label="isKeyboardEnabled ? 'Matikan keyboard virtual' : 'Aktifkan keyboard virtual'"
                            class="flex sm:hidden w-10 h-10 rounded-full items-center justify-center transition-all duration-200 border-2 shadow-xl active:scale-90 cursor-pointer select-none shrink-0"
                            :class="isKeyboardEnabled
                                ? 'bg-amber-500 hover:bg-amber-400 text-slate-950 border-amber-300 ring-4 ring-amber-400/30 shadow-amber-500/40'
                                : 'bg-slate-900/90 hover:bg-slate-800 text-slate-400 hover:text-white border-slate-700/80 ring-2 ring-slate-700/20 shadow-black/40'"
                        >
                            <!-- Keyboard Icon SVG -->
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-4-8v8m8-8v8M6 6h12a3 3 0 013 3v6a3 3 0 01-3 3H6a3 3 0 01-3-3V9a3 3 0 013-3z" />
                            </svg>
                        </button>

                        <!-- Audio Button -->
                        <AudioButton
                            v-if="currentWord"
                            :word="currentWord.word"
                            size="lg"
                            title="Dengarkan pengucapan kata"
                            class="!w-10 !h-10 sm:!w-12 sm:!h-12 !bg-indigo-600 hover:!bg-indigo-500 !text-white shadow-xl shadow-indigo-600/50 border-2 border-indigo-300/40 ring-4 ring-indigo-500/20 active:scale-90 transition-all cursor-pointer shrink-0"
                        />
                    </div>
                </div>
            </div>

            <!-- 3. Result / Game Over Modal -->
            <Modal :show="gameState === 'gameover'" @close="router.visit(route('dashboard'))" max-width="lg">
                <div class="flex-1 min-h-0 overflow-y-auto p-4 sm:p-6 md:p-8 bg-slate-900 text-slate-100 space-y-3.5 sm:space-y-5 border-t sm:border border-slate-800 text-center">
                    <!-- Top Icon & Title -->
                    <div class="space-y-1 sm:space-y-1.5">
                        <div class="text-3xl sm:text-4xl animate-bounce">
                            {{ score > personalBest && score > 0 ? '👑' : '🎯' }}
                        </div>
                        <h2 class="text-xl sm:text-2xl font-black text-white tracking-tight">
                            {{ isNewRecord ? 'REKOR BARU TERCIPTA!' : 'Sesi Permainan Selesai!' }}
                        </h2>
                        <p class="text-slate-400 text-[11px] sm:text-xs">
                            Hebat! Kamu telah menyelesaikan sesi Speed Challenge Spell Blaster.
                        </p>
                    </div>

                    <!-- Final Score Board -->
                    <div class="p-3 sm:p-4 rounded-xl sm:rounded-2xl bg-gradient-to-br from-indigo-950/60 via-slate-950 to-slate-950 border border-indigo-500/30 space-y-0.5 sm:space-y-1">
                        <div class="text-[10px] sm:text-xs uppercase font-bold text-slate-400">Total Game Score</div>
                        <div class="text-2xl sm:text-3xl md:text-4xl font-black text-transparent bg-clip-text bg-gradient-to-r from-amber-300 via-yellow-200 to-amber-400">
                            {{ score.toLocaleString() }}
                        </div>
                        <div v-if="isNewRecord" class="text-[11px] sm:text-xs text-emerald-400 font-bold mt-0.5">
                            ✨ Rekor Pribadi Baru! (Sebelumnya: {{ personalBest.toLocaleString() }})
                        </div>
                    </div>

                    <!-- Stats Grid Breakdown -->
                    <div class="grid grid-cols-3 gap-2 sm:gap-2.5">
                        <div class="p-2 sm:p-2.5 rounded-xl bg-slate-950/70 border border-slate-800">
                            <div class="text-base sm:text-lg font-black text-emerald-400">{{ completedWords.length }}</div>
                            <div class="text-[9px] sm:text-[10px] text-slate-400 uppercase font-semibold">Kata Selesai</div>
                        </div>
                        <div class="p-2 sm:p-2.5 rounded-xl bg-slate-950/70 border border-slate-800">
                            <div class="text-base sm:text-lg font-black text-sky-400">{{ accuracy }}%</div>
                            <div class="text-[9px] sm:text-[10px] text-slate-400 uppercase font-semibold">Akurasi</div>
                        </div>
                        <div class="p-2 sm:p-2.5 rounded-xl bg-slate-950/70 border border-slate-800">
                            <div class="text-base sm:text-lg font-black text-orange-400">🔥 {{ maxCombo }}x</div>
                            <div class="text-[9px] sm:text-[10px] text-slate-400 uppercase font-semibold">Max Combo</div>
                        </div>
                    </div>

                    <!-- XP Reward Pill -->
                    <div class="p-2.5 sm:p-3.5 rounded-xl bg-emerald-950/30 border border-emerald-500/30 flex items-center justify-between">
                        <div class="flex items-center space-x-2">
                            <span class="text-base sm:text-xl">🚀</span>
                            <span class="text-[11px] sm:text-xs text-emerald-300 font-bold">Reward Akun</span>
                        </div>
                        <div class="text-sm sm:text-base font-black text-emerald-400">
                            +{{ xpEarned }} XP
                        </div>
                    </div>

                    <!-- Words Completed List Card (Scrollable & Compact) -->
                    <div v-if="completedWords.length > 0" class="p-2.5 sm:p-3 rounded-xl sm:rounded-2xl bg-slate-950/70 border border-slate-800/80 space-y-2 text-left">
                        <div class="flex items-center justify-between text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                            <span class="flex items-center space-x-1.5">
                                <span>📚</span>
                                <span>Kata yang berhasil diselesaikan:</span>
                            </span>
                            <span class="text-[10px] text-indigo-400 font-mono bg-indigo-500/10 px-2 py-0.5 rounded-full border border-indigo-500/20">
                                {{ completedWords.length }} kata
                            </span>
                        </div>
                        <div class="max-h-24 sm:max-h-28 overflow-y-auto pr-1 space-y-1.5 scrollbar-thin">
                            <div
                                v-for="(w, idx) in completedWords"
                                :key="idx"
                                class="px-2.5 py-1.5 rounded-lg bg-slate-900/90 border border-slate-800/80 flex items-center justify-between gap-2"
                            >
                                <div class="min-w-0 flex flex-col text-left">
                                    <span class="text-xs font-black text-white uppercase tracking-wider">{{ w.word }}</span>
                                    <span class="text-[11px] text-slate-400">({{ w.meaning }})</span>
                                </div>
                                <div v-if="w.cefr || w.pos" class="flex items-center space-x-1 shrink-0">
                                    <span
                                        v-if="w.cefr"
                                        class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase tracking-wider border"
                                        :class="getCefrBadgeClass(w.cefr)"
                                    >
                                        {{ w.cefr }}
                                    </span>
                                    <span
                                        v-if="w.pos"
                                        class="px-1.5 py-0.5 rounded text-[9px] font-semibold capitalize border"
                                        :class="getPosBadgeClass(w.pos)"
                                    >
                                        {{ w.pos }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-2 sm:gap-3 pt-1 sm:pt-2">
                        <Link
                            :href="route('dashboard')"
                            class="px-4 py-2.5 sm:px-5 sm:py-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-semibold text-xs transition-colors text-center"
                        >
                            🏠 Dashboard
                        </Link>
                        <button
                            type="button"
                            @click="startGame"
                            class="px-5 py-2.5 sm:px-6 sm:py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-lg shadow-indigo-600/30 transition-all cursor-pointer"
                        >
                            🔁 Main Lagi
                        </button>
                    </div>
                </div>
            </Modal>

            <!-- 4. Custom Game Settings Modal -->
            <Modal :show="isCustomModalOpen" @close="isCustomModalOpen = false" max-width="lg">
                <div class="flex-1 min-h-0 overflow-y-auto p-4 sm:p-6 md:p-7 bg-slate-900 text-slate-100 rounded-t-3xl sm:rounded-3xl space-y-4 sm:space-y-5 border-t sm:border border-slate-800">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                        <div class="flex items-center space-x-2">
                            <span class="text-2xl">🛠️</span>
                            <h3 class="text-lg font-bold text-white">Kustomisasi Game Spell Blaster</h3>
                        </div>
                        <button
                            type="button"
                            @click="isCustomModalOpen = false"
                            class="text-slate-400 hover:text-white text-sm"
                        >
                            ✕
                        </button>
                    </div>

                    <div class="space-y-4 text-xs">
                        <!-- Game Mode & Duration -->
                        <div class="space-y-2">
                            <label class="font-bold text-slate-300 uppercase tracking-wider">Mode Permainan:</label>
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    @click="customConfig.mode = 'time'"
                                    class="p-2.5 rounded-xl border text-center font-bold transition-all cursor-pointer"
                                    :class="customConfig.mode === 'time'
                                        ? 'bg-indigo-600 text-white border-indigo-500'
                                        : 'bg-slate-950/60 border-slate-800 text-slate-400'"
                                >
                                    ⏱️ Berbasis Waktu (Time)
                                </button>
                                <button
                                    type="button"
                                    @click="customConfig.mode = 'survival'"
                                    class="p-2.5 rounded-xl border text-center font-bold transition-all cursor-pointer"
                                    :class="customConfig.mode === 'survival'
                                        ? 'bg-indigo-600 text-white border-indigo-500'
                                        : 'bg-slate-950/60 border-slate-800 text-slate-400'"
                                >
                                    💀 Survival ({{ customConfig.lives || 3 }} HP)
                                </button>
                            </div>
                        </div>

                        <!-- HP / Lives Selector (If Survival mode, Max 10) -->
                        <div v-if="customConfig.mode === 'survival'" class="space-y-2">
                            <div class="flex items-center justify-between">
                                <label class="font-bold text-slate-300 uppercase tracking-wider">Jumlah HP (Maksimal 10):</label>
                                <span class="text-rose-400 font-black text-sm">
                                    ❤️ {{ customConfig.lives || 3 }} HP
                                </span>
                            </div>

                            <!-- Stepper & Slider -->
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="customConfig.lives = Math.max(1, (customConfig.lives || 3) - 1)"
                                    class="w-10 h-10 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-black text-lg border border-slate-700 transition-colors flex items-center justify-center cursor-pointer"
                                >
                                    -
                                </button>

                                <div class="flex-1 px-3 py-2 rounded-xl bg-slate-950/80 border border-slate-800 flex items-center justify-between">
                                    <input
                                        type="range"
                                        v-model.number="customConfig.lives"
                                        min="1"
                                        max="10"
                                        step="1"
                                        class="w-full accent-rose-500 cursor-pointer"
                                    />
                                </div>

                                <button
                                    type="button"
                                    @click="customConfig.lives = Math.min(10, (customConfig.lives || 3) + 1)"
                                    class="w-10 h-10 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-black text-lg border border-slate-700 transition-colors flex items-center justify-center cursor-pointer"
                                >
                                    +
                                </button>
                            </div>

                            <!-- Quick Preset Buttons for HP -->
                            <div class="grid grid-cols-5 gap-1.5 pt-1">
                                <button
                                    v-for="hp in [1, 3, 5, 7, 10]"
                                    :key="hp"
                                    type="button"
                                    @click="customConfig.lives = hp"
                                    class="py-1.5 rounded-lg border text-center font-bold text-xs transition-all cursor-pointer"
                                    :class="(customConfig.lives || 3) === hp
                                        ? 'bg-rose-500/25 border-rose-500 text-rose-300 font-black'
                                        : 'bg-slate-950/60 border-slate-800 text-slate-400 hover:text-white'"
                                >
                                    {{ hp }} HP
                                </button>
                            </div>
                        </div>

                        <!-- Duration Selector (If Time mode) -->
                        <div v-if="customConfig.mode === 'time'" class="space-y-2">
                            <label class="font-bold text-slate-300 uppercase tracking-wider">Durasi Sesi:</label>
                            <div class="grid grid-cols-4 gap-2">
                                <button
                                    v-for="d in [30, 60, 90, 120]"
                                    :key="d"
                                    type="button"
                                    @click="customConfig.duration = d"
                                    class="py-2 rounded-xl border text-center font-bold transition-all cursor-pointer"
                                    :class="customConfig.duration === d
                                        ? 'bg-indigo-600 text-white border-indigo-500'
                                        : 'bg-slate-950/60 border-slate-800 text-slate-400'"
                                >
                                    {{ d }}s
                                </button>
                            </div>
                        </div>

                        <!-- Fall Speed -->
                        <div class="space-y-2">
                            <label class="font-bold text-slate-300 uppercase tracking-wider">Kecepatan Huruf Jatuh:</label>
                            <div class="grid grid-cols-4 gap-2">
                                <button
                                    v-for="s in [
                                        { val: 0.85, label: 'Santai' },
                                        { val: 1.2, label: 'Normal' },
                                        { val: 1.6, label: 'Cepat' },
                                        { val: 2.2, label: 'Ekstrem' }
                                    ]"
                                    :key="s.val"
                                    type="button"
                                    @click="customConfig.speedMultiplier = s.val"
                                    class="py-2 rounded-xl border text-center font-bold transition-all cursor-pointer"
                                    :class="customConfig.speedMultiplier === s.val
                                        ? 'bg-indigo-600 text-white border-indigo-500'
                                        : 'bg-slate-950/60 border-slate-800 text-slate-400'"
                                >
                                    {{ s.label }}
                                </button>
                            </div>
                        </div>

                        <!-- CEFR Tier Level -->
                        <div class="space-y-2">
                            <label class="font-bold text-slate-300 uppercase tracking-wider">Level Kosakata (CEFR):</label>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <button
                                    v-for="t in [
                                        { key: 'all', label: 'Semua (A1-C1)' },
                                        { key: 'beginner', label: 'Beginner (A1-A2)' },
                                        { key: 'intermediate', label: 'Intermediate (B1-B2)' },
                                        { key: 'advanced', label: 'Advanced (C1)' }
                                    ]"
                                    :key="t.key"
                                    type="button"
                                    @click="customConfig.tier = t.key"
                                    class="py-2 px-1 rounded-xl border text-center font-bold text-[11px] transition-all cursor-pointer"
                                    :class="customConfig.tier === t.key
                                        ? 'bg-indigo-600 text-white border-indigo-500'
                                        : 'bg-slate-950/60 border-slate-800 text-slate-400'"
                                >
                                    {{ t.label }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Save & Start Custom Game -->
                    <div class="pt-3 border-t border-slate-800 flex justify-end space-x-2">
                        <button
                            type="button"
                            @click="isCustomModalOpen = false"
                            class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 font-semibold text-xs"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            @click="saveCustomConfig"
                            class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-lg shadow-indigo-600/30 cursor-pointer"
                        >
                            Terapkan & Pilih
                        </button>
                    </div>
                </div>
            </Modal>
        </div>
    </AuthenticatedLayout>
</template>
