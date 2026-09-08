<script setup>
import { computed, ref } from 'vue';
import Modal from '@/Components/Modal.vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    stats: {
        type: Object,
        default: () => ({
            level: 1,
            xp: 0,
            xpForNextLevel: 65,
            xpNeededForNext: 65,
            levelProgressPercentage: 0,
            rankTitle: 'Novice Explorer 🥉',
            rankDetails: {
                title: 'Novice Explorer',
                tier: 'bronze',
                badge: '🥉',
            },
        }),
    },
    allTiers: {
        type: Array,
        default: () => [
            {
                tier: 'bronze',
                name: 'Novice Explorer',
                badge: '🥉',
                level_range: 'Level 1 – 15',
                min_level: 1,
                max_level: 15,
                min_xp: 0,
                cefr_focus: 'A1 Beginner (Dasar)',
                desc: 'Membangun fondasi 1.000 kata dasar pertama.',
                border: 'border-amber-700/50',
                text_color: 'text-amber-400',
            },
            {
                tier: 'silver',
                name: 'Apprentice Blaster',
                badge: '🥈',
                level_range: 'Level 16 – 30',
                min_level: 16,
                max_level: 30,
                min_xp: 13919,
                cefr_focus: 'A2 Elementary (Menengah Bawah)',
                desc: 'Mengembangkan kosakata percakapan dan situasi sehari-hari.',
                border: 'border-slate-500/50',
                text_color: 'text-slate-300',
            },
            {
                tier: 'gold',
                name: 'Master Scholar',
                badge: '🥇',
                level_range: 'Level 31 – 50',
                min_level: 31,
                max_level: 50,
                min_xp: 71927,
                cefr_focus: 'B1 Intermediate (Menengah)',
                desc: 'Kemampuan memahami opini, narasi, dan konteks profesional.',
                border: 'border-amber-500/50',
                text_color: 'text-yellow-300',
            },
            {
                tier: 'platinum',
                name: 'Grandmaster Polyglot',
                badge: '💎',
                level_range: 'Level 51 – 75',
                min_level: 51,
                max_level: 75,
                min_xp: 216719,
                cefr_focus: 'B2 Upper-Intermediate (Menengah Atas)',
                desc: 'Penguasaan kosakata akademik, literatur, dan diskusi teknis.',
                border: 'border-cyan-400/50',
                text_color: 'text-cyan-300',
            },
            {
                tier: 'amethyst',
                name: 'Supreme Linguist',
                badge: '🔮',
                level_range: 'Level 76 – 99',
                min_level: 76,
                max_level: 99,
                min_xp: 511048,
                cefr_focus: 'C1 Advanced (Mahir Oxford)',
                desc: 'Pemahaman nuansa bahasa tingkat lanjut dan ekspresi kompleks.',
                border: 'border-purple-400/50',
                text_color: 'text-purple-300',
            },
            {
                tier: 'radiant',
                name: 'Oxford Legend',
                badge: '👑',
                level_range: 'Level 100 (Max)',
                min_level: 100,
                max_level: 100,
                min_xp: 858593,
                cefr_focus: 'C2 Mastery & Native (Puncak)',
                desc: 'Koleksi seluruh kosakata Oxford 3000 & 5000 telah dikuasai sempurna.',
                border: 'border-amber-400/60',
                text_color: 'text-amber-300',
            },
        ],
    },
});

defineEmits(['close']);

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
    <Modal :show="show" @close="$emit('close')" max-width="2xl">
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
                    @click="$emit('close')"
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
                                Level {{ stats.level }} • ⭐ {{ (stats.xp || 0).toLocaleString() }} XP
                            </div>
                        </div>
                    </div>

                    <div class="w-full sm:w-auto text-left sm:text-right px-3 py-2 rounded-xl bg-slate-900/90 border border-slate-800">
                        <div class="text-[10px] text-slate-400 uppercase font-semibold">Menuju Level {{ stats.level + 1 }}</div>
                        <div class="text-xs font-bold text-amber-300">
                            Sisa {{ (stats.xpNeededForNext || 0).toLocaleString() }} XP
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
                                    Min: {{ (t.min_xp || 0).toLocaleString() }} XP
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
                    @click="$emit('close')"
                    class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-lg shadow-indigo-600/30 transition-all cursor-pointer"
                >
                    Tutup Roadmap
                </button>
            </div>
        </div>
    </Modal>
</template>
