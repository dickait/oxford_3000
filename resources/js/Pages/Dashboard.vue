<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AudioButton from '@/Components/AudioButton.vue';
import LearnTargetModal from '@/Components/LearnTargetModal.vue';
import LevelRoadmapModal from '@/Components/LevelRoadmapModal.vue';
import StudyCalendarCard from '@/Components/StudyCalendarCard.vue';
import StudyActivityChartCard from '@/Components/StudyActivityChartCard.vue';
import { Head, Link } from '@inertiajs/vue3';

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
    allTiers: {
        type: Array,
        default: () => [],
    },
    recommendedWords: {
        type: Array,
        default: () => [],
    },
    studyCalendar: {
        type: Object,
        default: () => ({}),
    },
    chartData: {
        type: Object,
        default: () => ({}),
    },
});

const isDifficultyModalOpen = ref(false);
const isLevelModalOpen = ref(false);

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
    <Head title="Dashboard Belajar">
        <meta head-key="description" name="description" content="Pantau aktivitas belajar kosakata harian, pencapaian level CEFR, perolehan XP, dan rekor streak Anda." />
        <meta head-key="og:title" property="og:title" content="Dashboard Belajar — VOCAB" />
        <meta head-key="og:description" property="og:description" content="Pantau aktivitas belajar kosakata harian, pencapaian level CEFR, perolehan XP, dan rekor streak Anda." />
    </Head>

    <AuthenticatedLayout>
        <div class="space-y-4 sm:space-y-8 pb-8 sm:pb-4">
            <!-- 1. Hero Gamification Card -->
            <div class="relative overflow-hidden rounded-2xl sm:rounded-3xl bg-gradient-to-r from-slate-900 via-indigo-950/60 to-slate-900 border border-indigo-500/20 p-4 sm:p-7 lg:p-8 shadow-2xl shadow-indigo-950/50">
                <div class="absolute -right-16 -top-16 w-64 h-64 rounded-full bg-indigo-600/15 blur-3xl pointer-events-none"></div>
                <div class="absolute -left-16 -bottom-16 w-64 h-64 rounded-full bg-purple-600/15 blur-3xl pointer-events-none"></div>

                <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4 sm:gap-6">
                    <div class="space-y-1.5 sm:space-y-2">
                        <button
                            type="button"
                            @click="isLevelModalOpen = true"
                            class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 sm:px-3 sm:py-1 rounded-full bg-indigo-500/15 hover:bg-indigo-500/25 border border-indigo-500/30 text-indigo-300 hover:text-white text-[11px] sm:text-xs font-semibold transition-all cursor-pointer"
                            title="Klik untuk melihat Roadmap Jenjang Level 1-100"
                        >
                            <span>🚀</span>
                            <span>Level {{ stats.level }} — {{ stats.rankTitle || 'Novice Explorer' }}</span>
                            <span class="text-[10px] text-indigo-400 font-normal">→</span>
                        </button>
                        <h1 class="text-xl sm:text-3xl font-extrabold text-white tracking-tight leading-snug">
                            Halo, <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-300 via-purple-200 to-pink-300">{{ $page.props.auth?.user?.name || 'Explorer' }}</span>! 👋
                        </h1>
                        <p class="text-slate-400 text-xs sm:text-sm max-w-xl leading-relaxed">
                            Kuasai ribuan kosakata Oxford 3000 & 5000 hari ini. Jaga streak belajarmu dan tingkatkan level kemampuan bahasa Inggrismu!
                        </p>
                    </div>

                    <!-- XP & Level Progress Pill (Opens Roadmap Modal directly) -->
                    <div
                        role="button"
                        tabindex="0"
                        @click="isLevelModalOpen = true"
                        @keydown.enter="isLevelModalOpen = true"
                        @keydown.space.prevent="isLevelModalOpen = true"
                        class="flex flex-col w-full md:w-auto md:min-w-[280px] p-3 sm:p-4 rounded-xl sm:rounded-2xl bg-slate-900/80 hover:bg-slate-900 border border-slate-800 hover:border-indigo-500/40 backdrop-blur-sm space-y-2 transition-all group cursor-pointer select-none"
                        title="Klik untuk melihat Roadmap Jenjang Level 1-100"
                    >
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-slate-400 group-hover:text-indigo-300 font-medium transition-colors flex items-center space-x-1">
                                <span>Progres Level {{ stats.level }}</span>
                                <span class="text-[10px] text-indigo-400">ℹ️</span>
                            </span>
                            <span class="text-indigo-400 font-bold font-mono">{{ (stats.xp || 0).toLocaleString() }} / {{ (stats.xpForNextLevel || 0).toLocaleString() }} XP</span>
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
                    </div>
                </div>
            </div>

            <!-- 2. Statistik & Aktivitas Belajar Terpadu (Core Stats + POS Stacked Bar Chart) -->
            <StudyActivityChartCard
                v-if="chartData && chartData.days"
                :chart-data="chartData"
                :stats="stats"
            />

            <!-- 3. Hub Aksi Belajar (Kiri) & Kalender Habit Tracker (Kanan) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-stretch">
                <!-- Kolom Kiri: Mode Belajar & Game (7 dari 12 kolom di Desktop) -->
                <div class="lg:col-span-7 xl:col-span-7 space-y-3 sm:space-y-4 flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base sm:text-lg font-bold text-white tracking-tight flex items-center space-x-2">
                            <span>🎮</span>
                            <span>Mode Belajar & Game</span>
                        </h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 flex-1">
                        <!-- Action 1: Learn New Words (Hero Banner - Span 2 Columns) -->
                        <div
                            @click="isDifficultyModalOpen = true"
                            class="sm:col-span-2 relative group overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-950/60 via-slate-900 to-slate-900 border border-emerald-500/30 p-4 sm:p-5 flex flex-col justify-between hover:border-emerald-400/50 hover:scale-[1.005] transition-all duration-200 shadow-xl shadow-emerald-950/20 cursor-pointer"
                        >
                            <div class="space-y-1.5 sm:space-y-2">
                                <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-md bg-emerald-500/20 text-emerald-300 text-[10px] sm:text-[11px] font-bold uppercase tracking-wider">
                                    📖 Flashcard Harian
                                </div>
                                <h3 class="text-lg sm:text-xl font-bold text-white group-hover:text-emerald-300 transition-colors">Pelajari Kata Baru</h3>
                                <p class="text-slate-400 text-xs leading-relaxed max-w-xl">
                                    Pelajari 5 kata Oxford baru dengan kartu 3D flip interaktif. Sesuaikan level kesulitan dan kuasai artinya hari ini!
                                </p>
                            </div>
                            <div class="mt-3 sm:mt-4 pt-3 border-t border-slate-800/60 flex items-center justify-between">
                                <span class="text-xs font-medium text-emerald-400/90">Target: 5 Kata / Sesi</span>
                                <span class="inline-flex items-center space-x-1 px-3.5 py-1.5 rounded-xl bg-emerald-600 group-hover:bg-emerald-500 text-white font-semibold text-xs transition-colors shadow-lg shadow-emerald-600/30">
                                    <span>Pilih Level & Mulai</span>
                                    <span>➔</span>
                                </span>
                            </div>
                        </div>

                        <!-- Action 2: Spell Blaster Speed Challenge -->
                        <Link
                            :href="route('games.spell-blaster')"
                            class="relative group overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-950/50 via-slate-900 to-purple-950/40 border border-indigo-500/30 p-4 sm:p-5 flex flex-col justify-between hover:border-indigo-400/50 hover:scale-[1.01] transition-all duration-200 shadow-xl shadow-indigo-950/20"
                        >
                            <div class="space-y-1.5 sm:space-y-2">
                                <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-md bg-indigo-500/20 text-indigo-300 text-[10px] sm:text-[11px] font-bold uppercase tracking-wider">
                                    ⚡ Speed Challenge
                                </div>
                                <h3 class="text-base sm:text-lg font-bold text-white group-hover:text-indigo-300 transition-colors">Spell Blaster</h3>
                                <p class="text-slate-400 text-xs leading-relaxed">
                                    Arcade susun huruf 60 detik. Tembak huruf jatuh dan raih skor tertinggi!
                                </p>
                            </div>
                            <div class="mt-3 sm:mt-4 pt-3 border-t border-slate-800/60 flex items-center justify-between">
                                <span class="text-xs font-medium text-slate-400">Durasi: 60 dtk</span>
                                <span class="inline-flex items-center space-x-1 px-3 py-1.5 rounded-xl bg-indigo-600 group-hover:bg-indigo-500 text-white font-semibold text-xs transition-colors shadow-lg shadow-indigo-600/30">
                                    <span>Main</span>
                                    <span>➔</span>
                                </span>
                            </div>
                        </Link>

                        <!-- Action 3: Vocabulary Pokédex -->
                        <Link
                            :href="route('pokedex')"
                            class="relative group overflow-hidden rounded-2xl bg-gradient-to-br from-sky-950/50 via-slate-900 to-slate-900 border border-sky-500/30 p-4 sm:p-5 flex flex-col justify-between hover:border-sky-400/50 hover:scale-[1.01] transition-all duration-200 shadow-xl shadow-sky-950/20"
                        >
                            <div class="space-y-1.5 sm:space-y-2">
                                <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-md bg-sky-500/20 text-sky-300 text-[10px] sm:text-[11px] font-bold uppercase tracking-wider">
                                    📚 Katalog Kosakata
                                </div>
                                <h3 class="text-base sm:text-lg font-bold text-white group-hover:text-sky-300 transition-colors">Pokédex Kosakata</h3>
                                <p class="text-slate-400 text-xs leading-relaxed">
                                    Jelajahi kamus Oxford 3000 & 5000 dengan pelafalan audio penutur asli.
                                </p>
                            </div>
                            <div class="mt-3 sm:mt-4 pt-3 border-t border-slate-800/60 flex items-center justify-between">
                                <span class="text-xs font-medium text-slate-400">{{ stats.totalWordsInApp }} Kata</span>
                                <span class="inline-flex items-center space-x-1 px-3 py-1.5 rounded-xl bg-sky-600 group-hover:bg-sky-500 text-white font-semibold text-xs transition-colors shadow-lg shadow-sky-600/30">
                                    <span>Buka</span>
                                    <span>➔</span>
                                </span>
                            </div>
                        </Link>

                        <!-- Action 4: Vocab Adventure Tower of Words (Full Width Banner) -->
                        <Link
                            :href="route('adventure.index')"
                            class="sm:col-span-2 relative group overflow-hidden rounded-2xl bg-gradient-to-br from-violet-950/60 via-slate-900 to-amber-950/30 border border-violet-500/30 p-4 sm:p-5 flex flex-col justify-between hover:border-amber-400/40 hover:scale-[1.005] transition-all duration-200 shadow-xl shadow-violet-950/30"
                        >
                            <div class="absolute -right-12 -top-12 w-48 h-48 rounded-full bg-amber-500/10 blur-3xl pointer-events-none group-hover:bg-amber-500/15 transition-colors"></div>
                            <div class="absolute -left-8 -bottom-8 w-40 h-40 rounded-full bg-violet-600/10 blur-3xl pointer-events-none"></div>
                            <div class="relative z-10 space-y-1.5 sm:space-y-2">
                                <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-md bg-violet-500/20 text-violet-300 text-[10px] sm:text-[11px] font-bold uppercase tracking-wider">
                                    🏰 RPG 3D Adventure
                                </div>
                                <h3 class="text-lg sm:text-xl font-bold text-white group-hover:text-amber-300 transition-colors">Vocab Adventure: Tower of Words</h3>
                                <p class="text-slate-400 text-xs leading-relaxed max-w-xl">
                                    Jelajahi dunia 3D isometrik, kunjungi toko ramuan, tempa senjata di pandai besi, dan taklukkan 100 lantai menara dungeon dengan kekuatan kosakata!
                                </p>
                            </div>
                            <div class="relative z-10 mt-3 sm:mt-4 pt-3 border-t border-slate-800/60 flex items-center justify-between">
                                <div class="flex items-center space-x-3 text-xs text-slate-400">
                                    <span>🧪 Ramuan</span>
                                    <span>⚒️ Tempa</span>
                                    <span>📚 Meditasi</span>
                                    <span>🚪 100 Lantai</span>
                                </div>
                                <span class="inline-flex items-center space-x-1 px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-violet-600 to-amber-600 group-hover:from-violet-500 group-hover:to-amber-500 text-white font-semibold text-xs transition-all shadow-lg shadow-violet-600/30">
                                    <span>Masuk Kota</span>
                                    <span>➔</span>
                                </span>
                            </div>
                        </Link>
                    </div>
                </div>

                <!-- Kolom Kanan: Compact Study Calendar Card (5 dari 12 kolom di Desktop) -->
                <div class="lg:col-span-5 xl:col-span-5 h-full">
                    <StudyCalendarCard :calendar-data="studyCalendar" />
                </div>
            </div>

            <!-- 5. CEFR Mastery Progress Breakdown (2 Cols on Mobile, 4 Cols on Desktop) -->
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

            <!-- 6. Recommended Words for Today -->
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

        <!-- Modal Pemilihan Target Belajar (Difficulty Tier & POS) -->
        <LearnTargetModal
            :show="isDifficultyModalOpen"
            :tier-stats="tierStats"
            @close="isDifficultyModalOpen = false"
        />

        <!-- Modal Jenjang Level & Pangkat Roadmap (Level 1 - 100) -->
        <LevelRoadmapModal
            :show="isLevelModalOpen"
            :stats="stats"
            :all-tiers="allTiers"
            @close="isLevelModalOpen = false"
        />
    </AuthenticatedLayout>
</template>
