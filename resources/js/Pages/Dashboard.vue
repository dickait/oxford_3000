<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AudioButton from '@/Components/AudioButton.vue';
import Modal from '@/Components/Modal.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
    cefrStats: {
        type: Object,
        required: true,
    },
    tierStats: {
        type: Object,
        default: () => ({}),
    },
    recommendedWords: {
        type: Array,
        default: () => [],
    },
});

const isDifficultyModalOpen = ref(false);

const selectTierAndStart = (tier) => {
    isDifficultyModalOpen.value = false;
    router.visit(route('learn.index', { tier }));
};

const getCefrColor = (level) => {
    switch (level) {
        case 'A1': return { bg: 'bg-emerald-500/10', border: 'border-emerald-500/30', text: 'text-emerald-400', bar: 'bg-emerald-500' };
        case 'A2': return { bg: 'bg-sky-500/10', border: 'border-sky-500/30', text: 'text-sky-400', bar: 'bg-sky-500' };
        case 'B1': return { bg: 'bg-purple-500/10', border: 'border-purple-500/30', text: 'text-purple-400', bar: 'bg-purple-500' };
        case 'B2': return { bg: 'bg-amber-500/10', border: 'border-amber-500/30', text: 'text-amber-400', bar: 'bg-amber-500' };
        case 'C1': return { bg: 'bg-rose-500/10', border: 'border-rose-500/30', text: 'text-rose-400', bar: 'bg-rose-500' };
        default: return { bg: 'bg-slate-500/10', border: 'border-slate-500/30', text: 'text-slate-400', bar: 'bg-slate-500' };
    }
};
</script>

<template>
    <Head title="Dashboard Belajar" />

    <AuthenticatedLayout>
        <div class="space-y-4 sm:space-y-8 pb-8 sm:pb-4">
            <!-- 1. Hero Gamification Card -->
            <div class="relative overflow-hidden rounded-2xl sm:rounded-3xl bg-gradient-to-r from-slate-900 via-indigo-950/60 to-slate-900 border border-indigo-500/20 p-4 sm:p-7 lg:p-8 shadow-2xl shadow-indigo-950/50">
                <div class="absolute -right-16 -top-16 w-64 h-64 rounded-full bg-indigo-600/15 blur-3xl pointer-events-none"></div>
                <div class="absolute -left-16 -bottom-16 w-64 h-64 rounded-full bg-purple-600/15 blur-3xl pointer-events-none"></div>

                <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4 sm:gap-6">
                    <div class="space-y-1.5 sm:space-y-2">
                        <Link
                            :href="route('profile.edit')"
                            class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 sm:px-3 sm:py-1 rounded-full bg-indigo-500/15 hover:bg-indigo-500/25 border border-indigo-500/30 text-indigo-300 hover:text-white text-[11px] sm:text-xs font-semibold transition-all cursor-pointer"
                            title="Klik untuk melihat Jenjang Level di Profil"
                        >
                            <span>🚀</span>
                            <span>Level {{ stats.level }} — {{ stats.rankTitle || 'Novice Explorer' }}</span>
                            <span class="text-[10px] text-indigo-400 font-normal">→</span>
                        </Link>
                        <h1 class="text-xl sm:text-3xl font-extrabold text-white tracking-tight leading-snug">
                            Halo, <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-300 via-purple-200 to-pink-300">{{ $page.props.auth?.user?.name || 'Explorer' }}</span>! 👋
                        </h1>
                        <p class="text-slate-400 text-xs sm:text-sm max-w-xl leading-relaxed">
                            Kuasai ribuan kosakata Oxford 3000 & 5000 hari ini. Jaga streak belajarmu dan tingkatkan level kemampuan bahasa Inggrismu!
                        </p>
                    </div>

                    <!-- XP & Level Progress Pill (Link to Profile) -->
                    <Link
                        :href="route('profile.edit')"
                        class="flex flex-col w-full md:w-auto md:min-w-[280px] p-3 sm:p-4 rounded-xl sm:rounded-2xl bg-slate-900/80 hover:bg-slate-900 border border-slate-800 hover:border-indigo-500/40 backdrop-blur-sm space-y-2 transition-all group cursor-pointer"
                        title="Klik untuk melihat Roadmap Jenjang Level 1-100"
                    >
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-slate-400 group-hover:text-indigo-300 font-medium transition-colors flex items-center space-x-1">
                                <span>Progres Level {{ stats.level }}</span>
                                <span class="text-[10px] text-indigo-400">ℹ️</span>
                            </span>
                            <span class="text-indigo-400 font-bold font-mono">{{ stats.xp.toLocaleString() }} / {{ stats.xpForNextLevel.toLocaleString() }} XP</span>
                        </div>
                        <!-- Progress Bar -->
                        <div class="w-full h-2.5 sm:h-3 rounded-full bg-slate-800 overflow-hidden p-0.5 border border-slate-700/50 group-hover:border-indigo-500/40 transition-colors">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500 transition-all duration-500"
                                :style="{ width: `${stats.levelProgressPercentage}%` }"
                            ></div>
                        </div>
                        <div class="flex justify-between items-center text-[10px] sm:text-[11px] text-slate-400">
                            <span>Menuju Level {{ stats.level + 1 }}</span>
                            <span class="text-emerald-400 font-bold">{{ stats.levelProgressPercentage }}%</span>
                        </div>
                    </Link>
                </div>
            </div>

            <!-- 2. Daily Streak & Core Stats Grid (2 Cols on Mobile, 4 Cols on Desktop) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
                <!-- Streak Card -->
                <div class="p-3.5 sm:p-5 rounded-xl sm:rounded-2xl bg-slate-900/60 border border-slate-800/80 hover:border-orange-500/30 transition-all duration-200 flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Streak</span>
                        <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-lg sm:rounded-xl bg-orange-500/10 border border-orange-500/20 flex items-center justify-center text-sm sm:text-lg">
                            🔥
                        </div>
                    </div>
                    <div class="mt-2.5 sm:mt-3">
                        <div class="text-2xl sm:text-3xl font-black text-orange-400 leading-tight">
                            {{ stats.streakCount }} <span class="text-xs sm:text-sm font-normal text-slate-400">Hari</span>
                        </div>
                        <p class="text-[10px] sm:text-xs text-slate-400 mt-1">
                            <span v-if="stats.hasStudiedToday" class="text-emerald-400 font-medium">✓ Aktif hari ini</span>
                            <span v-else class="text-amber-400 font-medium">Belum belajar</span>
                        </p>
                    </div>
                </div>

                <!-- SRS Due Reviews -->
                <div class="p-3.5 sm:p-5 rounded-xl sm:rounded-2xl bg-slate-900/60 border border-slate-800/80 hover:border-emerald-500/30 transition-all duration-200 flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Due Review</span>
                        <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-lg sm:rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-sm sm:text-lg">
                            🔁
                        </div>
                    </div>
                    <div class="mt-2.5 sm:mt-3">
                        <div class="text-2xl sm:text-3xl font-black text-emerald-400 leading-tight">
                            {{ stats.dueReviewCount }} <span class="text-xs sm:text-sm font-normal text-slate-400">Kata</span>
                        </div>
                        <p class="text-[10px] sm:text-xs text-slate-400 mt-1">Jadwal SRS</p>
                    </div>
                </div>

                <!-- Mastered & Learning Words -->
                <div class="p-3.5 sm:p-5 rounded-xl sm:rounded-2xl bg-slate-900/60 border border-slate-800/80 hover:border-indigo-500/30 transition-all duration-200 flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Dikuasai & Belajar</span>
                        <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-lg sm:rounded-xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center text-sm sm:text-lg">
                            🏆
                        </div>
                    </div>
                    <div class="mt-2.5 sm:mt-3">
                        <div class="flex items-baseline gap-2 flex-wrap">
                            <span class="text-2xl sm:text-3xl font-black text-emerald-400 leading-tight">
                                {{ stats.masteredCount }}
                            </span>
                            <span class="text-[10px] sm:text-xs font-semibold px-2 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-300">
                                Dikuasai
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-[10px] sm:text-xs text-slate-400 mt-1.5 pt-1.5 border-t border-slate-800/60">
                            <span class="text-indigo-300 font-medium">📖 {{ stats.learningCount }} Belajar</span>
                            <span>/ {{ stats.totalWordsInApp }} Total</span>
                        </div>
                    </div>
                </div>

                <!-- Streak Freeze Protection -->
                <div class="p-3.5 sm:p-5 rounded-xl sm:rounded-2xl bg-slate-900/60 border border-slate-800/80 hover:border-sky-500/30 transition-all duration-200 flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Freeze</span>
                        <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-lg sm:rounded-xl bg-sky-500/10 border border-sky-500/20 flex items-center justify-center text-sm sm:text-lg">
                            🛡️
                        </div>
                    </div>
                    <div class="mt-2.5 sm:mt-3">
                        <div class="text-2xl sm:text-3xl font-black text-sky-400 leading-tight">
                            {{ stats.streakFreezeCount }} <span class="text-xs sm:text-sm font-normal text-slate-400">Tersedia</span>
                        </div>
                        <p class="text-[10px] sm:text-xs text-slate-400 mt-1">Perlindungan absen</p>
                    </div>
                </div>
            </div>

            <!-- 3. Quick Action Playcards (Game & Learning Hub) -->
            <div>
                <div class="flex items-center justify-between mb-3 sm:mb-4">
                    <h2 class="text-base sm:text-lg font-bold text-white tracking-tight flex items-center space-x-2">
                        <span>🎮</span>
                        <span>Mode Belajar & Game</span>
                    </h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-5">
                    <!-- Action 0: Vocab Adventure (Tower of Words RPG) -->
                    <Link
                        :href="route('tower.arena')"
                        class="relative group overflow-hidden rounded-2xl bg-gradient-to-br from-amber-950/60 via-slate-900 to-red-950/40 border border-amber-500/40 p-4 sm:p-6 flex flex-col justify-between hover:scale-[1.01] transition-all duration-200 shadow-xl shadow-amber-950/30"
                    >
                        <div class="space-y-1.5 sm:space-y-2">
                            <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-md bg-amber-500/20 text-amber-300 border border-amber-500/40 text-[10px] sm:text-[11px] font-bold uppercase tracking-wider animate-pulse">
                                🏰 8-Bit Vocab RPG
                            </div>
                            <h3 class="text-lg sm:text-xl font-bold text-white group-hover:text-amber-300 transition-colors">Tower of Words</h3>
                            <p class="text-slate-400 text-xs leading-relaxed">
                                Petualangan dungeon 100 lantai! Lawan monster camp, kalahkan Raid Boss dengan mantra ejaan, dan kumpulkan loot!
                            </p>
                        </div>
                        <div class="mt-4 sm:mt-6 pt-3 sm:pt-4 border-t border-slate-800/60 flex items-center justify-between">
                            <span class="text-xs font-medium text-amber-400">Lantai 1–100</span>
                            <span class="inline-flex items-center space-x-1 px-3.5 py-1.5 sm:px-4 sm:py-2 rounded-xl bg-gradient-to-r from-amber-500 to-yellow-500 group-hover:from-amber-400 group-hover:to-yellow-400 text-slate-950 font-extrabold text-xs transition-colors shadow-lg shadow-amber-500/30">
                                <span>Mulai Menara</span>
                                <span>➔</span>
                            </span>
                        </div>
                    </Link>

                    <!-- Action 1: Spell Blaster Speed Challenge -->
                    <Link
                        :href="route('games.spell-blaster')"
                        class="relative group overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-900/50 via-slate-900 to-purple-950/40 border border-indigo-500/30 p-4 sm:p-6 flex flex-col justify-between hover:scale-[1.01] transition-all duration-200 shadow-xl shadow-indigo-950/20"
                    >
                        <div class="space-y-1.5 sm:space-y-2">
                            <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-md bg-indigo-500/20 text-indigo-300 text-[10px] sm:text-[11px] font-bold uppercase tracking-wider">
                                ⚡ Speed Challenge
                            </div>
                            <h3 class="text-lg sm:text-xl font-bold text-white group-hover:text-indigo-300 transition-colors">Spell Blaster</h3>
                            <p class="text-slate-400 text-xs leading-relaxed">
                                Arcade susun huruf 60 detik. Tembak huruf jatuh secara beruntun dan kumpulkan kombo multiplier tertinggi!
                            </p>
                        </div>
                        <div class="mt-4 sm:mt-6 pt-3 sm:pt-4 border-t border-slate-800/60 flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-400">Durasi: 60 Detik</span>
                            <span class="inline-flex items-center space-x-1 px-3.5 py-1.5 sm:px-4 sm:py-2 rounded-xl bg-indigo-600 group-hover:bg-indigo-500 text-white font-semibold text-xs transition-colors shadow-lg shadow-indigo-600/30">
                                <span>Mainkan</span>
                                <span>➔</span>
                            </span>
                        </div>
                    </Link>

                    <!-- Action 2: Learn New Words (Opens Difficulty Modal) -->
                    <div
                        @click="isDifficultyModalOpen = true"
                        class="relative group overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-900/40 via-slate-900 to-slate-900 border border-emerald-500/30 p-4 sm:p-6 flex flex-col justify-between hover:scale-[1.01] transition-all duration-200 shadow-xl shadow-emerald-950/20 cursor-pointer"
                    >
                        <div class="space-y-1.5 sm:space-y-2">
                            <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-md bg-emerald-500/20 text-emerald-300 text-[10px] sm:text-[11px] font-bold uppercase tracking-wider">
                                📖 Flashcard Harian
                            </div>
                            <h3 class="text-lg sm:text-xl font-bold text-white group-hover:text-emerald-300 transition-colors">Pelajari Kata Baru</h3>
                            <p class="text-slate-400 text-xs leading-relaxed">
                                Pelajari 5 kata Oxford baru dengan kartu 3D flip interaktif. Pilih tingkat kesulitan sesuai kemampuanmu!
                            </p>
                        </div>
                        <div class="mt-4 sm:mt-6 pt-3 sm:pt-4 border-t border-slate-800/60 flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-400">Pilih Level</span>
                            <span class="inline-flex items-center space-x-1 px-3.5 py-1.5 sm:px-4 sm:py-2 rounded-xl bg-emerald-600 group-hover:bg-emerald-500 text-white font-semibold text-xs transition-colors shadow-lg shadow-emerald-600/30">
                                <span>Pilih Level</span>
                                <span>➔</span>
                            </span>
                        </div>
                    </div>

                    <!-- Action 3: Vocabulary Pokédex -->
                    <Link
                        :href="route('pokedex')"
                        class="relative group overflow-hidden rounded-2xl bg-gradient-to-br from-sky-900/40 via-slate-900 to-slate-900 border border-sky-500/30 p-4 sm:p-6 flex flex-col justify-between hover:scale-[1.01] transition-all duration-200 shadow-xl shadow-sky-950/20"
                    >
                        <div class="space-y-1.5 sm:space-y-2">
                            <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-md bg-sky-500/20 text-sky-300 text-[10px] sm:text-[11px] font-bold uppercase tracking-wider">
                                📚 Katalog Kosakata
                            </div>
                            <h3 class="text-lg sm:text-xl font-bold text-white group-hover:text-sky-300 transition-colors">Pokédex Kosakata</h3>
                            <p class="text-slate-400 text-xs leading-relaxed">
                                Telusuri katalog kosakata Oxford 3000 & 5000. Cari kata, dengarkan pelafalan audio, dan cek statusmu.
                            </p>
                        </div>
                        <div class="mt-4 sm:mt-6 pt-3 sm:pt-4 border-t border-slate-800/60 flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-400">{{ stats.totalWordsInApp }} Kata</span>
                            <span class="inline-flex items-center space-x-1 px-3.5 py-1.5 sm:px-4 sm:py-2 rounded-xl bg-sky-600 group-hover:bg-sky-500 text-white font-semibold text-xs transition-colors shadow-lg shadow-sky-600/30">
                                <span>Buka</span>
                                <span>➔</span>
                            </span>
                        </div>
                    </Link>
                </div>
            </div>

            <!-- 4. CEFR Mastery Progress Breakdown (2 Cols on Mobile, 4 Cols on Desktop) -->
            <div class="p-4 sm:p-6 lg:p-7 rounded-2xl sm:rounded-3xl bg-slate-900/60 border border-slate-800/80 space-y-4 sm:space-y-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base sm:text-lg font-bold text-white tracking-tight flex items-center space-x-2">
                            <span>📊</span>
                            <span>Penguasaan Level CEFR</span>
                        </h2>
                        <p class="text-slate-400 text-xs mt-0.5">Persentase kata yang sudah Anda kuasai (Status Mastered) per level</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5 sm:gap-4">
                    <div
                        v-for="(item, level) in cefrStats"
                        :key="level"
                        :class="['p-3 sm:p-4 rounded-xl sm:rounded-2xl border transition-all duration-200', getCefrColor(level).bg, getCefrColor(level).border]"
                    >
                        <div class="flex justify-between items-center mb-2 sm:mb-3">
                            <span :class="['px-2 py-0.5 rounded-full text-[11px] sm:text-xs font-black uppercase tracking-wider', getCefrColor(level).text]">
                                {{ level }}
                            </span>
                            <span class="text-[11px] sm:text-xs font-bold text-slate-300">{{ item.mastered }}/{{ item.total }}</span>
                        </div>
                        <!-- Progress Bar -->
                        <div class="w-full h-1.5 sm:h-2 rounded-full bg-slate-800/80 overflow-hidden mb-1.5 sm:mb-2">
                            <div
                                :class="['h-full rounded-full transition-all duration-500', getCefrColor(level).bar]"
                                :style="{ width: `${item.percentage}%` }"
                            ></div>
                        </div>
                        <div class="text-right text-[10px] sm:text-[11px] font-semibold text-slate-400">
                            {{ item.percentage }}% Selesai
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. Recommended Words for Today -->
            <div v-if="recommendedWords.length > 0" class="space-y-3 sm:space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base sm:text-lg font-bold text-white tracking-tight flex items-center space-x-2">
                        <span>✨</span>
                        <span>Rekomendasi Hari Ini</span>
                    </h2>
                    <Link :href="route('pokedex')" class="text-xs text-indigo-400 hover:text-indigo-300 font-medium">
                        Semua kata →
                    </Link>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                    <div
                        v-for="item in recommendedWords"
                        :key="item.id"
                        class="p-4 sm:p-5 rounded-xl sm:rounded-2xl bg-slate-900/70 border border-slate-800/80 hover:border-indigo-500/40 transition-all duration-200 flex flex-col justify-between group"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="flex items-center space-x-2">
                                        <span class="text-base sm:text-lg font-bold text-white group-hover:text-indigo-300 transition-colors">{{ item.word }}</span>
                                        <AudioButton :word="item.word" size="sm" />
                                    </div>
                                    <div v-if="item.ipa" class="text-[11px] font-mono text-indigo-300/90 mt-0.5">
                                        {{ item.ipa }}
                                    </div>
                                    <span class="text-[11px] font-medium text-slate-400 italic">{{ item.pos }}</span>
                                </div>
                                <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0', getCefrColor(item.cefr).bg, getCefrColor(item.cefr).text]">
                                    {{ item.cefr }}
                                </span>
                            </div>

                            <!-- Arti Indonesia -->
                            <p class="text-xs sm:text-sm font-semibold text-slate-200 mt-2 sm:mt-2.5">{{ item.meaning }}</p>

                            <!-- Definisi Indonesia (Italic) -->
                            <p v-if="item.definition" class="text-xs text-slate-400 italic mt-1 leading-relaxed">{{ item.definition }}</p>

                            <!-- Contoh Kalimat dengan Audio -->
                            <div v-if="item.example" class="mt-2.5 p-2.5 rounded-xl bg-indigo-950/30 border border-indigo-500/20 space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-400">
                                        📖 Contoh Kalimat
                                    </span>
                                    <AudioButton :word="item.example" size="sm" />
                                </div>
                                <p class="text-xs text-indigo-100 italic leading-relaxed">
                                    "{{ item.example }}"
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Pemilihan Tingkat Kesulitan (Difficulty Tier Selection) -->
        <Modal :show="isDifficultyModalOpen" @close="isDifficultyModalOpen = false" max-width="2xl">
            <div class="p-5 sm:p-7 bg-slate-900 text-slate-100 rounded-3xl space-y-5 border border-slate-800">
                <!-- Header Modal -->
                <div class="flex items-start justify-between pb-3 border-b border-slate-800">
                    <div>
                        <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-[11px] font-semibold mb-1">
                            <span>🎯</span>
                            <span>Target Kosakata</span>
                        </div>
                        <h2 class="text-xl sm:text-2xl font-black text-white tracking-tight">Pilih Tingkat Kesulitan</h2>
                        <p class="text-slate-400 text-xs sm:text-sm mt-0.5">
                            Pilih level kosakata Oxford yang ingin Anda pelajari pada sesi 5 kata hari ini:
                        </p>
                    </div>
                    <button
                        @click="isDifficultyModalOpen = false"
                        class="w-8 h-8 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white flex items-center justify-center transition-colors text-sm cursor-pointer"
                    >
                        ✕
                    </button>
                </div>

                <!-- Tier Option Cards Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <!-- 1. Beginner (A1-A2) -->
                    <div
                        @click="selectTierAndStart('beginner')"
                        class="p-4 sm:p-5 rounded-2xl bg-gradient-to-br from-emerald-950/40 via-slate-950 to-slate-950 border border-emerald-500/30 hover:border-emerald-400 hover:scale-[1.02] active:scale-[0.99] transition-all duration-200 cursor-pointer flex flex-col justify-between group shadow-lg shadow-emerald-950/20"
                    >
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-2xl">🌱</span>
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 border border-emerald-500/40 text-emerald-300 text-[11px] font-bold">
                                    A1 & A2
                                </span>
                            </div>
                            <h3 class="text-base font-bold text-white group-hover:text-emerald-300 transition-colors">
                                Beginner (Pemula)
                            </h3>
                            <p class="text-slate-400 text-xs leading-relaxed">
                                Kosakata fundamental, aktivitas harian, benda sekitar, dan percakapan dasar.
                            </p>
                        </div>
                        <div class="mt-4 pt-2.5 border-t border-slate-800/80 flex items-center justify-between text-xs">
                            <span class="text-slate-400 text-[11px] font-medium">
                                {{ tierStats?.beginner?.unseen ?? 0 }} kata belum dipelajari
                            </span>
                            <span class="text-emerald-400 font-semibold group-hover:translate-x-1 transition-transform">
                                Mulai ➔
                            </span>
                        </div>
                    </div>

                    <!-- 2. Intermediate (B1-B2) -->
                    <div
                        @click="selectTierAndStart('intermediate')"
                        class="p-4 sm:p-5 rounded-2xl bg-gradient-to-br from-purple-950/40 via-slate-950 to-slate-950 border border-purple-500/30 hover:border-purple-400 hover:scale-[1.02] active:scale-[0.99] transition-all duration-200 cursor-pointer flex flex-col justify-between group shadow-lg shadow-purple-950/20"
                    >
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-2xl">⚡</span>
                                <span class="px-2.5 py-0.5 rounded-full bg-purple-500/20 border border-purple-500/40 text-purple-300 text-[11px] font-bold">
                                    B1 & B2
                                </span>
                            </div>
                            <h3 class="text-base font-bold text-white group-hover:text-purple-300 transition-colors">
                                Intermediate (Menengah)
                            </h3>
                            <p class="text-slate-400 text-xs leading-relaxed">
                                Komunikasi aktif, argumen & opini, situasi kerja, dan percakapan sosial luas.
                            </p>
                        </div>
                        <div class="mt-4 pt-2.5 border-t border-slate-800/80 flex items-center justify-between text-xs">
                            <span class="text-slate-400 text-[11px] font-medium">
                                {{ tierStats?.intermediate?.unseen ?? 0 }} kata belum dipelajari
                            </span>
                            <span class="text-purple-400 font-semibold group-hover:translate-x-1 transition-transform">
                                Mulai ➔
                            </span>
                        </div>
                    </div>

                    <!-- 3. Advanced (C1) -->
                    <div
                        @click="selectTierAndStart('advanced')"
                        class="p-4 sm:p-5 rounded-2xl bg-gradient-to-br from-rose-950/40 via-slate-950 to-slate-950 border border-rose-500/30 hover:border-rose-400 hover:scale-[1.02] active:scale-[0.99] transition-all duration-200 cursor-pointer flex flex-col justify-between group shadow-lg shadow-rose-950/20"
                    >
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-2xl">🔥</span>
                                <span class="px-2.5 py-0.5 rounded-full bg-rose-500/20 border border-rose-500/40 text-rose-300 text-[11px] font-bold">
                                    C1
                                </span>
                            </div>
                            <h3 class="text-base font-bold text-white group-hover:text-rose-300 transition-colors">
                                Advanced (Mahir)
                            </h3>
                            <p class="text-slate-400 text-xs leading-relaxed">
                                Kosakata profesional mendalam, teks akademis, literatur, dan nuansa makna kompleks.
                            </p>
                        </div>
                        <div class="mt-4 pt-2.5 border-t border-slate-800/80 flex items-center justify-between text-xs">
                            <span class="text-slate-400 text-[11px] font-medium">
                                {{ tierStats?.advanced?.unseen ?? 0 }} kata belum dipelajari
                            </span>
                            <span class="text-rose-400 font-semibold group-hover:translate-x-1 transition-transform">
                                Mulai ➔
                            </span>
                        </div>
                    </div>

                    <!-- 4. Mixed / Adaptive -->
                    <div
                        @click="selectTierAndStart('mixed')"
                        class="p-4 sm:p-5 rounded-2xl bg-gradient-to-br from-indigo-950/40 via-slate-950 to-slate-950 border border-indigo-500/30 hover:border-indigo-400 hover:scale-[1.02] active:scale-[0.99] transition-all duration-200 cursor-pointer flex flex-col justify-between group shadow-lg shadow-indigo-950/20"
                    >
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-2xl">✨</span>
                                <span class="px-2.5 py-0.5 rounded-full bg-indigo-500/20 border border-indigo-500/40 text-indigo-300 text-[11px] font-bold">
                                    Semua Level (A1-C1)
                                </span>
                            </div>
                            <h3 class="text-base font-bold text-white group-hover:text-indigo-300 transition-colors">
                                Adaptif (Campuran)
                            </h3>
                            <p class="text-slate-400 text-xs leading-relaxed">
                                Rekomendasi otomatis sistem Oxford, memprioritaskan kata yang belum dipelajari secara bertahap.
                            </p>
                        </div>
                        <div class="mt-4 pt-2.5 border-t border-slate-800/80 flex items-center justify-between text-xs">
                            <span class="text-slate-400 text-[11px] font-medium">
                                {{ tierStats?.mixed?.unseen ?? 0 }} total kata tersedia
                            </span>
                            <span class="text-indigo-400 font-semibold group-hover:translate-x-1 transition-transform">
                                Mulai ➔
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
