<script setup>
import { computed, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import LevelRoadmapModal from '@/Components/LevelRoadmapModal.vue';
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
</script>

<template>
    <Head title="Profil Pengguna">
        <meta head-key="description" name="description" content="Kelola informasi akun VOCAB, target belajar harian, dan preferensi penguasaan kosakata bahasa Inggris Anda." />
    </Head>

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
                                <span
                                    v-if="user.role === 'super_admin'"
                                    class="px-2 py-0.5 rounded-md bg-amber-500/15 border border-amber-500/30 text-amber-300 font-bold text-[10px] uppercase"
                                >
                                    👑 Super Admin
                                </span>
                                <span
                                    v-else-if="user.role === 'admin'"
                                    class="px-2 py-0.5 rounded-md bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 font-bold text-[10px] uppercase"
                                >
                                    🛡️ Admin
                                </span>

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

            <!-- Admin Management Banner if user is Admin/Super Admin -->
            <div
                v-if="user.role === 'super_admin' || user.role === 'admin'"
                class="p-4 sm:p-5 rounded-2xl bg-gradient-to-r from-purple-950/40 via-indigo-950/30 to-slate-900/80 border border-purple-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-lg shadow-purple-900/10 backdrop-blur-md"
            >
                <div class="flex items-center space-x-3.5">
                    <span class="text-2xl p-2.5 rounded-xl bg-purple-500/15 border border-purple-500/30 shrink-0">👑</span>
                    <div>
                        <div class="flex items-center space-x-2">
                            <h3 class="text-sm sm:text-base font-bold text-white">Panel Manajemen Pengguna & Akun</h3>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-500/20 text-purple-300 border border-purple-500/35 uppercase">
                                {{ user.role === 'super_admin' ? 'Super Admin' : 'Admin' }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-400 mt-0.5">
                            Kelola seluruh pengguna, hak akses peran (roles), status aktif akun, dan reset kata sandi.
                        </p>
                    </div>
                </div>

                <Link
                    :href="route('admin.users.index')"
                    class="inline-flex items-center justify-center space-x-1.5 px-4 py-2 rounded-xl bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-500 hover:to-indigo-500 text-white font-semibold text-xs transition-all shadow-md shadow-purple-600/20 active:scale-95 shrink-0 border border-purple-400/30"
                >
                    <span>Buka Panel Manajemen</span>
                    <span>→</span>
                </Link>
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
            <LevelRoadmapModal
                :show="isLevelModalOpen"
                :stats="stats"
                :all-tiers="allTiers"
                @close="isLevelModalOpen = false"
            />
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
