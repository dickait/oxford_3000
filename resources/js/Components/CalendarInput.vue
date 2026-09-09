<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    modelValue: {
        type: String,
        default: () => new Date().toISOString().split('T')[0],
    },
    label: {
        type: String,
        default: 'Tanggal Jurnal',
    },
    id: {
        type: String,
        default: 'entry_date',
    },
    error: {
        type: String,
        default: '',
    },
    required: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['update:modelValue']);

const isOpen = ref(false);
const containerRef = ref(null);

const now = new Date();
const todayKey = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;

// Parsing current selected date to determine view month & year
const parseDate = (val) => {
    if (!val) return new Date();
    const parts = val.split('-').map(Number);
    if (parts.length === 3 && !isNaN(parts[0]) && !isNaN(parts[1]) && !isNaN(parts[2])) {
        return new Date(parts[0], parts[1] - 1, parts[2]);
    }
    return new Date();
};

const currentSelected = computed(() => parseDate(props.modelValue));

const viewYear = ref(currentSelected.value.getFullYear());
const viewMonth = ref(currentSelected.value.getMonth()); // 0-11

const monthNames = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];

const dayLabels = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

const currentMonthLabel = computed(() => {
    return `${monthNames[viewMonth.value]} ${viewYear.value}`;
});

const prevMonth = () => {
    if (viewMonth.value === 0) {
        viewMonth.value = 11;
        viewYear.value -= 1;
    } else {
        viewMonth.value -= 1;
    }
};

const nextMonth = () => {
    if (viewMonth.value === 11) {
        viewMonth.value = 0;
        viewYear.value += 1;
    } else {
        viewMonth.value += 1;
    }
};

// Offset hari pertama (0 = Senin, 6 = Minggu)
const firstDayOffset = computed(() => {
    const day = new Date(viewYear.value, viewMonth.value, 1).getDay();
    return (day + 6) % 7;
});

// Total hari dalam bulan aktif
const totalDays = computed(() => {
    return new Date(viewYear.value, viewMonth.value + 1, 0).getDate();
});

// Grid sel tanggal
const calendarDays = computed(() => {
    const days = [];
    // Sel kosong sebelum tanggal 1
    for (let i = 0; i < firstDayOffset.value; i++) {
        days.push({ type: 'empty', key: `empty-${i}` });
    }

    for (let day = 1; day <= totalDays.value; day++) {
        const m = String(viewMonth.value + 1).padStart(2, '0');
        const d = String(day).padStart(2, '0');
        const key = `${viewYear.value}-${m}-${d}`;
        const isSelected = key === props.modelValue;
        const isToday = key === todayKey;

        days.push({
            type: 'day',
            day,
            dateKey: key,
            isSelected,
            isToday,
        });
    }

    return days;
});

const selectDate = (dateKey) => {
    emit('update:modelValue', dateKey);
    isOpen.value = false;
};

const setToday = () => {
    const d = new Date();
    viewYear.value = d.getFullYear();
    viewMonth.value = d.getMonth();
    selectDate(todayKey);
};

const setYesterday = () => {
    const d = new Date();
    d.setDate(d.getDate() - 1);
    const yKey = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    viewYear.value = d.getFullYear();
    viewMonth.value = d.getMonth();
    selectDate(yKey);
};

// Format tanggal tampilan manusiawi (contoh: "Rabu, 9 September 2026")
const formattedDisplay = computed(() => {
    if (!props.modelValue) return 'Pilih Tanggal';
    try {
        const [y, m, d] = props.modelValue.split('-').map(Number);
        const dateObj = new Date(y, m - 1, d);
        return dateObj.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });
    } catch {
        return props.modelValue;
    }
});

const relativeLabel = computed(() => {
    if (props.modelValue === todayKey) return 'Hari Ini';
    const d = new Date();
    d.setDate(d.getDate() - 1);
    const yKey = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    if (props.modelValue === yKey) return 'Kemarin';
    return null;
});

// Click outside handling
const handleClickOutside = (e) => {
    if (containerRef.value && !containerRef.value.contains(e.target)) {
        isOpen.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
    // Sinkronkan view month/year dengan nilai awal
    const init = parseDate(props.modelValue);
    viewYear.value = init.getFullYear();
    viewMonth.value = init.getMonth();
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleClickOutside);
});
</script>

<template>
    <div class="relative space-y-1.5" ref="containerRef">
        <!-- Label & Shortcut Pills -->
        <div class="flex items-center justify-between">
            <label :for="id" class="block text-xs font-semibold text-slate-300">
                {{ label }} <span v-if="required" class="text-rose-400">*</span>
            </label>

            <!-- Quick Shortcut Pills -->
            <div class="flex items-center space-x-1 text-[10px]">
                <button
                    type="button"
                    @click="setToday"
                    :class="[
                        'px-2 py-0.5 rounded-md font-bold transition-colors cursor-pointer border',
                        modelValue === todayKey
                            ? 'bg-indigo-600/30 text-indigo-300 border-indigo-500/50'
                            : 'bg-slate-800/80 text-slate-400 border-slate-700/60 hover:text-white hover:bg-slate-700'
                    ]"
                >
                    Hari Ini
                </button>
                <button
                    type="button"
                    @click="setYesterday"
                    class="px-2 py-0.5 rounded-md font-bold transition-colors cursor-pointer bg-slate-800/80 text-slate-400 border border-slate-700/60 hover:text-white hover:bg-slate-700"
                >
                    Kemarin
                </button>
            </div>
        </div>

        <!-- Input Bar with Calendar Trigger -->
        <div
            @click="isOpen = !isOpen"
            class="group w-full flex items-center justify-between bg-slate-950 border border-slate-800 hover:border-slate-700 rounded-xl px-3.5 py-2.5 cursor-pointer transition-all duration-200 shadow-sm"
            :class="{ 'ring-2 ring-indigo-500/50 border-indigo-500': isOpen }"
        >
            <div class="flex items-center space-x-2.5 min-w-0">
                <span class="text-base text-slate-400 group-hover:text-indigo-400 transition-colors">📅</span>
                <span class="text-xs sm:text-sm font-semibold text-white truncate">
                    {{ formattedDisplay }}
                </span>
                <span
                    v-if="relativeLabel"
                    class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 shrink-0"
                >
                    {{ relativeLabel }}
                </span>
            </div>

            <div class="flex items-center space-x-1.5 shrink-0 text-slate-400 group-hover:text-slate-200 text-xs">
                <span class="text-[11px] font-mono text-slate-500 hidden md:inline">({{ modelValue }})</span>
                <svg
                    class="w-4 h-4 transition-transform duration-200"
                    :class="{ 'rotate-180 text-indigo-400': isOpen }"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
            </div>
        </div>

        <!-- Hidden Native Input for standard forms -->
        <input
            :id="id"
            type="hidden"
            :value="modelValue"
            :required="required"
        />

        <!-- Interactive Calendar Popup Modal / Dropdown -->
        <div
            v-if="isOpen"
            class="absolute z-50 mt-1 left-0 w-full sm:w-80 bg-slate-900/98 backdrop-blur-xl border border-slate-700/90 rounded-2xl p-3.5 shadow-2xl shadow-black/80 space-y-3 animate-in fade-in zoom-in-95 duration-150"
        >
            <!-- Calendar Header: Month/Year + Prev/Next -->
            <div class="flex items-center justify-between px-1">
                <button
                    type="button"
                    @click.stop="prevMonth"
                    class="h-7 w-7 flex items-center justify-center rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white transition-colors cursor-pointer text-xs"
                    title="Bulan sebelumnya"
                >
                    ‹
                </button>

                <span class="text-xs sm:text-sm font-bold text-white">
                    {{ currentMonthLabel }}
                </span>

                <button
                    type="button"
                    @click.stop="nextMonth"
                    class="h-7 w-7 flex items-center justify-center rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white transition-colors cursor-pointer text-xs"
                    title="Bulan berikutnya"
                >
                    ›
                </button>
            </div>

            <!-- Day Labels: Sen - Min -->
            <div class="grid grid-cols-7 gap-1 text-center">
                <div
                    v-for="dayName in dayLabels"
                    :key="dayName"
                    class="text-[10px] font-bold text-slate-400 py-0.5"
                >
                    {{ dayName }}
                </div>
            </div>

            <!-- Day Grid Cells -->
            <div class="grid grid-cols-7 gap-1">
                <template v-for="cell in calendarDays" :key="cell.key || cell.dateKey">
                    <!-- Empty Cell -->
                    <div v-if="cell.type === 'empty'" class="h-8"></div>

                    <!-- Day Cell -->
                    <button
                        v-else
                        type="button"
                        @click.stop="selectDate(cell.dateKey)"
                        :class="[
                            'h-8 rounded-lg text-xs font-semibold flex flex-col items-center justify-center transition-all cursor-pointer relative',
                            cell.isSelected
                                ? 'bg-indigo-600 text-white font-black shadow-md shadow-indigo-600/40 ring-2 ring-indigo-400'
                                : cell.isToday
                                    ? 'border border-cyan-400/70 text-cyan-300 hover:bg-slate-800'
                                    : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                        ]"
                    >
                        <span>{{ cell.day }}</span>
                        <span
                            v-if="cell.isToday && !cell.isSelected"
                            class="w-1 h-1 rounded-full bg-cyan-400 absolute bottom-1"
                        ></span>
                    </button>
                </template>
            </div>

            <!-- Calendar Footer: Quick Reset to Today & Close -->
            <div class="pt-2 border-t border-slate-800 flex items-center justify-between text-xs px-1">
                <button
                    type="button"
                    @click.stop="setToday"
                    class="text-[11px] font-bold text-indigo-400 hover:text-indigo-300 transition-colors cursor-pointer"
                >
                    🎯 Pilih Hari Ini
                </button>

                <button
                    type="button"
                    @click.stop="isOpen = false"
                    class="text-[11px] font-medium text-slate-400 hover:text-slate-200 transition-colors cursor-pointer"
                >
                    Tutup
                </button>
            </div>
        </div>

        <p v-if="error" class="text-xs text-rose-400 mt-1">{{ error }}</p>
    </div>
</template>
