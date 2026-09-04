<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AudioButton from '@/Components/AudioButton.vue';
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
    recommendedWords: {
        type: Array,
        default: () => [],
    },
});

const getCefrColor = (level) => {
    switch (level) {
        case 'A1': return { bg: 'bg-emerald-500/10', border: 'border-emerald-500/30', text: 'text-emerald-400', bar: 'bg-emerald-500' };
        case 'A2': return { bg: 'bg-sky-500/10', border: 'border-sky-500/30', text: 'text-sky-400', bar: 'bg-sky-500' };
        case 'B1': return { bg: 'bg-purple-500/10', border: 'border-purple-500/30', text: 'text-purple-400', bar: 'bg-purple-500' };
        case 'B2': return { bg: 'bg-amber-500/10', border: 'border-amber-500/30', text: 'text-amber-400', bar: 'bg-amber-500' };
        default: return { bg: 'bg-slate-500/10', border: 'border-slate-500/30', text: 'text-slate-400', bar: 'bg-slate-500' };
    }
};
</script>

<template>
    <Head title="Dashboard Belajar" />

    <AuthenticatedLayout>
        <div class="space-y-8">
            <!-- 1. Hero Gamification Card -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-slate-900 via-indigo-950/60 to-slate-900 border border-indigo-500/20 p-6 sm:p-8 shadow-2xl shadow-indigo-950/50">
                <div class="absolute -right-16 -top-16 w-64 h-64 rounded-full bg-indigo-600/15 blur-3xl pointer-events-none"></div>
                <div class="absolute -left-16 -bottom-16 w-64 h-64 rounded-full bg-purple-600/15 blur-3xl pointer-events-none"></div>

                <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                    <div class="space-y-2">
                        <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 text-xs font-semibold">
                            <span>🚀</span>
                            <span>Level {{ stats.level }} — Word Explorer</span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                            Selamat Datang Kembali, <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-300 via-purple-200 to-pink-300">{{ $page.props.auth.user.name }}</span>! 👋
                        </h1>
                        <p class="text-slate-400 text-sm max-w-xl">
                            Siap menguasai 3.000 kata Oxford hari ini? Jaga streak belajarmu dan raih posisi teratas di papan leaderboard.
                        </p>
                    </div>

                    <!-- XP & Level Progress Pill -->
                    <div class="flex flex-col sm:min-w-[280px] p-4 rounded-2xl bg-slate-900/80 border border-slate-800 backdrop-blur-sm space-y-2.5">
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-slate-400 font-medium">Progres Level {{ stats.level }}</span>
                            <span class="text-indigo-400 font-bold">{{ stats.xp.toLocaleString() }} / {{ stats.xpForNextLevel.toLocaleString() }} XP</span>
                        </div>
                        <!-- Progress Bar -->
                        <div class="w-full h-3 rounded-full bg-slate-800 overflow-hidden p-0.5 border border-slate-700/50">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500 transition-all duration-500"
                                :style="{ width: `${stats.levelProgressPercentage}%` }"
                            ></div>
                        </div>
                        <div class="flex justify-between items-center text-[11px] text-slate-400">
                            <span>Menuju Level {{ stats.level + 1 }}</span>
                            <span class="text-emerald-400 font-medium">{{ stats.levelProgressPercentage }}%</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Daily Streak & Core Stats Grid -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Streak Card -->
                <div class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800/80 hover:border-orange-500/30 transition-all duration-200 flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Daily Streak</span>
                        <div class="w-9 h-9 rounded-xl bg-orange-500/10 border border-orange-500/20 flex items-center justify-center text-lg">
                            🔥
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-3xl font-black text-orange-400">{{ stats.streakCount }} <span class="text-sm font-normal text-slate-400">Hari</span></div>
                        <p class="text-xs text-slate-400 mt-1">
                            <span v-if="stats.hasStudiedToday" class="text-emerald-400 font-medium">✓ Aktif hari ini</span>
                            <span v-else class="text-amber-400 font-medium">Belum belajar hari ini</span>
                        </p>
                    </div>
                </div>

                <!-- SRS Due Reviews -->
                <div class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800/80 hover:border-emerald-500/30 transition-all duration-200 flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Due Review</span>
                        <div class="w-9 h-9 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-lg">
                            🔁
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-3xl font-black text-emerald-400">{{ stats.dueReviewCount }} <span class="text-sm font-normal text-slate-400">Kata</span></div>
                        <p class="text-xs text-slate-400 mt-1">Jadwal pengulangan SRS</p>
                    </div>
                </div>

                <!-- Mastered Words -->
                <div class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800/80 hover:border-indigo-500/30 transition-all duration-200 flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Kata Dikuasai</span>
                        <div class="w-9 h-9 rounded-xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center text-lg">
                            🏆
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-3xl font-black text-indigo-400">{{ stats.masteredCount }} <span class="text-sm font-normal text-slate-400">/ {{ stats.totalWordsInApp }}</span></div>
                        <p class="text-xs text-slate-400 mt-1">Mencapai Box 5 (Mastered)</p>
                    </div>
                </div>

                <!-- Streak Freeze Protection -->
                <div class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800/80 hover:border-sky-500/30 transition-all duration-200 flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Streak Freeze</span>
                        <div class="w-9 h-9 rounded-xl bg-sky-500/10 border border-sky-500/20 flex items-center justify-center text-lg">
                            🛡️
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-3xl font-black text-sky-400">{{ stats.streakFreezeCount }} <span class="text-sm font-normal text-slate-400">Tersedia</span></div>
                        <p class="text-xs text-slate-400 mt-1">Perlindungan absen belajar</p>
                    </div>
                </div>
            </div>

            <!-- 3. Quick Action Playcards (Game & Learning Hub) -->
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold text-white tracking-tight flex items-center space-x-2">
                        <span>🎮</span>
                        <span>Mode Belajar & Game</span>
                    </h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <!-- Action 1: Translate Blitz -->
                    <div class="relative group overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-900/50 via-slate-900 to-purple-950/40 border border-indigo-500/30 p-6 flex flex-col justify-between hover:scale-[1.02] transition-all duration-200 shadow-xl shadow-indigo-950/20">
                        <div class="space-y-2">
                            <div class="inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-md bg-indigo-500/20 text-indigo-300 text-[11px] font-bold uppercase tracking-wider">
                                ⚡ Speed Challenge
                            </div>
                            <h3 class="text-xl font-bold text-white group-hover:text-indigo-300 transition-colors">Translate Blitz</h3>
                            <p class="text-slate-400 text-xs leading-relaxed">
                                Kuis berkecepatan tinggi selama 60 detik. Uji insting recall kosakata dan lipatgandakan skor dengan combo beruntun!
                            </p>
                        </div>
                        <div class="mt-6 pt-4 border-t border-slate-800/60 flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-400">Durasi: 60 Detik</span>
                            <span class="inline-flex items-center space-x-1 px-4 py-2 rounded-xl bg-indigo-600 group-hover:bg-indigo-500 text-white font-semibold text-xs transition-colors shadow-lg shadow-indigo-600/30">
                                <span>Mainkan</span>
                                <span>➔</span>
                            </span>
                        </div>
                    </div>

                    <!-- Action 2: Learn New Words -->
                    <div class="relative group overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-900/40 via-slate-900 to-slate-900 border border-emerald-500/30 p-6 flex flex-col justify-between hover:scale-[1.02] transition-all duration-200 shadow-xl shadow-emerald-950/20">
                        <div class="space-y-2">
                            <div class="inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-md bg-emerald-500/20 text-emerald-300 text-[11px] font-bold uppercase tracking-wider">
                                📖 Flashcard Harian
                            </div>
                            <h3 class="text-xl font-bold text-white group-hover:text-emerald-300 transition-colors">Pelajari Kata Baru</h3>
                            <p class="text-slate-400 text-xs leading-relaxed">
                                Pelajari 5 kata Oxford baru hari ini dengan kartu 3D flip interaktif, contoh kalimat, dan audio pelafalan alami.
                            </p>
                        </div>
                        <div class="mt-6 pt-4 border-t border-slate-800/60 flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-400">Target: 5 Kata</span>
                            <span class="inline-flex items-center space-x-1 px-4 py-2 rounded-xl bg-emerald-600 group-hover:bg-emerald-500 text-white font-semibold text-xs transition-colors shadow-lg shadow-emerald-600/30">
                                <span>Mulai</span>
                                <span>➔</span>
                            </span>
                        </div>
                    </div>

                    <!-- Action 3: Vocabulary Pokédex -->
                    <Link
                        :href="route('pokedex')"
                        class="relative group overflow-hidden rounded-2xl bg-gradient-to-br from-sky-900/40 via-slate-900 to-slate-900 border border-sky-500/30 p-6 flex flex-col justify-between hover:scale-[1.02] transition-all duration-200 shadow-xl shadow-sky-950/20"
                    >
                        <div class="space-y-2">
                            <div class="inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-md bg-sky-500/20 text-sky-300 text-[11px] font-bold uppercase tracking-wider">
                                📚 Katalog 3.000 Kata
                            </div>
                            <h3 class="text-xl font-bold text-white group-hover:text-sky-300 transition-colors">Pokédex Kosakata</h3>
                            <p class="text-slate-400 text-xs leading-relaxed">
                                Jelajahi seluruh 3.000 kata Oxford American. Cari kata, dengarkan audio pelafalan US, dan cek progres penguasaanmu.
                            </p>
                        </div>
                        <div class="mt-6 pt-4 border-t border-slate-800/60 flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-400">{{ stats.totalWordsInApp }} Kata Tersedia</span>
                            <span class="inline-flex items-center space-x-1 px-4 py-2 rounded-xl bg-sky-600 group-hover:bg-sky-500 text-white font-semibold text-xs transition-colors shadow-lg shadow-sky-600/30">
                                <span>Buka Pokédex</span>
                                <span>➔</span>
                            </span>
                        </div>
                    </Link>
                </div>
            </div>

            <!-- 4. CEFR Mastery Progress Breakdown -->
            <div class="p-6 sm:p-7 rounded-3xl bg-slate-900/60 border border-slate-800/80 space-y-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-white tracking-tight flex items-center space-x-2">
                            <span>📊</span>
                            <span>Penguasaan CEFR Level</span>
                        </h2>
                        <p class="text-slate-400 text-xs mt-0.5">Persentase kata yang sudah Anda kuasai (Status Mastered) per tingkatan CEFR</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div
                        v-for="(item, level) in cefrStats"
                        :key="level"
                        :class="['p-4 rounded-2xl border transition-all duration-200', getCefrColor(level).bg, getCefrColor(level).border]"
                    >
                        <div class="flex justify-between items-center mb-3">
                            <span :class="['px-2.5 py-0.5 rounded-full text-xs font-black uppercase tracking-wider', getCefrColor(level).text]">
                                Level {{ level }}
                            </span>
                            <span class="text-xs font-bold text-slate-300">{{ item.mastered }} / {{ item.total }}</span>
                        </div>
                        <!-- Progress Bar -->
                        <div class="w-full h-2 rounded-full bg-slate-800/80 overflow-hidden mb-2">
                            <div
                                :class="['h-full rounded-full transition-all duration-500', getCefrColor(level).bar]"
                                :style="{ width: `${item.percentage}%` }"
                            ></div>
                        </div>
                        <div class="text-right text-[11px] font-semibold text-slate-400">
                            {{ item.percentage }}% Selesai
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. Recommended Words for Today -->
            <div v-if="recommendedWords.length > 0" class="space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold text-white tracking-tight flex items-center space-x-2">
                        <span>✨</span>
                        <span>Rekomendasi Kata Hari Ini</span>
                    </h2>
                    <Link :href="route('pokedex')" class="text-xs text-indigo-400 hover:text-indigo-300 font-medium">
                        Lihat semua kata →
                    </Link>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div
                        v-for="item in recommendedWords"
                        :key="item.id"
                        class="p-5 rounded-2xl bg-slate-900/70 border border-slate-800/80 hover:border-indigo-500/40 transition-all duration-200 flex flex-col justify-between group"
                    >
                        <div>
                            <div class="flex items-start justify-between">
                                <div>
                                    <div class="flex items-center space-x-2">
                                        <span class="text-lg font-bold text-white group-hover:text-indigo-300 transition-colors">{{ item.word }}</span>
                                        <AudioButton :word="item.word" size="sm" />
                                    </div>
                                    <span class="text-[11px] font-medium text-slate-400 italic">{{ item.pos }}</span>
                                </div>
                                <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold uppercase', getCefrColor(item.cefr).bg, getCefrColor(item.cefr).text]">
                                    {{ item.cefr }}
                                </span>
                            </div>
                            <p class="text-sm font-medium text-indigo-200 mt-3">{{ item.meaning }}</p>
                            <p v-if="item.example" class="text-xs text-slate-400 mt-1.5 italic">"{{ item.example }}"</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
