<script setup>
import { computed, ref } from 'vue';
import AudioButton from '@/Components/AudioButton.vue';

const props = defineProps({
    calendarData: {
        type: Object,
        default: () => ({
            month: '',
            year: new Date().getFullYear(),
            monthIndex: new Date().getMonth(),
            monthName: '',
            activeDaysCount: 0,
            totalWordsThisMonth: 0,
            days: {},
        }),
    },
});

const dayLabels = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

// State tanggal yang di-hover (desktop) dan dipilih (mobile / click)
const hoveredDateKey = ref(null);
const selectedDateKey = ref(null);

const now = new Date();
const todayKey = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;

const year = computed(() => props.calendarData?.year ?? now.getFullYear());
const monthIndex = computed(() => props.calendarData?.monthIndex ?? now.getMonth());

// Hari pertama bulan (0 = Senin, 6 = Minggu)
const firstDayOffset = computed(() => {
    const day = new Date(year.value, monthIndex.value, 1).getDay();
    // getDay: 0 = Minggu, 1 = Senin, ..., 6 = Sabtu
    return (day + 6) % 7;
});

// Total hari dalam bulan ini (28 - 31)
const totalDaysInMonth = computed(() => {
    return new Date(year.value, monthIndex.value + 1, 0).getDate();
});

// Array grid sel kalender
const calendarCells = computed(() => {
    const cells = [];
    const daysData = props.calendarData?.days || {};

    // Sel kosong sebelum tanggal 1
    for (let i = 0; i < firstDayOffset.value; i++) {
        cells.push({
            type: 'empty',
            key: `empty-${i}`,
        });
    }

    // Sel tanggal 1 sampai akhir bulan
    for (let day = 1; day <= totalDaysInMonth.value; day++) {
        const monthNum = String(monthIndex.value + 1).padStart(2, '0');
        const dayNum = String(day).padStart(2, '0');
        const dateKey = `${year.value}-${monthNum}-${dayNum}`;

        const isToday = dateKey === todayKey;
        const isPast = dateKey < todayKey;
        const isFuture = dateKey > todayKey;
        const words = daysData[dateKey] || [];
        const hasStudied = words.length > 0;

        cells.push({
            type: 'day',
            day,
            dateKey,
            isToday,
            isPast,
            isFuture,
            hasStudied,
            words,
            wordsCount: words.length,
        });
    }

    return cells;
});

// Tanggal aktif saat ini untuk ditampilkan di panel detail (prioritas: klik/pilihan > hover > hari ini jika ada aktivitas)
const activeDisplayDate = computed(() => {
    const key = selectedDateKey.value || hoveredDateKey.value;
    if (key && props.calendarData?.days?.[key]) {
        const words = props.calendarData.days[key];
        return {
            dateKey: key,
            formattedDate: formatReadableDate(key),
            words,
        };
    }
    return null;
});

const onCellHover = (cell) => {
    if (cell.type === 'day' && cell.hasStudied) {
        hoveredDateKey.value = cell.dateKey;
    } else {
        hoveredDateKey.value = null;
    }
};

const onCellLeave = () => {
    hoveredDateKey.value = null;
};

const onCellClick = (cell) => {
    if (cell.type !== 'day' || !cell.hasStudied) {
        selectedDateKey.value = null;
        return;
    }
    if (selectedDateKey.value === cell.dateKey) {
        selectedDateKey.value = null; // Toggle tutup
    } else {
        selectedDateKey.value = cell.dateKey;
    }
};

const formatReadableDate = (dateString) => {
    if (!dateString) return '';
    try {
        const [y, m, d] = dateString.split('-').map(Number);
        const dateObj = new Date(y, m - 1, d);
        return dateObj.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });
    } catch {
        return dateString;
    }
};

const getCefrBadgeClass = (level) => {
    switch (level) {
        case 'A1': return 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30';
        case 'A2': return 'bg-sky-500/15 text-sky-400 border-sky-500/30';
        case 'B1': return 'bg-purple-500/15 text-purple-400 border-purple-500/30';
        case 'B2': return 'bg-amber-500/15 text-amber-400 border-amber-500/30';
        case 'C1': return 'bg-rose-500/15 text-rose-400 border-rose-500/30';
        default: return 'bg-slate-500/15 text-slate-400 border-slate-500/30';
    }
};
</script>

<template>
    <div class="p-4 sm:p-5 rounded-2xl sm:rounded-3xl bg-slate-900/60 border border-slate-800/80 space-y-3.5 sm:space-y-4 relative overflow-hidden shadow-xl shadow-black/20 h-full flex flex-col justify-between">
        <!-- 1. Header Kalender: Bulan, Tahun & Badge Pencapaian -->
        <div class="flex flex-col xs:flex-row xs:items-center justify-between gap-2.5 pb-3 border-b border-slate-800/70">
            <div>
                <div class="inline-flex items-center space-x-1.5 px-2 py-0.5 rounded-full bg-orange-500/10 border border-orange-500/20 text-orange-400 text-[10px] font-semibold mb-1">
                    <span>🔥</span>
                    <span>Habit Tracker</span>
                </div>
                <h2 class="text-base sm:text-lg font-black text-white tracking-tight flex items-center gap-1.5 flex-wrap">
                    <span>Aktivitas Belajar</span>
                    <span class="text-indigo-400 text-xs sm:text-sm font-bold">({{ calendarData.monthName || 'Bulan Ini' }})</span>
                </h2>
                <p class="text-slate-400 text-[11px] mt-0.5">
                    Sorot atau sentuh tanggal 🔥 untuk daftar kata.
                </p>
            </div>

            <!-- Stats Ringkasan Bulan Ini -->
            <div class="flex items-center gap-2 self-start xs:self-auto shrink-0">
                <div class="px-2.5 py-1 rounded-xl bg-orange-950/30 border border-orange-500/25 flex items-center space-x-1.5">
                    <span class="text-sm sm:text-base">🔥</span>
                    <div>
                        <div class="text-xs font-black text-orange-400 leading-none">
                            {{ calendarData.activeDaysCount || 0 }} Hari
                        </div>
                        <div class="text-[8px] text-orange-300/80 font-medium uppercase mt-0.5">Aktif</div>
                    </div>
                </div>

                <div class="px-2.5 py-1 rounded-xl bg-indigo-950/30 border border-indigo-500/25 flex items-center space-x-1.5">
                    <span class="text-sm sm:text-base">📖</span>
                    <div>
                        <div class="text-xs font-black text-indigo-300 leading-none">
                            {{ calendarData.totalWordsThisMonth || 0 }} Kata
                        </div>
                        <div class="text-[8px] text-indigo-300/80 font-medium uppercase mt-0.5">Tercatat</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Grid Kalender 7 Kolom (Senin - Minggu) -->
        <div class="space-y-2">
            <!-- Label Hari -->
            <div class="grid grid-cols-7 gap-1 sm:gap-2 text-center">
                <div
                    v-for="(dayName, dIdx) in dayLabels"
                    :key="dIdx"
                    :class="[
                        'text-[10px] sm:text-xs font-bold uppercase tracking-wider py-1 select-none',
                        dIdx >= 5 ? 'text-amber-400/80' : 'text-slate-400'
                    ]"
                >
                    {{ dayName }}
                </div>
            </div>

            <!-- Sel Tanggal (Strictly Uniform Aspect-Ratio Grid) -->
            <div class="grid grid-cols-7 gap-1 sm:gap-1.5 auto-rows-fr">
                <template v-for="cell in calendarCells" :key="cell.key || cell.dateKey">
                    <!-- Sel Kosong -->
                    <div
                        v-if="cell.type === 'empty'"
                        class="aspect-square w-full h-full min-h-0 rounded-xl sm:rounded-2xl bg-slate-950/20 border border-transparent pointer-events-none"
                    ></div>

                    <!-- Sel Tanggal Normal -->
                    <div
                        v-else
                        @mouseenter="onCellHover(cell)"
                        @mouseleave="onCellLeave"
                        @click="onCellClick(cell)"
                        :class="[
                            'aspect-square w-full h-full min-h-0 rounded-xl sm:rounded-2xl border transition-all duration-200 flex flex-col items-center justify-between p-1 sm:p-1.5 relative select-none group overflow-hidden',
                            cell.hasStudied
                                ? 'bg-gradient-to-b from-amber-950/40 to-orange-950/20 border-orange-500/40 hover:border-orange-300 cursor-pointer shadow-md shadow-orange-950/20'
                                : cell.isFuture
                                    ? 'bg-slate-950/30 border-slate-900/60 text-slate-600 opacity-60'
                                    : 'bg-slate-950/60 border-slate-800/80 text-slate-400 hover:border-slate-700',
                            cell.isToday
                                ? 'ring-2 ring-indigo-500 border-indigo-400'
                                : '',
                            selectedDateKey === cell.dateKey
                                ? 'ring-2 ring-orange-400 border-orange-300 shadow-lg shadow-orange-500/20 bg-orange-950/30'
                                : ''
                        ]"
                    >
                        <!-- Angka Tanggal -->
                        <div class="flex items-center justify-between w-full px-0.5 leading-none">
                            <span
                                :class="[
                                    'text-[10px] sm:text-[11px] font-bold leading-none',
                                    cell.hasStudied ? 'text-orange-200 font-extrabold' : cell.isToday ? 'text-indigo-300 font-black' : 'text-slate-300'
                                ]"
                            >
                                {{ cell.day }}
                            </span>

                            <!-- Dot Hari Ini jika bukan aktif belajar -->
                            <span
                                v-if="cell.isToday && !cell.hasStudied"
                                class="w-1.5 h-1.5 rounded-full bg-indigo-400 animate-pulse shrink-0"
                                title="Hari Ini"
                            ></span>
                        </div>

                        <!-- Ikon Api atau Status -->
                        <div class="flex-1 min-h-0 flex items-center justify-center my-auto w-full">
                            <div v-if="cell.hasStudied" class="flex flex-col items-center justify-center leading-none">
                                <span class="text-xs sm:text-sm drop-shadow-sm leading-none">🔥</span>
                                <span class="text-[8px] sm:text-[9px] font-extrabold text-orange-400/90 leading-none mt-0.5">
                                    {{ cell.wordsCount }}
                                </span>
                            </div>
                            <span v-else-if="cell.isPast" class="w-1 h-1 rounded-full bg-slate-800"></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- 3. Panel Detail Kosakata (Muncul saat Hover di Desktop atau Tap di Mobile) -->
        <transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-1"
        >
            <div
                v-if="activeDisplayDate"
                class="p-3.5 sm:p-4 rounded-2xl bg-slate-950/90 border border-orange-500/30 shadow-2xl shadow-black/40 space-y-2.5 backdrop-blur-md"
            >
                <div class="flex items-center justify-between gap-2 border-b border-slate-800/70 pb-2">
                    <div class="flex items-center space-x-2">
                        <span class="text-lg">🔥</span>
                        <div>
                            <h4 class="text-xs sm:text-sm font-bold text-white capitalize">
                                {{ activeDisplayDate.formattedDate }}
                            </h4>
                            <p class="text-[10px] sm:text-[11px] text-orange-300/80 font-medium">
                                {{ activeDisplayDate.words.length }} kosakata dipelajari pada hari ini
                            </p>
                        </div>
                    </div>
                    <button
                        v-if="selectedDateKey"
                        type="button"
                        @click="selectedDateKey = null"
                        class="text-slate-400 hover:text-white text-xs px-2 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 transition-colors cursor-pointer"
                        title="Tutup detail"
                    >
                        ✕ Tutup
                    </button>
                </div>

                <!-- Chips Daftar Kata -->
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2 max-h-48 overflow-y-auto pr-1">
                    <div
                        v-for="item in activeDisplayDate.words"
                        :key="item.id"
                        class="p-2 sm:p-2.5 rounded-xl bg-slate-900/80 border border-slate-800 hover:border-indigo-500/40 transition-colors flex items-center justify-between gap-2 group"
                    >
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center space-x-1.5">
                                <span class="text-xs sm:text-sm font-bold text-white group-hover:text-indigo-300 truncate">
                                    {{ item.word }}
                                </span>
                                <span :class="['px-1.5 py-0.2 rounded text-[9px] font-bold border uppercase shrink-0', getCefrBadgeClass(item.cefr)]">
                                    {{ item.cefr }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-300 truncate mt-0.5">
                                {{ item.meaning }}
                            </p>
                        </div>
                        <AudioButton :word="item.word" size="sm" class="shrink-0" />
                    </div>
                </div>
            </div>
        </transition>
    </div>
</template>
