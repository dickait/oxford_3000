<script setup>
import { ref, computed, onMounted, nextTick, watch } from 'vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    chartData: {
        type: Object,
        required: true,
        default: () => ({
            range: '7d',
            startDate: '',
            endDate: '',
            totalWords: 0,
            activeDays: 0,
            totalDays: 7,
            maxDailyCount: 0,
            posSummary: [],
            dominantPos: null,
            days: [],
        }),
    },
    stats: {
        type: Object,
        default: () => ({
            streakCount: 0,
            hasStudiedToday: false,
            dueReviewCount: 0,
            masteredCount: 0,
            learningCount: 0,
            totalWordsInApp: 0,
            streakFreezeCount: 0,
        }),
    },
});

// Part of Speech Metadata (Warna, Label Indonesia, CSS Class)
const POS_META = {
    noun: { label: 'Noun (Benda)', color: 'bg-blue-500', hoverColor: 'hover:bg-blue-400', text: 'text-blue-400', border: 'border-blue-500/30' },
    verb: { label: 'Verb (Kerja)', color: 'bg-emerald-500', hoverColor: 'hover:bg-emerald-400', text: 'text-emerald-400', border: 'border-emerald-500/30' },
    adjective: { label: 'Adjective (Sifat)', color: 'bg-amber-500', hoverColor: 'hover:bg-amber-400', text: 'text-amber-400', border: 'border-amber-500/30' },
    adj: { label: 'Adjective (Sifat)', color: 'bg-amber-500', hoverColor: 'hover:bg-amber-400', text: 'text-amber-400', border: 'border-amber-500/30' },
    adverb: { label: 'Adverb (Keterangan)', color: 'bg-purple-500', hoverColor: 'hover:bg-purple-400', text: 'text-purple-400', border: 'border-purple-500/30' },
    pronoun: { label: 'Pronoun (Ganti)', color: 'bg-cyan-500', hoverColor: 'hover:bg-cyan-400', text: 'text-cyan-400', border: 'border-cyan-500/30' },
    preposition: { label: 'Preposition (Depan)', color: 'bg-teal-500', hoverColor: 'hover:bg-teal-400', text: 'text-teal-400', border: 'border-teal-500/30' },
    prep: { label: 'Preposition (Depan)', color: 'bg-teal-500', hoverColor: 'hover:bg-teal-400', text: 'text-teal-400', border: 'border-teal-500/30' },
    conjunction: { label: 'Conjunction (Sambung)', color: 'bg-indigo-500', hoverColor: 'hover:bg-indigo-400', text: 'text-indigo-400', border: 'border-indigo-500/30' },
    determiner: { label: 'Determiner (Penentu)', color: 'bg-pink-500', hoverColor: 'hover:bg-pink-400', text: 'text-pink-400', border: 'border-pink-500/30' },
    number: { label: 'Number (Angka)', color: 'bg-orange-500', hoverColor: 'hover:bg-orange-400', text: 'text-orange-400', border: 'border-orange-500/30' },
    numeral: { label: 'Number (Angka)', color: 'bg-orange-500', hoverColor: 'hover:bg-orange-400', text: 'text-orange-400', border: 'border-orange-500/30' },
    exclamation: { label: 'Exclamation (Seru)', color: 'bg-rose-500', hoverColor: 'hover:bg-rose-400', text: 'text-rose-400', border: 'border-rose-500/30' },
    interjection: { label: 'Interjection (Seru)', color: 'bg-rose-500', hoverColor: 'hover:bg-rose-400', text: 'text-rose-400', border: 'border-rose-500/30' },
    modal: { label: 'Modal Verb', color: 'bg-emerald-500', hoverColor: 'hover:bg-emerald-400', text: 'text-emerald-400', border: 'border-emerald-500/30' },
    'modal verb': { label: 'Modal Verb', color: 'bg-emerald-500', hoverColor: 'hover:bg-emerald-400', text: 'text-emerald-400', border: 'border-emerald-500/30' },
    other: { label: 'Lainnya', color: 'bg-slate-500', hoverColor: 'hover:bg-slate-400', text: 'text-slate-400', border: 'border-slate-500/30' },
};

const getPosInfo = (pos) => {
    const key = (pos || 'other').toLowerCase();
    return POS_META[key] || POS_META.other;
};

// Preset tabs (1 tahun dihilangkan sesuai permintaan user)
const RANGE_PRESETS = [
    { key: '3d', label: '3 Hari' },
    { key: '7d', label: '7 Hari' },
    { key: '30d', label: '30 Hari' },
    { key: '6m', label: '6 Bulan' },
    { key: 'custom', label: 'Kustom' },
];

// Device detection & localStorage keys
const isMobileDevice = () => typeof window !== 'undefined' && window.innerWidth < 768;

const getInitialCollapseState = () => {
    if (typeof window === 'undefined') return false;
    const isMobile = window.innerWidth < 768;
    try {
        const key = isMobile ? 'oxford_dashboard_chart_collapsed_mobile' : 'oxford_dashboard_chart_collapsed_desktop';
        const saved = localStorage.getItem(key);
        if (saved !== null) {
            return saved === 'true';
        }
    } catch {
        // Ignore localStorage error
    }
    // Default on mobile (< 768px): COLLAPSED (true)
    // Default on desktop (>= 768px): EXPANDED (false)
    return isMobile;
};

// Reactive states
const isCollapsed = ref(getInitialCollapseState());
const isLoading = ref(false);
const isCustomOpen = ref(false);
const customStartDate = ref(props.chartData?.startDate || '');
const customEndDate = ref(props.chartData?.endDate || '');
const hoveredDay = ref(null);
const chartScrollContainer = ref(null);

const selectDay = (day) => {
    hoveredDay.value = day;
};

// Auto focus to current day (today): select today in HUD and scroll bar into view
const focusToday = (smooth = true) => {
    nextTick(() => {
        // 1. Auto select current day in HUD banner (fallback to latest day in range)
        const todayDay = props.chartData?.days?.find(d => d.isToday) ||
            props.chartData?.days?.[props.chartData.days.length - 1];

        if (todayDay) {
            hoveredDay.value = todayDay;
        }

        // 2. Auto scroll horizontal chart container to current day bar
        if (chartScrollContainer.value) {
            const todayEl = chartScrollContainer.value.querySelector('[data-is-today="true"]');
            if (todayEl) {
                todayEl.scrollIntoView({
                    behavior: smooth ? 'smooth' : 'auto',
                    inline: 'center',
                    block: 'nearest',
                });
            } else {
                chartScrollContainer.value.scrollTo({
                    left: chartScrollContainer.value.scrollWidth,
                    behavior: smooth ? 'smooth' : 'auto',
                });
            }
        }

        // 3. Mobile screen auto-scroll into view if chart is partially off-screen on expand
        if (typeof window !== 'undefined' && window.innerWidth < 768 && chartScrollContainer.value) {
            setTimeout(() => {
                const rect = chartScrollContainer.value?.getBoundingClientRect();
                if (rect && (rect.bottom > window.innerHeight || rect.top < 60)) {
                    chartScrollContainer.value.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center',
                    });
                }
            }, 80);
        }
    });
};

// Initialize localStorage preference for collapse/expand
onMounted(() => {
    isCollapsed.value = getInitialCollapseState();
    if (!isCollapsed.value) {
        focusToday(false);
    }
});

const toggleCollapse = () => {
    isCollapsed.value = !isCollapsed.value;
    try {
        const key = isMobileDevice() ? 'oxford_dashboard_chart_collapsed_mobile' : 'oxford_dashboard_chart_collapsed_desktop';
        localStorage.setItem(key, String(isCollapsed.value));
    } catch {
        // Ignore localStorage error
    }

    if (!isCollapsed.value) {
        focusToday(true);
    }
};

watch(() => props.chartData, () => {
    if (!isCollapsed.value) {
        focusToday(false);
    }
    if (props.chartData?.startDate) {
        customStartDate.value = props.chartData.startDate;
    }
    if (props.chartData?.endDate) {
        customEndDate.value = props.chartData.endDate;
    }
}, { deep: true });

// Handle preset range selection
const selectRange = (rangeKey) => {
    if (rangeKey === 'custom') {
        isCustomOpen.value = !isCustomOpen.value;
        return;
    }

    isCustomOpen.value = false;
    isLoading.value = true;
    router.get(
        route('dashboard'),
        { chart_range: rangeKey },
        {
            only: ['chartData'],
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                isLoading.value = false;
                focusToday(true);
            },
        }
    );
};

// Handle custom date apply
const applyCustomRange = () => {
    if (!customStartDate.value || !customEndDate.value) return;

    isLoading.value = true;
    router.get(
        route('dashboard'),
        {
            chart_range: 'custom',
            start_date: customStartDate.value,
            end_date: customEndDate.value,
        },
        {
            only: ['chartData'],
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                isLoading.value = false;
                isCustomOpen.value = false;
                focusToday(true);
            },
        }
    );
};

// Chart Math & Scale
const maxDaily = computed(() => {
    const max = props.chartData?.maxDailyCount || 0;
    if (max <= 5) return 5;
    if (max <= 10) return 10;
    if (max <= 20) return 20;
    return Math.ceil(max / 5) * 5;
});

const yTicks = computed(() => {
    const max = maxDaily.value;
    return [max, Math.round(max * 0.66), Math.round(max * 0.33), 0];
});

// Format range title
const currentRangeLabel = computed(() => {
    const found = RANGE_PRESETS.find(p => p.key === props.chartData?.range);
    if (found && found.key !== 'custom') return found.label;
    return `${props.chartData?.startDate} s/d ${props.chartData?.endDate}`;
});

// Get sorted POS entries for a day
const getDayPosEntries = (day) => {
    if (!day?.posBreakdown) return [];
    return Object.entries(day.posBreakdown)
        .map(([pos, count]) => ({
            pos,
            count,
            ...getPosInfo(pos),
        }))
        .sort((a, b) => b.count - a.count);
};
</script>

<template>
    <div class="rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md shadow-xl overflow-hidden transition-all duration-300">
        <!-- 1. Header Bar with Expand/Collapse Toggle -->
        <div
            @click="toggleCollapse"
            class="px-3.5 py-3 sm:px-6 sm:py-4 flex items-center justify-between border-b border-slate-800/80 bg-slate-900/40 cursor-pointer hover:bg-slate-900/60 transition-colors select-none group"
            :title="isCollapsed ? 'Klik untuk membuka grafik aktivitas' : 'Klik untuk menciutkan grafik'"
        >
            <div class="flex items-center space-x-2.5 sm:space-x-3 min-w-0 flex-1 pr-2">
                <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-indigo-500/15 border border-indigo-500/30 flex items-center justify-center text-base sm:text-lg shrink-0 group-hover:border-indigo-500/50 transition-colors">
                    📊
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center space-x-1.5 sm:space-x-2 flex-wrap gap-y-0.5">
                        <h2 class="text-xs sm:text-base font-bold text-white tracking-tight leading-tight">
                            Statistik & Aktivitas Belajar
                        </h2>
                        <span
                            v-if="chartData.totalWords > 0"
                            class="inline-flex items-center px-1.5 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-[9px] sm:text-[10px] font-semibold shrink-0"
                        >
                            {{ chartData.totalWords }} Kata
                        </span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] text-slate-400 leading-tight mt-0.5">
                        <span class="sm:hidden">Performa harian & Part of Speech</span>
                        <span class="hidden sm:inline">Ringkasan performa harian & distribusi Part of Speech</span>
                    </p>
                </div>
            </div>

            <!-- Action buttons: Loading Spinner & Single Unified Collapse Toggle -->
            <div class="flex items-center space-x-1.5 sm:space-x-2 shrink-0">
                <div v-if="isLoading" class="flex items-center space-x-1 px-1.5 py-0.5 rounded-lg bg-slate-800 text-indigo-400 text-[10px] sm:text-[11px]">
                    <svg class="animate-spin h-3 w-3 sm:h-3.5 sm:w-3.5 text-indigo-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span class="hidden sm:inline">Memuat...</span>
                </div>

                <!-- Desktop button: Full pill with label + icon -->
                <div
                    class="hidden sm:inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-xl bg-slate-800/80 group-hover:bg-slate-800 border border-slate-700/60 group-hover:border-slate-600 text-xs font-semibold text-slate-300 group-hover:text-white transition-all shadow-sm"
                >
                    <span>{{ isCollapsed ? 'Buka Grafik' : 'Ciutkan' }}</span>
                    <svg
                        class="w-3.5 h-3.5 transition-transform duration-200"
                        :class="{ 'rotate-180': isCollapsed }"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2.5"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                    </svg>
                </div>

                <!-- Mobile button: Sleek compact chevron button (saves ~60px of horizontal room) -->
                <div
                    class="sm:hidden w-7 h-7 rounded-lg bg-slate-800/90 border border-slate-700/70 flex items-center justify-center text-slate-300 group-hover:text-white transition-colors"
                >
                    <svg
                        class="w-3.5 h-3.5 transition-transform duration-200"
                        :class="{ 'rotate-180': isCollapsed }"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2.5"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                    </svg>
                </div>
            </div>
        </div>

        <!-- 2. Integrated Core KPI Stats Grid (Visible in BOTH Expanded & Collapsed) -->
        <div class="p-3.5 sm:p-5 border-b border-slate-800/60 bg-slate-900/20">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-3.5">
                <!-- Streak Card -->
                <div class="p-2.5 sm:p-4 rounded-xl bg-slate-950/50 border border-slate-800/80 hover:border-orange-500/30 transition-all duration-200 flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Streak</span>
                        <div class="w-6 h-6 sm:w-7 sm:h-7 rounded-lg bg-orange-500/10 border border-orange-500/20 flex items-center justify-center text-xs sm:text-sm">
                            🔥
                        </div>
                    </div>
                    <div class="mt-1.5 sm:mt-2">
                        <div class="text-xl sm:text-2xl font-black text-orange-400 leading-tight">
                            {{ stats.streakCount || 0 }} <span class="text-xs sm:text-sm font-normal text-slate-400">Hari</span>
                        </div>
                        <p class="text-[10px] sm:text-[11px] text-slate-400 mt-0.5">
                            <span v-if="stats.hasStudiedToday" class="text-emerald-400 font-medium">✓ Aktif hari ini</span>
                            <span v-else class="text-amber-400 font-medium">Belum belajar</span>
                        </p>
                    </div>
                </div>

                <!-- SRS Due Reviews -->
                <div class="p-2.5 sm:p-4 rounded-xl bg-slate-950/50 border border-slate-800/80 hover:border-emerald-500/30 transition-all duration-200 flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Due Review</span>
                        <div class="w-6 h-6 sm:w-7 sm:h-7 rounded-lg bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-xs sm:text-sm">
                            🔁
                        </div>
                    </div>
                    <div class="mt-1.5 sm:mt-2">
                        <div class="text-xl sm:text-2xl font-black text-emerald-400 leading-tight">
                            {{ stats.dueReviewCount || 0 }} <span class="text-xs sm:text-sm font-normal text-slate-400">Kata</span>
                        </div>
                        <p class="text-[10px] sm:text-[11px] text-slate-400 mt-0.5">Jadwal SRS</p>
                    </div>
                </div>

                <!-- Mastered & Learning Words -->
                <div class="p-2.5 sm:p-4 rounded-xl bg-slate-950/50 border border-slate-800/80 hover:border-indigo-500/30 transition-all duration-200 flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Dikuasai & Belajar</span>
                        <div class="w-6 h-6 sm:w-7 sm:h-7 rounded-lg bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center text-xs sm:text-sm">
                            🏆
                        </div>
                    </div>
                    <div class="mt-1.5 sm:mt-2">
                        <div class="flex items-baseline gap-1.5 flex-wrap">
                            <span class="text-xl sm:text-2xl font-black text-emerald-400 leading-tight">
                                {{ stats.masteredCount || 0 }}
                            </span>
                            <span class="text-[10px] font-semibold px-1.5 py-0.2 rounded bg-emerald-500/15 border border-emerald-500/30 text-emerald-300">
                                Dikuasai
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-[10px] sm:text-[11px] text-slate-400 mt-1 pt-1 border-t border-slate-800/60">
                            <span class="text-indigo-300 font-medium">📖 {{ stats.learningCount || 0 }} Belajar</span>
                            <span>/ {{ stats.totalWordsInApp || 0 }} Total</span>
                        </div>
                    </div>
                </div>

                <!-- Streak Freeze Protection -->
                <div class="p-2.5 sm:p-4 rounded-xl bg-slate-950/50 border border-slate-800/80 hover:border-sky-500/30 transition-all duration-200 flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Freeze Shield</span>
                        <div class="w-6 h-6 sm:w-7 sm:h-7 rounded-lg bg-sky-500/10 border border-sky-500/20 flex items-center justify-center text-xs sm:text-sm">
                            🛡️
                        </div>
                    </div>
                    <div class="mt-1.5 sm:mt-2">
                        <div class="text-xl sm:text-2xl font-black text-sky-400 leading-tight">
                            {{ stats.streakFreezeCount || 0 }} <span class="text-xs sm:text-sm font-normal text-slate-400">Tersedia</span>
                        </div>
                        <p class="text-[10px] sm:text-[11px] text-slate-400 mt-0.5">Perlindungan absen</p>
                    </div>
                </div>
            </div>

            <!-- Collapsed Mini Ribbon (Informative summary strip without duplicate button) -->
            <div
                v-if="isCollapsed"
                @click="toggleCollapse"
                class="mt-3 pt-2.5 border-t border-slate-800/60 flex flex-wrap items-center justify-between gap-2 text-xs cursor-pointer hover:bg-slate-900/40 rounded-lg px-1.5 py-1 transition-colors group"
                title="Klik untuk membuka grafik aktivitas"
            >
                <div class="flex items-center space-x-1.5 sm:space-x-2 text-slate-300 text-[11px] sm:text-xs">
                    <span class="text-indigo-400">📊</span>
                    <span class="text-slate-400">Grafik {{ currentRangeLabel }}:</span>
                    <span class="text-emerald-400 font-bold">{{ chartData.totalWords }} Kata</span>
                    <span class="text-slate-400">({{ chartData.activeDays }} hari aktif)</span>
                </div>

                <div class="flex items-center space-x-2">
                    <div v-if="chartData.dominantPos" class="flex items-center space-x-1.5">
                        <span class="text-[10px] text-slate-400">Dominan:</span>
                        <span
                            class="px-2 py-0.5 rounded-full text-[10px] font-bold border"
                            :class="[getPosInfo(chartData.dominantPos).text, getPosInfo(chartData.dominantPos).border, 'bg-slate-900/90']"
                        >
                            {{ getPosInfo(chartData.dominantPos).label }}
                        </span>
                    </div>
                    <span class="text-[10px] text-indigo-400/80 group-hover:text-indigo-300 transition-colors flex items-center space-x-1 font-medium">
                        <span>Lihat rincian</span>
                        <span class="text-xs transition-transform group-hover:translate-x-0.5">→</span>
                    </span>
                </div>
            </div>
        </div>

        <!-- 3. Expanded View: Full Interactive Chart Body -->
        <div v-show="!isCollapsed" class="p-4 sm:p-6 space-y-3.5 sm:space-y-4">
            <!-- Filter Tab Bar & Presets (Full-width & Compact on Mobile) -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 pb-1">
                <!-- Preset Buttons: 5 cols full-width on mobile, flex on desktop -->
                <div class="grid grid-cols-5 sm:flex sm:items-center gap-1 sm:gap-1.5 p-1 rounded-xl bg-slate-950/60 border border-slate-800/80 w-full sm:w-fit">
                    <button
                        v-for="preset in RANGE_PRESETS"
                        :key="preset.key"
                        type="button"
                        @click="selectRange(preset.key)"
                        class="px-1 sm:px-3 py-1 sm:py-1 rounded-lg text-[10px] sm:text-xs font-semibold transition-all cursor-pointer text-center truncate"
                        :class="[
                            chartData.range === preset.key && (preset.key !== 'custom' || isCustomOpen)
                                ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30'
                                : 'text-slate-400 hover:text-white hover:bg-slate-800/60'
                        ]"
                    >
                        {{ preset.label }}
                    </button>
                </div>

                <!-- Mini KPI Highlights -->
                <div class="flex items-center justify-between sm:justify-end space-x-3 sm:space-x-4 text-[11px] sm:text-xs text-slate-400 px-0.5">
                    <div class="flex items-center space-x-1.5">
                        <span class="w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full bg-emerald-400"></span>
                        <span>Total: <strong class="text-emerald-300 font-mono">{{ chartData.totalWords }}</strong> Kata</span>
                    </div>
                    <div class="flex items-center space-x-1.5">
                        <span class="w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full bg-orange-400"></span>
                        <span>Hari Aktif: <strong class="text-orange-300 font-mono">{{ chartData.activeDays }}</strong> Hari</span>
                    </div>
                </div>
            </div>

            <!-- Custom Date Range Picker Form (Expandable) -->
            <div
                v-if="isCustomOpen"
                class="p-3 sm:p-4 rounded-xl bg-slate-950/70 border border-slate-800 flex flex-wrap items-center gap-2.5 sm:gap-3 text-xs animate-in fade-in duration-150"
            >
                <div class="flex items-center space-x-2 flex-1 sm:flex-initial">
                    <label class="text-slate-400 text-[11px] sm:text-xs">Mulai:</label>
                    <input
                        v-model="customStartDate"
                        type="date"
                        class="bg-slate-900 border border-slate-700 text-slate-200 text-xs rounded-lg px-2.5 py-1 focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 outline-none w-full sm:w-auto"
                    />
                </div>
                <div class="flex items-center space-x-2 flex-1 sm:flex-initial">
                    <label class="text-slate-400 text-[11px] sm:text-xs">Sampai:</label>
                    <input
                        v-model="customEndDate"
                        type="date"
                        class="bg-slate-900 border border-slate-700 text-slate-200 text-xs rounded-lg px-2.5 py-1 focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 outline-none w-full sm:w-auto"
                    />
                </div>
                <div class="flex items-center space-x-2 w-full sm:w-auto justify-end">
                    <button
                        type="button"
                        @click="applyCustomRange"
                        class="px-3 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white font-semibold shadow-sm transition-colors cursor-pointer text-xs"
                    >
                        Terapkan
                    </button>
                    <button
                        type="button"
                        @click="isCustomOpen = false"
                        class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white transition-colors cursor-pointer text-xs"
                    >
                        Tutup
                    </button>
                </div>
            </div>

            <!-- Dynamic HUD Tooltip Banner (Two-row on mobile, single-row on desktop) -->
            <div class="min-h-[36px] py-1.5 px-2.5 sm:px-3 rounded-xl bg-slate-950/40 border border-slate-800/60 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1.5 sm:gap-2 text-[11px] sm:text-xs transition-all">
                <!-- State A: Saat batang diklik / disentuh / dihover -->
                <template v-if="hoveredDay">
                    <!-- Row 1 (Header info: Date & Total Words + Mobile dismiss button) -->
                    <div class="flex items-center justify-between sm:justify-start space-x-1.5 sm:space-x-2 min-w-0">
                        <div class="flex items-center space-x-1.5 min-w-0 truncate">
                            <span class="text-indigo-400 font-bold shrink-0 text-[11px] sm:text-xs flex items-center space-x-1">
                                <span>📅</span>
                                <span v-if="hoveredDay.isToday" class="text-emerald-400 font-bold">Hari ini</span>
                                <span v-if="hoveredDay.isToday" class="text-slate-500">•</span>
                                <!-- Mobile: Ringkas (e.g. 08 Sep / 08 Sep, Sel) -->
                                <span class="text-slate-300 font-semibold sm:hidden">{{ hoveredDay.shortDate }}<span v-if="!hoveredDay.isToday"> ({{ hoveredDay.dayName }})</span></span>
                                <!-- Desktop: Lengkap (e.g. Tuesday, 08 September 2026) -->
                                <span class="text-slate-300 font-semibold hidden sm:inline">{{ hoveredDay.fullDate }}</span>
                            </span>
                            <span class="text-slate-600 shrink-0">•</span>
                            <span class="font-bold text-white shrink-0 text-[11px] sm:text-xs">
                                <template v-if="hoveredDay.total > 0">
                                    <span class="text-emerald-400 font-mono">{{ hoveredDay.total }}</span> <span class="hidden sm:inline text-slate-300">Kata Dipelajari</span><span class="sm:hidden text-slate-300">Kata</span>
                                </template>
                                <template v-else>
                                    <span class="text-slate-400">0 Kata</span>
                                </template>
                            </span>
                        </div>

                        <!-- Tombol dismiss (berada di ujung kanan baris pertama) -->
                        <button
                            type="button"
                            @click="hoveredDay = null"
                            class="text-slate-500 hover:text-slate-300 text-xs px-1.5 py-0.5 rounded hover:bg-slate-800/80 cursor-pointer shrink-0 ml-1 transition-colors"
                            title="Tutup rincian"
                        >
                            ✕
                        </button>
                    </div>

                    <!-- Row 2 di mobile / Kolom kanan di Desktop: Breakdown badges in HUD (Horizontal Swipe Strip) -->
                    <div
                        v-if="hoveredDay.total > 0"
                        class="flex items-center space-x-1 sm:space-x-1.5 overflow-x-auto shrink-0 py-0.5 sm:py-0 pr-1 scrollbar-none max-w-full"
                    >
                        <span
                            v-for="item in getDayPosEntries(hoveredDay)"
                            :key="item.pos"
                            class="inline-flex items-center space-x-1 px-1.5 py-0.5 rounded text-[9px] sm:text-[10px] font-bold border shrink-0 whitespace-nowrap shadow-sm"
                            :class="[item.text, item.border, 'bg-slate-900/90']"
                        >
                            <span class="w-1.5 h-1.5 rounded-full shrink-0" :class="item.color"></span>
                            <span>{{ item.count }} {{ item.label.split(' ')[0] }}</span>
                        </span>
                    </div>
                </template>

                <!-- State B: Saat belum ada batang yang dipilih (Default Hint) -->
                <template v-else>
                    <div class="flex items-center space-x-1 text-slate-400 text-[10px] sm:text-[11px] truncate mr-2">
                        <span class="shrink-0">💡</span>
                        <span class="hidden sm:inline truncate">Arahkan kursor atau sentuh batang tanggal untuk melihat rincian Part of Speech</span>
                        <span class="sm:hidden truncate">Sentuh batang untuk rincian POS</span>
                    </div>
                    <div v-if="chartData.dominantPos" class="flex items-center space-x-1 text-[10px] sm:text-[11px] text-slate-400 shrink-0">
                        <span class="text-slate-500">Dominan:</span>
                        <span
                            class="px-1.5 py-0.2 rounded text-[9px] sm:text-[10px] font-bold border"
                            :class="[getPosInfo(chartData.dominantPos).text, getPosInfo(chartData.dominantPos).border, 'bg-slate-900/80']"
                        >
                            {{ getPosInfo(chartData.dominantPos).label.split(' ')[0] }}
                        </span>
                    </div>
                </template>
            </div>

            <!-- 4. The Bar Chart Area with Y-Axis and Horizontal Scroll Track -->
            <div class="relative flex items-stretch">
                <!-- Sumbu Y (Fixed Scale Axis on Left) -->
                <div class="w-8 sm:w-10 h-48 sm:h-56 shrink-0 flex flex-col justify-between items-end pr-2 text-[10px] sm:text-[11px] font-mono text-slate-500 select-none pb-7">
                    <span v-for="tick in yTicks" :key="tick" class="leading-none">
                        {{ tick }}
                    </span>
                </div>

                <!-- Chart Main Viewport with Horizontal Scroll for Long Ranges -->
                <div
                    ref="chartScrollContainer"
                    class="relative flex-1 h-48 sm:h-56 overflow-x-auto pb-1 scrollbar-thin scrollbar-thumb-slate-700 scrollbar-track-transparent"
                >
                    <!-- Background Grid Lines -->
                    <div class="absolute inset-x-0 top-0 bottom-7 pointer-events-none flex flex-col justify-between">
                        <div
                            v-for="tick in yTicks"
                            :key="'grid-' + tick"
                            class="w-full border-b border-slate-800/50 border-dashed"
                        ></div>
                    </div>

                    <!-- Stacked Bars Container -->
                    <div
                        class="relative h-full flex items-end min-w-full w-max gap-1 sm:gap-1.5 px-2 pb-7"
                        :class="{ 'justify-around': chartData.days.length <= 7 }"
                    >
                        <div
                            v-for="day in chartData.days"
                            :key="day.date"
                            :data-is-today="day.isToday ? 'true' : 'false'"
                            @mouseenter="hoveredDay = day"
                            @click="selectDay(day)"
                            class="relative flex flex-col items-center justify-end h-full group cursor-pointer"
                            :style="{
                                width: chartData.days.length <= 3
                                    ? '56px'
                                    : chartData.days.length <= 7
                                        ? '38px'
                                        : chartData.days.length <= 14
                                            ? '28px'
                                            : chartData.days.length <= 30
                                                ? '18px'
                                                : '12px',
                                minWidth: chartData.days.length <= 3
                                    ? '48px'
                                    : chartData.days.length <= 7
                                        ? '32px'
                                        : chartData.days.length <= 30
                                            ? '16px'
                                            : '10px'
                            }"
                        >
                            <!-- The Vertical Stacked Bar -->
                            <div class="w-full flex flex-col justify-end items-center h-full relative">
                                <!-- When Day has 0 Activity: Subtle Placeholder Dash -->
                                <div
                                    v-if="day.total === 0"
                                    class="w-full h-1 rounded-full transition-colors"
                                    :class="[
                                        day.isToday || hoveredDay?.date === day.date
                                            ? 'bg-emerald-400 ring-2 ring-emerald-400/40'
                                            : 'bg-slate-800/80 group-hover:bg-slate-700'
                                    ]"
                                ></div>

                                <!-- When Day has Activity: Stacked Colored Slices -->
                                <div
                                    v-else
                                    class="w-full rounded-t-sm sm:rounded-t-md overflow-hidden flex flex-col-reverse shadow-md transition-all duration-200"
                                    :class="[
                                        hoveredDay?.date === day.date
                                            ? 'ring-2 ring-indigo-400 shadow-indigo-500/30'
                                            : day.isToday
                                                ? 'ring-1 sm:ring-2 ring-emerald-400/80 shadow-emerald-500/20'
                                                : 'group-hover:ring-2 group-hover:ring-indigo-400/60'
                                    ]"
                                    :style="{
                                        height: `${Math.min(100, Math.max(8, (day.total / maxDaily) * 100))}%`
                                    }"
                                >
                                    <div
                                        v-for="item in getDayPosEntries(day)"
                                        :key="item.pos"
                                        class="w-full transition-all duration-200"
                                        :class="[item.color, item.hoverColor]"
                                        :style="{
                                            height: `${(item.count / day.total) * 100}%`
                                        }"
                                        :title="`${item.count} ${item.label}`"
                                    ></div>
                                </div>
                            </div>

                            <!-- Sumbu X: Date Label underneath -->
                            <div class="absolute -bottom-6 flex flex-col items-center select-none pointer-events-none">
                                <span
                                    class="text-[9px] sm:text-[10px] font-mono whitespace-nowrap transition-colors flex items-center space-x-0.5"
                                    :class="[
                                        hoveredDay?.date === day.date
                                            ? 'text-indigo-300 font-bold'
                                            : day.isToday
                                                ? 'text-emerald-400 font-bold'
                                                : day.total > 0
                                                    ? 'text-slate-300 font-medium'
                                                    : 'text-slate-600'
                                    ]"
                                >
                                    <template v-if="day.isToday && chartData.days.length <= 7">
                                        <span class="sm:hidden">Hari Ini</span>
                                        <span class="hidden sm:inline">{{ day.dayName }} {{ day.shortDate.split(' ')[0] }}</span>
                                    </template>
                                    <template v-else-if="chartData.days.length <= 7">
                                        {{ day.dayName }} {{ day.shortDate.split(' ')[0] }}
                                    </template>
                                    <template v-else-if="chartData.days.length <= 30">
                                        {{ day.shortDate.split(' ')[0] }}
                                    </template>
                                    <template v-else>
                                        {{ day.date.endsWith('-01') || day.date.endsWith('-15') ? day.shortDate : '' }}
                                    </template>
                                </span>
                                <span v-if="day.isToday" class="w-1 h-1 rounded-full bg-emerald-400 mt-0.5"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. Part of Speech Legend & Breakdown Summary -->
            <div class="pt-3 border-t border-slate-800/80 flex flex-wrap items-center justify-between gap-2.5">
                <div class="flex items-center space-x-2 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                    <span>Part of Speech:</span>
                </div>

                <div class="flex items-center flex-wrap gap-2 sm:gap-3">
                    <div
                        v-for="item in (chartData.posSummary.length > 0 ? chartData.posSummary : [{ pos: 'noun' }, { pos: 'verb' }, { pos: 'adjective' }, { pos: 'adverb' }])"
                        :key="item.pos"
                        class="inline-flex items-center space-x-1.5 px-2 py-0.5 rounded-lg bg-slate-950/60 border border-slate-800/80 text-[11px]"
                    >
                        <span class="w-2.5 h-2.5 rounded-sm shrink-0" :class="getPosInfo(item.pos).color"></span>
                        <span class="text-slate-300 font-medium">{{ getPosInfo(item.pos).label.split(' ')[0] }}</span>
                        <span v-if="item.count !== undefined" class="font-mono text-slate-400 text-[10px]">
                            ({{ item.count }})
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
