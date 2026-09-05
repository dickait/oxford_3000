<script setup>
import { computed, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useSpeechVoice } from '@/composables/useSpeechVoice';

const props = defineProps({
    mustVerifyEmail: {
        type: Boolean,
        default: false,
    },
    status: {
        type: String,
        default: null,
    },
    stats: {
        type: Object,
        default: () => ({
            level: 1,
            rankTitle: 'Novice Explorer 🥉',
            rankDetails: {
                title: 'Novice Explorer',
                tier: 'bronze',
                badge: '🥉',
                color: 'from-amber-700 to-amber-800',
                border: 'border-amber-700',
            },
            xp: 0,
            xpForNextLevel: 65,
            xpForCurrentLevel: 0,
            xpNeededForNext: 65,
            levelProgressPercentage: 0,
            streakCount: 0,
            bestStreak: 0,
            freezeCount: 0,
            masteredCount: 0,
            learningCount: 0,
            memberSince: 'Hari Ini',
        }),
    },
    allTiers: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || {});
const isLevelModalOpen = ref(false);

// User Initials
const userInitials = computed(() => {
    const name = user.value.name || 'User';
    return name
        .split(' ')
        .map(part => part[0])
        .slice(0, 2)
        .join('')
        .toUpperCase();
});

// Active Settings Tab
const activeTab = ref('account'); // 'account', 'audio', 'security', 'danger'

// Audio Settings Composable
const {
    selectedVoiceURI,
    speechRate,
    isTesting,
    selectVoice,
    setRate,
    resetAudioSettings,
    testVoice,
} = useSpeechVoice();

const sampleWord = 'achievement';

// Progression Curve Chart (SVG)
const chartSvgRef = ref(null);
const hoveredLevel = ref(null);
const chartWidth = 570;
const chartHeight = 175;
const chartPad = { left: 48, right: 28, top: 24, bottom: 38 };
const maxLevelXp = 858593;

const getXpForLevel = (lvl) => {
    if (lvl <= 1) return 0;
    return Math.round((50 * Math.pow(lvl - 1, 2)) + (15 * Math.pow(lvl - 1, 2.2)));
};

const getTierForLevel = (lvl) => {
    if (lvl >= 100) return { name: 'Oxford Legend', badge: '🌌', cefr: 'C2', color: 'text-rose-400' };
    if (lvl >= 75) return { name: 'Grand Scholar', badge: '👑', cefr: 'C1', color: 'text-amber-400' };
    if (lvl >= 50) return { name: 'Lexicon Champion', badge: '💎', cefr: 'B2', color: 'text-cyan-400' };
    if (lvl >= 30) return { name: 'Elite Polyglot', badge: '🥇', cefr: 'B1', color: 'text-yellow-400' };
    if (lvl >= 15) return { name: 'Word Master', badge: '🥈', cefr: 'A2', color: 'text-slate-300' };
    return { name: 'Novice Explorer', badge: '🥉', cefr: 'A1', color: 'text-amber-600' };
};

const chartSamplePoints = computed(() => {
    const pts = [];
    const sampleLevels = [1, 5, 10, 15, 20, 30, 40, 50, 65, 75, 85, 100];
    for (const lvl of sampleLevels) {
        const xp = getXpForLevel(lvl);
        const x = chartPad.left + ((lvl - 1) / 99) * (chartWidth - chartPad.left - chartPad.right);
        const y = chartHeight - chartPad.bottom - (xp / maxLevelXp) * (chartHeight - chartPad.top - chartPad.bottom);
        pts.push({ lvl, xp, x, y });
    }
    return pts;
});

const chartPathD = computed(() => {
    if (chartSamplePoints.value.length === 0) return '';
    return chartSamplePoints.value.reduce((acc, pt, idx) => {
        return idx === 0 ? `M ${pt.x} ${pt.y}` : `${acc} L ${pt.x} ${pt.y}`;
    }, '');
});

const chartAreaD = computed(() => {
    if (chartSamplePoints.value.length === 0) return '';
    const first = chartSamplePoints.value[0];
    const last = chartSamplePoints.value[chartSamplePoints.value.length - 1];
    const bottomY = chartHeight - chartPad.bottom;
    return `${chartPathD.value} L ${last.x} ${bottomY} L ${first.x} ${bottomY} Z`;
});

const playerChartPos = computed(() => {
    const lvl = Math.min(100, Math.max(1, props.stats?.level || 1));
    const xp = Math.min(maxLevelXp, Math.max(0, props.stats?.xp || 0));
    const x = chartPad.left + ((lvl - 1) / 99) * (chartWidth - chartPad.left - chartPad.right);
    const y = chartHeight - chartPad.bottom - (xp / maxLevelXp) * (chartHeight - chartPad.top - chartPad.bottom);
    return { x, y, lvl, xp };
});

const hoveredPoint = computed(() => {
    if (hoveredLevel.value === null) return null;
    const lvl = hoveredLevel.value;
    const xp = getXpForLevel(lvl);
    const x = chartPad.left + ((lvl - 1) / 99) * (chartWidth - chartPad.left - chartPad.right);
    const y = chartHeight - chartPad.bottom - (xp / maxLevelXp) * (chartHeight - chartPad.top - chartPad.bottom);
    const tier = getTierForLevel(lvl);
    return { lvl, xp, x, y, tier };
});

const handleChartPointer = (clientX) => {
    if (!chartSvgRef.value) return;
    const rect = chartSvgRef.value.getBoundingClientRect();
    const mouseX = clientX - rect.left;
    const svgX = (mouseX / rect.width) * chartWidth;
    const usableWidth = chartWidth - chartPad.left - chartPad.right;
    const clampedX = Math.max(chartPad.left, Math.min(chartWidth - chartPad.right, svgX));
    const ratio = (clampedX - chartPad.left) / usableWidth;
    const lvl = Math.round(1 + ratio * 99);
    hoveredLevel.value = Math.max(1, Math.min(100, lvl));
};

const handleChartMouseMove = (e) => {
    handleChartPointer(e.clientX);
};

const handleChartTouchMove = (e) => {
    if (e.touches && e.touches.length > 0) {
        handleChartPointer(e.touches[0].clientX);
    }
};

const handleChartMouseLeave = () => {
    hoveredLevel.value = null;
};
</script>

<template>
    <Head title="Profil Pengguna — Oxford 3000" />

    <AuthenticatedLayout>
        <div class="space-y-4 sm:space-y-6 pb-20 sm:pb-8 max-w-5xl mx-auto">
            <!-- 1. Hero Profile & Gamification Card -->
            <div class="relative overflow-hidden rounded-2xl sm:rounded-3xl bg-gradient-to-r from-slate-900 via-indigo-950/60 to-slate-900 border border-indigo-500/25 p-4 sm:p-7 shadow-2xl shadow-indigo-950/40">
                <div class="absolute -right-12 -top-12 w-56 h-56 rounded-full bg-indigo-600/15 blur-3xl pointer-events-none"></div>
                <div class="absolute -left-12 -bottom-12 w-56 h-56 rounded-full bg-purple-600/15 blur-3xl pointer-events-none"></div>

                <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-5">
                    <!-- Avatar & User Info -->
                    <div class="flex items-center space-x-3.5 sm:space-x-5">
                        <!-- Radiant Glowing Avatar -->
                        <div class="relative shrink-0">
                            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-gradient-to-tr from-indigo-500 via-purple-500 to-pink-500 p-0.5 shadow-xl shadow-indigo-500/25">
                                <div class="w-full h-full bg-slate-950 rounded-[14px] flex items-center justify-center">
                                    <span class="text-xl sm:text-2xl font-black text-transparent bg-clip-text bg-gradient-to-r from-indigo-300 via-purple-200 to-pink-300">
                                        {{ userInitials }}
                                    </span>
                                </div>
                            </div>
                            <span class="absolute -bottom-1 -right-1 w-4 h-4 sm:w-5 sm:h-5 rounded-full bg-emerald-500 border-2 border-slate-950 flex items-center justify-center text-[9px] text-white" title="Aktif">
                                ✓
                            </span>
                        </div>

                        <!-- Name, Badges & Meta -->
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                                <h1 class="text-lg sm:text-2xl font-black text-white tracking-tight leading-snug">
                                    {{ user.name || 'Pengguna' }}
                                </h1>
                                <button
                                    type="button"
                                    @click="isLevelModalOpen = true"
                                    class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full bg-indigo-500/20 hover:bg-indigo-500/30 border border-indigo-500/40 text-indigo-200 hover:text-white text-[10px] sm:text-xs font-bold transition-all hover:scale-105 cursor-pointer shadow-sm shadow-indigo-500/20"
                                    title="Klik untuk melihat Jenjang & Roadmap Level 1-100"
                                >
                                    <span>🚀 Lv. {{ stats.level }}</span>
                                    <span class="text-[9px] text-indigo-300 font-normal">ℹ️ Roadmap</span>
                                </button>
                            </div>

                            <p class="text-xs sm:text-sm text-slate-400 font-mono">
                                {{ user.email }}
                            </p>

                            <div class="flex flex-wrap items-center gap-2 pt-0.5 text-[11px] sm:text-xs text-slate-400">
                                <button
                                    type="button"
                                    @click="isLevelModalOpen = true"
                                    class="px-2.5 py-0.5 rounded-md bg-slate-800/80 hover:bg-slate-700/80 border border-slate-700/60 hover:border-amber-500/40 text-amber-300 font-bold transition-all cursor-pointer flex items-center space-x-1"
                                    title="Klik untuk melihat detail Pangkat"
                                >
                                    <span>{{ stats.rankTitle }}</span>
                                </button>
                                <span>•</span>
                                <span class="text-slate-400">
                                    🗓️ Bergabung {{ stats.memberSince }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Right Side: Level Progress Box & Logout -->
                    <div class="flex flex-col sm:flex-row md:flex-col items-stretch sm:items-center md:items-end justify-between gap-3 w-full md:w-auto md:min-w-[260px]">
                        <!-- XP Level Progress (Clickable) -->
                        <div
                            @click="isLevelModalOpen = true"
                            class="w-full p-3 rounded-xl bg-slate-900/80 hover:bg-slate-900 border border-slate-800 hover:border-indigo-500/50 backdrop-blur-sm space-y-1.5 cursor-pointer transition-all hover:shadow-lg hover:shadow-indigo-500/10 group"
                            title="Klik untuk melihat Jenjang Level 1-100"
                        >
                            <div class="flex justify-between items-center text-xs">
                                <span class="text-slate-400 group-hover:text-indigo-300 font-medium transition-colors flex items-center space-x-1">
                                    <span>Progres Level {{ stats.level }}</span>
                                    <span class="text-[10px] text-indigo-400">🔍</span>
                                </span>
                                <span class="text-indigo-400 font-bold font-mono">{{ stats.xp.toLocaleString() }} / {{ stats.xpForNextLevel.toLocaleString() }} XP</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-slate-800 overflow-hidden p-0.5 border border-slate-700/50 group-hover:border-indigo-500/40 transition-colors">
                                <div
                                    class="h-full rounded-full bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500 transition-all duration-500"
                                    :style="{ width: `${stats.levelProgressPercentage}%` }"
                                ></div>
                            </div>
                            <div class="flex justify-between items-center text-[10px] text-slate-400">
                                <span>Menuju Level {{ stats.level + 1 }} (Sisa {{ stats.xpNeededForNext.toLocaleString() }} XP)</span>
                                <span class="text-emerald-400 font-bold">{{ stats.levelProgressPercentage }}%</span>
                            </div>
                        </div>

                        <!-- Quick Logout Action -->
                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            class="inline-flex items-center justify-center space-x-1.5 px-3.5 py-1.5 rounded-xl bg-slate-800/80 hover:bg-rose-950/40 hover:text-rose-400 border border-slate-700/60 hover:border-rose-500/30 text-xs font-semibold text-slate-300 transition-colors w-full sm:w-auto"
                        >
                            <span>🚪</span>
                            <span>Keluar dari Akun</span>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- 2. Gamified Stats Grid (2 Cols on Mobile, 4 Cols on Desktop) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
                <!-- Streak Card -->
                <div class="p-3.5 sm:p-4 rounded-xl sm:rounded-2xl bg-slate-900/70 border border-slate-800/80 hover:border-orange-500/30 transition-all duration-200 flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Streak</span>
                        <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-orange-500/10 border border-orange-500/20 flex items-center justify-center text-sm">
                            🔥
                        </div>
                    </div>
                    <div class="mt-2">
                        <div class="text-xl sm:text-2xl font-black text-orange-400 leading-tight">
                            {{ stats.streakCount }} <span class="text-xs font-normal text-slate-400">Hari</span>
                        </div>
                        <p class="text-[10px] text-slate-400 mt-1 truncate">
                            Rekor: <span class="text-slate-300 font-semibold">{{ stats.bestStreak }} Hari</span> • ❄️ {{ stats.freezeCount }}
                        </p>
                    </div>
                </div>

                <!-- Total XP Card -->
                <div class="p-3.5 sm:p-4 rounded-xl sm:rounded-2xl bg-slate-900/70 border border-slate-800/80 hover:border-amber-500/30 transition-all duration-200 flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Total XP</span>
                        <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-sm">
                            ⭐
                        </div>
                    </div>
                    <div class="mt-2">
                        <div class="text-xl sm:text-2xl font-black text-amber-400 leading-tight">
                            {{ (stats.xp || 0).toLocaleString() }} <span class="text-xs font-normal text-slate-400">XP</span>
                        </div>
                        <p class="text-[10px] text-slate-400 mt-1">
                            Pangkat: <span class="text-amber-300 font-medium">{{ stats.rankTitle.split(' ')[0] }}</span>
                        </p>
                    </div>
                </div>

                <!-- Mastered Words Card -->
                <div class="p-3.5 sm:p-4 rounded-xl sm:rounded-2xl bg-slate-900/70 border border-slate-800/80 hover:border-indigo-500/30 transition-all duration-200 flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Dikuasai</span>
                        <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center text-sm">
                            🏆
                        </div>
                    </div>
                    <div class="mt-2">
                        <div class="text-xl sm:text-2xl font-black text-indigo-400 leading-tight">
                            {{ stats.masteredCount }} <span class="text-xs font-normal text-slate-400">Kata</span>
                        </div>
                        <p class="text-[10px] text-slate-400 mt-1">
                            Koleksi Pokédex Box 5
                        </p>
                    </div>
                </div>

                <!-- Learning Words Card -->
                <div class="p-3.5 sm:p-4 rounded-xl sm:rounded-2xl bg-slate-900/70 border border-slate-800/80 hover:border-sky-500/30 transition-all duration-200 flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Dipraktikkan</span>
                        <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-sky-500/10 border border-sky-500/20 flex items-center justify-center text-sm">
                            📖
                        </div>
                    </div>
                    <div class="mt-2">
                        <div class="text-xl sm:text-2xl font-black text-sky-400 leading-tight">
                            {{ stats.learningCount }} <span class="text-xs font-normal text-slate-400">Kata</span>
                        </div>
                        <p class="text-[10px] text-slate-400 mt-1">
                            Rotasi Aktif Spaced Repetition
                        </p>
                    </div>
                </div>
            </div>

            <!-- 3. Navigation Tabs (Full Width 4-Column Grid Bar) -->
            <div class="grid grid-cols-4 w-full gap-1 sm:gap-2 p-1 sm:p-1.5 rounded-2xl bg-slate-900/80 border border-slate-800 shadow-lg">
                <!-- Tab: Data Akun -->
                <button
                    type="button"
                    @click="activeTab = 'account'"
                    :class="[
                        'w-full flex flex-col sm:flex-row items-center justify-center py-2 sm:py-2.5 px-1 sm:px-3 rounded-xl transition-all cursor-pointer font-bold',
                        activeTab === 'account'
                            ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30'
                            : 'text-slate-400 hover:text-white hover:bg-slate-800/60'
                    ]"
                >
                    <span class="text-base sm:text-base sm:mr-2">👤</span>
                    <span class="text-[10px] xs:text-[11px] sm:text-xs md:text-sm mt-0.5 sm:mt-0 leading-tight truncate">
                        <span class="hidden sm:inline">Informasi </span>Akun
                    </span>
                </button>

                <!-- Tab: Audio & Suara -->
                <button
                    type="button"
                    @click="activeTab = 'audio'"
                    :class="[
                        'w-full flex flex-col sm:flex-row items-center justify-center py-2 sm:py-2.5 px-1 sm:px-3 rounded-xl transition-all cursor-pointer font-bold',
                        activeTab === 'audio'
                            ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30'
                            : 'text-slate-400 hover:text-white hover:bg-slate-800/60'
                    ]"
                >
                    <span class="text-base sm:text-base sm:mr-2">🎙️</span>
                    <span class="text-[10px] xs:text-[11px] sm:text-xs md:text-sm mt-0.5 sm:mt-0 leading-tight truncate">
                        <span class="hidden sm:inline">Preferensi </span>Audio
                    </span>
                </button>

                <!-- Tab: Keamanan -->
                <button
                    type="button"
                    @click="activeTab = 'security'"
                    :class="[
                        'w-full flex flex-col sm:flex-row items-center justify-center py-2 sm:py-2.5 px-1 sm:px-3 rounded-xl transition-all cursor-pointer font-bold',
                        activeTab === 'security'
                            ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30'
                            : 'text-slate-400 hover:text-white hover:bg-slate-800/60'
                    ]"
                >
                    <span class="text-base sm:text-base sm:mr-2">🔒</span>
                    <span class="text-[10px] xs:text-[11px] sm:text-xs md:text-sm mt-0.5 sm:mt-0 leading-tight truncate">
                        <span class="hidden sm:inline">Keamanan </span>Sandi
                    </span>
                </button>

                <!-- Tab: Zona Bahaya -->
                <button
                    type="button"
                    @click="activeTab = 'danger'"
                    :class="[
                        'w-full flex flex-col sm:flex-row items-center justify-center py-2 sm:py-2.5 px-1 sm:px-3 rounded-xl transition-all cursor-pointer font-bold',
                        activeTab === 'danger'
                            ? 'bg-rose-600 text-white shadow-md shadow-rose-600/30'
                            : 'text-rose-400 hover:text-rose-200 hover:bg-rose-950/30'
                    ]"
                >
                    <span class="text-base sm:text-base sm:mr-2">⚠️</span>
                    <span class="text-[10px] xs:text-[11px] sm:text-xs md:text-sm mt-0.5 sm:mt-0 leading-tight truncate">
                        <span class="hidden sm:inline">Zona </span>Bahaya
                    </span>
                </button>
            </div>

            <!-- 4. Dynamic Tab Content Section -->
            <div class="transition-all duration-200">
                <!-- TAB 1: INFORMASI AKUN -->
                <div
                    v-show="activeTab === 'account'"
                    class="p-5 sm:p-7 rounded-2xl bg-slate-900/80 border border-slate-800 shadow-xl"
                >
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                    />
                </div>

                <!-- TAB 2: PREFERENSI AUDIO & SUARA -->
                <div
                    v-show="activeTab === 'audio'"
                    class="p-5 sm:p-7 rounded-2xl bg-slate-900/80 border border-slate-800 shadow-xl space-y-6"
                >
                    <header class="flex items-start justify-between pb-4 border-b border-slate-800">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 rounded-xl bg-indigo-600/20 border border-indigo-500/30 flex items-center justify-center text-lg shadow-md shadow-indigo-600/10">
                                🎙️
                            </div>
                            <div>
                                <h2 class="text-base sm:text-lg font-bold text-white tracking-tight">
                                    Preferensi Audio & Pelafalan
                                </h2>
                                <p class="text-xs sm:text-sm text-slate-400 mt-0.5">
                                    Atur aksen baku dan kecepatan pengucapan kata untuk seluruh sesi belajar.
                                </p>
                            </div>
                        </div>
                    </header>

                    <!-- Pilihan Aksen Pelafalan -->
                    <div class="space-y-2.5">
                        <label class="block text-xs sm:text-sm font-semibold text-slate-300">
                            Aksen Bahasa Inggris (Native Audio)
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <!-- US Option -->
                            <button
                                type="button"
                                @click="selectVoice('us')"
                                :class="[
                                    'p-4 rounded-xl border text-left transition-all flex flex-col space-y-1.5 cursor-pointer',
                                    selectedVoiceURI === 'us'
                                        ? 'bg-indigo-600/20 border-indigo-500 text-white ring-1 ring-indigo-500 shadow-lg shadow-indigo-600/20'
                                        : 'bg-slate-950/60 border-slate-800 text-slate-400 hover:text-white hover:bg-slate-800/60'
                                ]"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-sm text-white">[US] American English</span>
                                    <span class="text-[10px] px-2 py-0.5 rounded-full bg-indigo-500/30 text-indigo-300 font-bold">Direkomendasikan</span>
                                </div>
                                <p class="text-xs text-slate-400">
                                    Standar pelafalan General American (GenAm), artikulasi intonasi modern.
                                </p>
                            </button>

                            <!-- UK Option -->
                            <button
                                type="button"
                                @click="selectVoice('uk')"
                                :class="[
                                    'p-4 rounded-xl border text-left transition-all flex flex-col space-y-1.5 cursor-pointer',
                                    selectedVoiceURI === 'uk'
                                        ? 'bg-indigo-600/20 border-indigo-500 text-white ring-1 ring-indigo-500 shadow-lg shadow-indigo-600/20'
                                        : 'bg-slate-950/60 border-slate-800 text-slate-400 hover:text-white hover:bg-slate-800/60'
                                ]"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-sm text-white">[UK] British English</span>
                                    <span class="text-[10px] px-2 py-0.5 rounded-full bg-slate-800 text-slate-400 font-bold">Alternatif</span>
                                </div>
                                <p class="text-xs text-slate-400">
                                    Standar aksen British Received Pronunciation (RP) Oxford.
                                </p>
                            </button>
                        </div>
                    </div>

                    <!-- Kecepatan Pemutaran -->
                    <div class="space-y-3 p-4 rounded-xl bg-slate-950/60 border border-slate-800/80">
                        <div class="flex items-center justify-between">
                            <span class="text-xs sm:text-sm font-semibold text-slate-200">
                                Kecepatan Pemutaran Suara
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full bg-indigo-500/20 border border-indigo-500/30 text-indigo-300 font-bold text-xs">
                                {{ speechRate.toFixed(2) }}x
                            </span>
                        </div>

                        <!-- Presets -->
                        <div class="grid grid-cols-4 gap-2">
                            <button
                                type="button"
                                @click="setRate(0.75)"
                                :class="[
                                    'py-2 rounded-xl text-center text-xs font-semibold transition-colors border cursor-pointer',
                                    speechRate === 0.75
                                        ? 'bg-indigo-600 border-indigo-500 text-white shadow-md shadow-indigo-600/30'
                                        : 'bg-slate-900 border-slate-800 text-slate-400 hover:text-white hover:bg-slate-800'
                                ]"
                            >
                                🐢 0.75x Lambat
                            </button>
                            <button
                                type="button"
                                @click="setRate(0.9)"
                                :class="[
                                    'py-2 rounded-xl text-center text-xs font-semibold transition-colors border cursor-pointer',
                                    speechRate === 0.9
                                        ? 'bg-indigo-600 border-indigo-500 text-white shadow-md shadow-indigo-600/30'
                                        : 'bg-slate-900 border-slate-800 text-slate-400 hover:text-white hover:bg-slate-800'
                                ]"
                            >
                                🎯 0.9x Optimal
                            </button>
                            <button
                                type="button"
                                @click="setRate(1.0)"
                                :class="[
                                    'py-2 rounded-xl text-center text-xs font-semibold transition-colors border cursor-pointer',
                                    speechRate === 1.0
                                        ? 'bg-indigo-600 border-indigo-500 text-white shadow-md shadow-indigo-600/30'
                                        : 'bg-slate-900 border-slate-800 text-slate-400 hover:text-white hover:bg-slate-800'
                                ]"
                            >
                                ⚡ 1.0x Normal
                            </button>
                            <button
                                type="button"
                                @click="setRate(1.15)"
                                :class="[
                                    'py-2 rounded-xl text-center text-xs font-semibold transition-colors border cursor-pointer',
                                    speechRate === 1.15
                                        ? 'bg-indigo-600 border-indigo-500 text-white shadow-md shadow-indigo-600/30'
                                        : 'bg-slate-900 border-slate-800 text-slate-400 hover:text-white hover:bg-slate-800'
                                ]"
                            >
                                🚀 1.15x Cepat
                            </button>
                        </div>

                        <!-- Slider -->
                        <div class="pt-1 flex items-center space-x-2">
                            <span class="text-[10px] text-slate-500 font-bold shrink-0">0.5x</span>
                            <input
                                type="range"
                                min="0.5"
                                max="1.4"
                                step="0.05"
                                :value="speechRate"
                                @input="(e) => setRate(e.target.value)"
                                class="w-full h-2 bg-slate-800 rounded-lg appearance-none cursor-pointer accent-indigo-500"
                            />
                            <span class="text-[10px] text-slate-500 font-bold shrink-0">1.4x</span>
                        </div>
                    </div>

                    <!-- Live Audio Test Bench -->
                    <div class="p-4 rounded-xl bg-indigo-950/30 border border-indigo-500/20 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-indigo-300">
                                Coba Suara Pelafalan
                            </span>
                            <span class="text-xs text-slate-400">
                                Kata sampel: <span class="text-white font-bold font-mono">"{{ sampleWord }}"</span>
                            </span>
                        </div>

                        <div class="flex items-center gap-3">
                            <button
                                type="button"
                                @click="testVoice(sampleWord)"
                                :disabled="isTesting"
                                class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 active:scale-[0.99] text-white text-xs sm:text-sm font-bold shadow-lg shadow-indigo-600/30 transition-all flex items-center space-x-2 disabled:opacity-50 cursor-pointer"
                            >
                                <span v-if="!isTesting">🔊 Putar Contoh Audio</span>
                                <span v-else class="flex items-center space-x-1.5">
                                    <span class="w-1.5 h-3 bg-white rounded-full animate-bounce"></span>
                                    <span class="w-1.5 h-4 bg-white rounded-full animate-bounce [animation-delay:0.15s]"></span>
                                    <span class="w-1.5 h-3 bg-white rounded-full animate-bounce [animation-delay:0.3s]"></span>
                                    <span class="ml-1">Memutar...</span>
                                </span>
                            </button>

                            <button
                                type="button"
                                @click="resetAudioSettings"
                                class="px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-semibold transition-colors cursor-pointer"
                            >
                                Kembalikan Default
                            </button>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: KEAMANAN & SANDI -->
                <div
                    v-show="activeTab === 'security'"
                    class="p-5 sm:p-7 rounded-2xl bg-slate-900/80 border border-slate-800 shadow-xl"
                >
                    <UpdatePasswordForm />
                </div>

                <!-- TAB 4: ZONA BAHAYA -->
                <div
                    v-show="activeTab === 'danger'"
                    class="p-5 sm:p-7 rounded-2xl bg-slate-900/80 border border-rose-500/20 shadow-xl"
                >
                    <DeleteUserForm />
                </div>
            </div>

            <!-- 4. Interactive Level & Rank Roadmap Modal (Level 1 - 100) -->
            <Modal :show="isLevelModalOpen" @close="isLevelModalOpen = false" max-width="2xl">
                <div class="flex flex-col h-full max-h-[85vh] sm:max-h-[80vh] overflow-hidden bg-slate-900 text-slate-100">
                    <!-- Modal Header (Sticky) -->
                    <div class="p-5 sm:p-6 pb-4 border-b border-slate-800 bg-slate-900 shrink-0 flex items-start justify-between">
                        <div class="space-y-1">
                            <div class="inline-flex items-center space-x-1.5 px-3 py-0.5 rounded-full bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 text-[11px] font-bold uppercase tracking-wider">
                                <span>🏆 Jenjang Level & Pangkat</span>
                            </div>
                            <h3 class="text-xl sm:text-2xl font-black text-white tracking-tight">
                                Oxford Progression Roadmap 🚀
                            </h3>
                            <p class="text-xs text-slate-400">
                                Perjalanan penguasaan 5.900+ kosakata Oxford 3000 & 5000 dari Level 1 hingga 100.
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="isLevelModalOpen = false"
                            class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white text-xs transition-colors cursor-pointer"
                        >
                            ✕
                        </button>
                    </div>

                    <!-- Scrollable Modal Body -->
                    <div class="p-5 sm:p-6 space-y-5 overflow-y-auto flex-1 no-scrollbar">
                        <!-- Current Player Status Highlight Card -->
                        <div class="p-4 sm:p-5 rounded-2xl bg-gradient-to-r from-indigo-950/80 via-slate-950 to-purple-950/60 border border-indigo-500/40 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-xl">
                            <div class="flex items-center space-x-3.5 text-left w-full sm:w-auto">
                                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-indigo-500 to-pink-500 p-0.5 shadow-lg shadow-indigo-500/20 shrink-0">
                                    <div class="w-full h-full bg-slate-950 rounded-[14px] flex items-center justify-center text-2xl">
                                        {{ stats.rankDetails?.badge || '🥉' }}
                                    </div>
                                </div>
                                <div>
                                    <div class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">Pangkat Aktif Kamu</div>
                                    <div class="text-base sm:text-lg font-black text-white">
                                        {{ stats.rankTitle }}
                                    </div>
                                    <div class="text-xs text-indigo-300 font-medium">
                                        Level {{ stats.level }} • ⭐ {{ stats.xp.toLocaleString() }} XP
                                    </div>
                                </div>
                            </div>

                            <div class="w-full sm:w-auto text-left sm:text-right px-3 py-2 rounded-xl bg-slate-900/90 border border-slate-800">
                                <div class="text-[10px] text-slate-400 uppercase font-semibold">Menuju Level {{ stats.level + 1 }}</div>
                                <div class="text-xs font-bold text-amber-300">
                                    Sisa {{ stats.xpNeededForNext.toLocaleString() }} XP
                                </div>
                                <div class="text-[10px] text-emerald-400 font-mono">
                                    Progres: {{ stats.levelProgressPercentage }}%
                                </div>
                            </div>
                        </div>

                        <!-- Interactive Progression Curve Line Chart -->
                        <div class="p-4 sm:p-5 rounded-2xl bg-slate-950/90 border border-slate-800 space-y-3 shadow-inner">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                                <div class="flex items-center space-x-2">
                                    <span class="text-base">📈</span>
                                    <span class="text-xs font-black text-slate-200 tracking-wide uppercase">Kurva XP & Leveling (1 - 100)</span>
                                </div>
                                <div class="flex items-center space-x-2 text-[11px] text-slate-400 font-medium">
                                    <span>Puncak Lv. 100:</span>
                                    <span class="text-amber-400 font-mono font-bold">858.593 XP</span>
                                </div>
                            </div>

                            <!-- SVG Chart Container with Pointer Event Listeners -->
                            <div class="w-full bg-slate-900/90 rounded-xl p-2.5 sm:p-3 border border-slate-800/80 overflow-hidden relative group">
                                <svg
                                    ref="chartSvgRef"
                                    viewBox="0 0 570 175"
                                    class="w-full h-auto overflow-visible select-none cursor-crosshair"
                                    @mousemove="handleChartMouseMove"
                                    @touchmove.passive="handleChartTouchMove"
                                    @touchstart.passive="handleChartTouchMove"
                                    @mouseleave="handleChartMouseLeave"
                                    @touchend="handleChartMouseLeave"
                                >
                                    <defs>
                                        <!-- Gradient Fill for Area Under Curve -->
                                        <linearGradient id="levelCurveGradient" x1="0%" y1="0%" x2="0%" y2="100%">
                                            <stop offset="0%" stop-color="#8b5cf6" stop-opacity="0.45" />
                                            <stop offset="50%" stop-color="#6366f1" stop-opacity="0.2" />
                                            <stop offset="100%" stop-color="#3b82f6" stop-opacity="0.0" />
                                        </linearGradient>
                                        <!-- Gradient Stroke for Curve Line -->
                                        <linearGradient id="levelStrokeGradient" x1="0%" y1="0%" x2="100%" y2="0%">
                                            <stop offset="0%" stop-color="#38bdf8" />
                                            <stop offset="35%" stop-color="#818cf8" />
                                            <stop offset="70%" stop-color="#c084fc" />
                                            <stop offset="100%" stop-color="#fb7185" />
                                        </linearGradient>
                                        <!-- Tooltip Shadow Filter -->
                                        <filter id="tooltipShadow" x="-20%" y="-20%" width="140%" height="140%">
                                            <feDropShadow dx="0" dy="2" stdDeviation="3" flood-color="#000000" flood-opacity="0.6" />
                                        </filter>
                                    </defs>

                                    <!-- Y-Axis Label (Rotated on the far left) -->
                                    <text
                                        x="12"
                                        y="78"
                                        fill="#94a3b8"
                                        font-size="8"
                                        font-weight="bold"
                                        letter-spacing="1.2"
                                        transform="rotate(-90 12 78)"
                                        text-anchor="middle"
                                        font-family="sans-serif"
                                    >
                                        SUMBU Y: TOTAL XP
                                    </text>

                                    <!-- Top Y-Axis Indicator Header -->
                                    <text
                                        x="48"
                                        y="14"
                                        fill="#818cf8"
                                        font-size="8"
                                        font-weight="bold"
                                        font-family="sans-serif"
                                    >
                                        ▲ XP (Akumulasi)
                                    </text>

                                    <!-- Grid Lines (Horizontal XP levels) -->
                                    <line x1="48" y1="24" x2="542" y2="24" stroke="#334155" stroke-dasharray="3 3" stroke-width="0.8" opacity="0.4" />
                                    <text x="44" y="27" fill="#64748b" font-size="8" text-anchor="end" font-family="monospace">850k</text>

                                    <line x1="48" y1="62" x2="542" y2="62" stroke="#334155" stroke-dasharray="3 3" stroke-width="0.8" opacity="0.3" />
                                    <text x="44" y="65" fill="#64748b" font-size="8" text-anchor="end" font-family="monospace">500k</text>

                                    <line x1="48" y1="100" x2="542" y2="100" stroke="#334155" stroke-dasharray="3 3" stroke-width="0.8" opacity="0.3" />
                                    <text x="44" y="103" fill="#64748b" font-size="8" text-anchor="end" font-family="monospace">200k</text>

                                    <!-- Baseline X-axis -->
                                    <line x1="48" y1="137" x2="542" y2="137" stroke="#475569" stroke-width="1.2" opacity="0.7" />
                                    <text x="44" y="140" fill="#64748b" font-size="8" text-anchor="end" font-family="monospace">0 XP</text>

                                    <!-- Area Fill -->
                                    <path :d="chartAreaD" fill="url(#levelCurveGradient)" />

                                    <!-- Progression Line Path -->
                                    <path
                                        :d="chartPathD"
                                        fill="none"
                                        stroke="url(#levelStrokeGradient)"
                                        stroke-width="3"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />

                                    <!-- Tier Milestone Marks on Curve -->
                                    <g v-for="pt in chartSamplePoints" :key="pt.lvl">
                                        <circle
                                            :cx="pt.x"
                                            :cy="pt.y"
                                            r="3.5"
                                            fill="#0f172a"
                                            stroke="#a855f7"
                                            stroke-width="1.8"
                                        />
                                    </g>

                                    <!-- X-Axis Level Milestone Labels -->
                                    <text x="48" y="150" fill="#94a3b8" font-size="8.5" text-anchor="middle" font-weight="bold">Lv.1</text>
                                    <text x="123" y="150" fill="#64748b" font-size="8" text-anchor="middle">Lv.15</text>
                                    <text x="198" y="150" fill="#64748b" font-size="8" text-anchor="middle">Lv.30</text>
                                    <text x="295" y="150" fill="#64748b" font-size="8" text-anchor="middle">Lv.50</text>
                                    <text x="419" y="150" fill="#64748b" font-size="8" text-anchor="middle">Lv.75</text>
                                    <text x="542" y="150" fill="#f43f5e" font-size="8.5" text-anchor="middle" font-weight="bold">Lv.100</text>

                                    <!-- X-Axis Main Axis Label Title -->
                                    <text
                                        x="295"
                                        y="167"
                                        fill="#94a3b8"
                                        font-size="8.5"
                                        font-weight="bold"
                                        letter-spacing="1.2"
                                        text-anchor="middle"
                                        font-family="sans-serif"
                                    >
                                        SUMBU X: JENJANG LEVEL (1 — 100) ►
                                    </text>

                                    <!-- User Live Position Pinpoint & Radar Wave -->
                                    <g v-if="playerChartPos">
                                        <!-- Vertical Guide Line to X Axis -->
                                        <line
                                            :x1="playerChartPos.x"
                                            :y1="playerChartPos.y"
                                            :x2="playerChartPos.x"
                                            y2="137"
                                            stroke="#ec4899"
                                            stroke-dasharray="2 2"
                                            stroke-width="1.2"
                                            opacity="0.8"
                                        />

                                        <!-- Outer Glow / Ring Circle -->
                                        <circle
                                            :cx="playerChartPos.x"
                                            :cy="playerChartPos.y"
                                            r="9"
                                            fill="#ec4899"
                                            opacity="0.25"
                                        />

                                        <!-- Core Marker -->
                                        <circle
                                            :cx="playerChartPos.x"
                                            :cy="playerChartPos.y"
                                            r="5"
                                            fill="#f43f5e"
                                            stroke="#ffffff"
                                            stroke-width="2"
                                        />

                                        <!-- Pinpoint Tooltip Badge (hidden when hovered to prevent visual collision) -->
                                        <g
                                            v-if="!hoveredPoint"
                                            :transform="`translate(${Math.min(460, Math.max(70, playerChartPos.x))}, ${Math.max(22, playerChartPos.y - 14)})`"
                                        >
                                            <rect
                                                x="-38"
                                                y="-16"
                                                width="76"
                                                height="18"
                                                rx="9"
                                                fill="#0f172a"
                                                stroke="#f43f5e"
                                                stroke-width="1.5"
                                            />
                                            <text
                                                x="0"
                                                y="-4"
                                                fill="#ffffff"
                                                font-size="9"
                                                font-weight="bold"
                                                text-anchor="middle"
                                                font-family="sans-serif"
                                            >
                                                📍 Kamu (Lv. {{ stats.level }})
                                            </text>
                                        </g>
                                    </g>

                                    <!-- Interactive Hover State Indicator & Tooltip -->
                                    <g v-if="hoveredPoint">
                                        <!-- Vertical Crosshair Line -->
                                        <line
                                            :x1="hoveredPoint.x"
                                            y1="24"
                                            :x2="hoveredPoint.x"
                                            y2="137"
                                            stroke="#38bdf8"
                                            stroke-dasharray="2 2"
                                            stroke-width="1.5"
                                            opacity="0.9"
                                        />

                                        <!-- Active Hover Ring -->
                                        <circle
                                            :cx="hoveredPoint.x"
                                            :cy="hoveredPoint.y"
                                            r="8"
                                            fill="#38bdf8"
                                            opacity="0.35"
                                        />

                                        <!-- Active Hover Target Dot -->
                                        <circle
                                            :cx="hoveredPoint.x"
                                            :cy="hoveredPoint.y"
                                            r="4.5"
                                            fill="#0284c7"
                                            stroke="#ffffff"
                                            stroke-width="2"
                                        />

                                        <!-- Floating Detailed Tooltip -->
                                        <g
                                            :transform="`translate(${Math.min(465, Math.max(95, hoveredPoint.x))}, ${hoveredPoint.y > 55 ? hoveredPoint.y - 20 : hoveredPoint.y + 35})`"
                                        >
                                            <rect
                                                x="-75"
                                                y="-18"
                                                width="150"
                                                height="34"
                                                rx="8"
                                                fill="#020617"
                                                fill-opacity="0.96"
                                                stroke="#38bdf8"
                                                stroke-width="1.4"
                                                filter="url(#tooltipShadow)"
                                            />
                                            <text
                                                x="0"
                                                y="-4"
                                                fill="#ffffff"
                                                font-size="9"
                                                font-weight="bold"
                                                text-anchor="middle"
                                                font-family="sans-serif"
                                            >
                                                Level {{ hoveredPoint.lvl }} • {{ hoveredPoint.tier.badge }} {{ hoveredPoint.tier.name }}
                                            </text>
                                            <text
                                                x="0"
                                                y="9"
                                                fill="#38bdf8"
                                                font-size="8.5"
                                                font-weight="bold"
                                                text-anchor="middle"
                                                font-family="monospace"
                                            >
                                                ⭐ {{ hoveredPoint.xp.toLocaleString() }} XP • CEFR {{ hoveredPoint.tier.cefr }}
                                            </text>
                                        </g>
                                    </g>

                                    <!-- Transparent Overlay to Capture All Pointer Events Smoothly -->
                                    <rect
                                        x="0"
                                        y="0"
                                        width="570"
                                        height="175"
                                        fill="transparent"
                                        class="cursor-crosshair"
                                    />
                                </svg>
                            </div>

                            <!-- Live Inspection Details Card / Interactive Hint -->
                            <div v-if="hoveredPoint" class="p-2.5 rounded-xl bg-gradient-to-r from-sky-950/90 via-slate-900 to-indigo-950/90 border border-sky-500/40 flex items-center justify-between gap-2 shadow-lg transition-all">
                                <div class="flex items-center space-x-2 text-xs">
                                    <span class="text-base">{{ hoveredPoint.tier.badge }}</span>
                                    <span class="font-black text-white">Level {{ hoveredPoint.lvl }}</span>
                                    <span class="text-slate-300 font-semibold">({{ hoveredPoint.tier.name }})</span>
                                    <span class="px-2 py-0.5 rounded bg-sky-500/20 border border-sky-500/30 text-[10px] font-bold text-sky-300">
                                        Fokus {{ hoveredPoint.tier.cefr }}
                                    </span>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs font-mono font-bold text-amber-300">
                                        {{ hoveredPoint.xp.toLocaleString() }} XP
                                    </div>
                                    <div class="text-[9px] text-slate-400">
                                        {{ hoveredPoint.lvl > stats.level ? `+${(hoveredPoint.xp - stats.xp).toLocaleString()} XP lagi` : (hoveredPoint.lvl === stats.level ? 'Level aktif kamu 📍' : 'Sudah terlampaui ✓') }}
                                    </div>
                                </div>
                            </div>
                            <div v-else class="p-2 rounded-xl bg-slate-900/60 border border-slate-800/80 text-[11px] text-slate-400 text-center leading-relaxed">
                                💡 <strong>Sentuh atau geser kursor di atas kurva</strong> untuk menginspeksi target XP, pangkat tier, dan fokus CEFR dari Level 1 hingga 100.
                            </div>
                        </div>

                        <!-- 6 Rank Tiers List -->
                        <div class="space-y-3">
                            <div class="text-xs font-bold text-slate-300 uppercase tracking-wider">
                                🎖️ Daftar 6 Tier Pangkat & Benefit CEFR:
                            </div>
                            <div
                                v-for="t in allTiers"
                                :key="t.tier"
                                class="p-4 rounded-2xl border transition-all relative overflow-hidden"
                                :class="[
                                    stats.level >= t.min_level && stats.level <= t.max_level
                                        ? `bg-slate-900/95 ${t.border} shadow-xl ring-2 ring-indigo-500/40 scale-[1.01]`
                                        : stats.level > t.max_level
                                            ? 'bg-slate-900/50 border-slate-800/80 opacity-80'
                                            : 'bg-slate-950/40 border-slate-800/40 opacity-55'
                                ]"
                            >
                                <!-- Active Pulsing Border Glow -->
                                <div
                                    v-if="stats.level >= t.min_level && stats.level <= t.max_level"
                                    class="absolute top-0 left-0 w-1.5 h-full bg-gradient-to-b from-indigo-500 to-pink-500"
                                ></div>

                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-start space-x-3 text-left">
                                        <span class="text-2xl sm:text-3xl shrink-0 mt-0.5">{{ t.badge }}</span>
                                        <div class="space-y-0.5">
                                            <div class="flex items-center space-x-2 flex-wrap">
                                                <h4 class="font-extrabold text-white text-sm sm:text-base">
                                                    {{ t.name }}
                                                </h4>
                                                <span class="px-2 py-0.2 rounded-md bg-slate-800 border border-slate-700 text-[10px] font-bold" :class="t.text_color">
                                                    {{ t.level_range }}
                                                </span>
                                            </div>
                                            <div class="text-xs font-semibold text-indigo-300/90">
                                                🎯 Fokus: {{ t.cefr_focus }}
                                            </div>
                                            <p class="text-[11px] text-slate-400 leading-snug pt-0.5">
                                                {{ t.desc }}
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Status Pill -->
                                    <div class="shrink-0 text-right">
                                        <span
                                            v-if="stats.level > t.max_level"
                                            class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 text-[10px] font-bold"
                                        >
                                            <span>✓ Selesai</span>
                                        </span>
                                        <span
                                            v-else-if="stats.level >= t.min_level && stats.level <= t.max_level"
                                            class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-indigo-500/25 text-indigo-300 border border-indigo-400 text-[10px] font-extrabold animate-pulse shadow-md shadow-indigo-500/30"
                                        >
                                            <span>📍 Pangkat Saat Ini</span>
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-slate-800 text-slate-500 border border-slate-700/60 text-[10px] font-semibold"
                                        >
                                            <span>🔒 Min. Lv. {{ t.min_level }}</span>
                                        </span>

                                        <div class="text-[9px] text-slate-500 font-mono mt-1">
                                            Min: {{ t.min_xp.toLocaleString() }} XP
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- How to Earn XP Quick Guide -->
                        <div class="p-3.5 rounded-2xl bg-slate-950/70 border border-slate-800 text-left space-y-1.5 text-xs text-slate-400">
                            <div class="font-bold text-slate-300 uppercase text-[10px] tracking-wider flex items-center space-x-1">
                                <span>💡 Cara Cepat Menaikkan Level & Rank:</span>
                            </div>
                            <ul class="list-disc list-inside space-y-0.5 text-[11px] text-slate-400 leading-relaxed">
                                <li>Belajar kosakata harian (+40 s/d +100 XP per sesi sesuai level CEFR kata).</li>
                                <li>Tantangan Speed Challenge <strong>Spell Blaster</strong> (skor dan XP organik tanpa batas).</li>
                                <li>Pertahankan streak belajar harian berturut-turut untuk bonus ekstra XP!</li>
                            </ul>
                        </div>
                    </div>

                    <!-- Modal Sticky Footer (Always Visible) -->
                    <div class="p-4 sm:p-5 bg-slate-950/95 border-t border-slate-800 shrink-0 flex items-center justify-between gap-3">
                        <div class="text-[11px] text-slate-400 hidden sm:block">
                            Progress level disimpan otomatis di cloud ☁️
                        </div>
                        <button
                            type="button"
                            @click="isLevelModalOpen = false"
                            class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-lg shadow-indigo-600/30 transition-all cursor-pointer"
                        >
                            Tutup Roadmap
                        </button>
                    </div>
                </div>
            </Modal>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar {
    display: none;
}
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
