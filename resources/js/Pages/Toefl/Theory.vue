<script setup>
import { computed, onMounted, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    activeSection: {
        type: String,
        default: 'structure',
    },
    theory: {
        type: Object,
        default: () => ({ clusters: [] }),
    },
});

// Storage for mastered modules
const STORAGE_MASTERED_KEY = 'vocab_toefl_theory_mastered';
const masteredModules = ref([]);

onMounted(() => {
    try {
        const saved = localStorage.getItem(STORAGE_MASTERED_KEY);
        if (saved) {
            masteredModules.value = JSON.parse(saved);
        }
    } catch (e) {
        console.warn('Gagal membaca data modul tersimpan:', e);
    }
});

const toggleMastered = (moduleCode) => {
    const idx = masteredModules.value.indexOf(moduleCode);
    if (idx > -1) {
        masteredModules.value.splice(idx, 1);
    } else {
        masteredModules.value.push(moduleCode);
    }
    try {
        localStorage.setItem(STORAGE_MASTERED_KEY, JSON.stringify(masteredModules.value));
    } catch (e) {
        console.warn('Gagal menyimpan status modul:', e);
    }
};

const isMastered = (moduleCode) => masteredModules.value.includes(moduleCode);

// UI Filters and State
const selectedClusterId = ref('all');
const searchQuery = ref('');
const expandedModules = ref(new Set(['MOD-1.1', 'MOD-2.1']));

const toggleExpand = (code) => {
    if (expandedModules.value.has(code)) {
        expandedModules.value.delete(code);
    } else {
        expandedModules.value.add(code);
    }
};

const expandAll = () => {
    const allCodes = [];
    (props.theory.clusters || []).forEach(cluster => {
        (cluster.modules || []).forEach(m => allCodes.push(m.code));
    });
    expandedModules.value = new Set(allCodes);
};

const collapseAll = () => {
    expandedModules.value = new Set();
};

// Clusters list for tabs/pills
const clusters = computed(() => props.theory.clusters || []);

// Total module calculation
const allModulesList = computed(() => {
    const list = [];
    clusters.value.forEach(c => {
        (c.modules || []).forEach(m => list.push({ ...m, clusterId: c.id, clusterTitle: c.title }));
    });
    return list;
});

const totalModuleCount = computed(() => allModulesList.value.length);
const masteredCount = computed(() => {
    return allModulesList.value.filter(m => isMastered(m.code)).length;
});
const masteredPercent = computed(() => {
    if (totalModuleCount.value === 0) return 0;
    return Math.round((masteredCount.value / totalModuleCount.value) * 100);
});

// Filtered clusters based on cluster selector and search query
const filteredClusters = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return clusters.value.map(cluster => {
        if (selectedClusterId.value !== 'all' && cluster.id !== selectedClusterId.value) {
            return null;
        }

        const filteredModules = (cluster.modules || []).filter(mod => {
            if (!query) return true;
            const matchTitle = mod.title?.toLowerCase().includes(query);
            const matchSubtitle = mod.subtitle?.toLowerCase().includes(query);
            const matchFormula = mod.formula?.toLowerCase().includes(query);
            const matchTrap = mod.trap?.toLowerCase().includes(query);
            const matchTriggers = (mod.triggers || []).some(t => t.toLowerCase().includes(query));
            return matchTitle || matchSubtitle || matchFormula || matchTrap || matchTriggers;
        });

        if (filteredModules.length === 0) return null;

        return {
            ...cluster,
            modules: filteredModules,
        };
    }).filter(Boolean);
});
</script>

<template>
    <AuthenticatedLayout>
        <Head title="TOEFL Theory Codex · Section 2 Structure" />

        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

            <!-- Breadcrumbs Navigation -->
            <nav class="flex items-center gap-2 text-xs text-slate-400 select-none overflow-x-auto pb-1 scrollbar-none" aria-label="Breadcrumb">
                <Link :href="route('dashboard')" class="hover:text-slate-200 transition-colors shrink-0">
                    Dashboard
                </Link>
                <span class="text-slate-600 shrink-0">/</span>
                <span class="text-slate-400 shrink-0">
                    Pilar Master
                </span>
                <span class="text-slate-600 shrink-0">/</span>
                <span class="text-slate-400 shrink-0">
                    TOEFL ITP
                </span>
                <span class="text-slate-600 shrink-0">/</span>
                <Link :href="route('toefl.theory.structure')" class="hover:text-cyan-300 text-slate-300 transition-colors shrink-0">
                    Theory Codex
                </Link>
                <span class="text-slate-600 shrink-0">/</span>
                <span class="text-cyan-300 font-semibold px-2.5 py-0.5 rounded-full bg-cyan-500/10 border border-cyan-500/30 shrink-0">
                    Section 2: Structure & Written Expression
                </span>
            </nav>

            <!-- Hero Header Section -->
            <div class="relative overflow-hidden rounded-3xl border border-slate-800 bg-gradient-to-br from-slate-900 via-slate-900/95 to-slate-950 p-6 sm:p-8 shadow-2xl">
                <div class="absolute -top-24 -right-24 w-80 h-80 bg-cyan-500/10 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>

                <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="space-y-3 max-w-2xl">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold tracking-wider uppercase border border-cyan-500/30 bg-cyan-500/10 text-cyan-400">
                            <span>🏛️</span>
                            <span>Pilar Master · TOEFL ITP</span>
                        </div>
                        <h1 class="text-3xl sm:text-4xl font-black text-white tracking-tight">
                            TOEFL Theory Codex
                        </h1>
                        <p class="text-slate-300 text-sm sm:text-base leading-relaxed">
                            {{ props.theory.description || 'Penguasaan 6 Klaster Rumus Kritis & Strategi Eliminasi Sistematis untuk menaklukkan Part A (Sentence Completion) dan Part B (Error Identification) dengan skor target 550 - 677.' }}
                        </p>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-800/90 text-slate-300 border border-slate-700">
                                🎯 Part A: 1–15 Completion
                            </span>
                            <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-800/90 text-slate-300 border border-slate-700">
                                🔍 Part B: 16–40 Written Expression
                            </span>
                            <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-800/90 text-slate-300 border border-slate-700">
                                ⏱️ Target Waktu: 25 Menit (37 dtk/soal)
                            </span>
                        </div>
                    </div>

                    <!-- Summary & Quick Action Card -->
                    <div class="lg:w-80 w-full p-5 rounded-2xl border border-slate-800/80 bg-slate-900/80 backdrop-blur-sm space-y-4 shadow-inner">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-400">Penguasaan Rumus</span>
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold border border-cyan-500/30 bg-cyan-500/10 text-cyan-300">
                                {{ masteredCount }} / {{ totalModuleCount }} Modul
                            </span>
                        </div>

                        <div class="space-y-2">
                            <div class="flex justify-between items-baseline">
                                <span class="text-2xl font-black text-white">{{ masteredPercent }}%</span>
                                <span class="text-xs text-slate-400">Siap Hadapi Ujian</span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-slate-800 overflow-hidden p-0.5">
                                <div
                                    class="h-full rounded-full bg-gradient-to-r from-cyan-500 to-indigo-500 transition-all duration-500 ease-out"
                                    :style="{ width: `${masteredPercent}%` }"
                                ></div>
                            </div>
                        </div>

                        <div class="pt-2">
                            <Link
                                :href="route('toefl.practice.structure')"
                                class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-bold text-sm shadow-lg shadow-emerald-600/20 transition-all duration-200 transform hover:-translate-y-0.5"
                            >
                                <span>🎯</span>
                                <span>Buka Latihan Soal</span>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Search, Filter & Quick Controls -->
            <div class="space-y-4">
                <!-- Search Bar and Action Buttons -->
                <div class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between">
                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500 text-sm">
                            🔍
                        </span>
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cari rumus, jebakan, atau trigger (contoh: passive, since, parallel, inversion)..."
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-900 border border-slate-800 text-white placeholder-slate-500 text-sm focus:outline-none focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 transition"
                        />
                        <button
                            v-if="searchQuery"
                            @click="searchQuery = ''"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-500 hover:text-white text-sm"
                        >
                            ✕
                        </button>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            @click="expandAll"
                            class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-xs font-semibold text-slate-300 hover:text-white hover:border-slate-700 transition"
                        >
                            Buka Semua
                        </button>
                        <button
                            type="button"
                            @click="collapseAll"
                            class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-xs font-semibold text-slate-300 hover:text-white hover:border-slate-700 transition"
                        >
                            Tutup Semua
                        </button>
                    </div>
                </div>

                <!-- Cluster Filter Pills -->
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 scrollbar-thin scrollbar-thumb-slate-800 scrollbar-track-transparent">
                    <button
                        type="button"
                        @click="selectedClusterId = 'all'"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-bold shrink-0 transition-all"
                        :class="selectedClusterId === 'all'
                            ? 'bg-cyan-500/20 text-cyan-300 border border-cyan-500/40 shadow-sm'
                            : 'bg-slate-900 text-slate-400 border border-slate-800 hover:text-slate-200 hover:bg-slate-800'"
                    >
                        Semua Klaster ({{ totalModuleCount }})
                    </button>
                    <button
                        v-for="cluster in clusters"
                        :key="cluster.id"
                        type="button"
                        @click="selectedClusterId = cluster.id"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-semibold shrink-0 transition-all flex items-center gap-1.5"
                        :class="selectedClusterId === cluster.id
                            ? 'bg-cyan-500/20 text-cyan-300 border border-cyan-500/40 shadow-sm'
                            : 'bg-slate-900 text-slate-400 border border-slate-800 hover:text-slate-200 hover:bg-slate-800'"
                    >
                        <span>{{ cluster.icon }}</span>
                        <span>Klaster {{ cluster.id }}</span>
                        <span class="text-[10px] text-slate-500">({{ (cluster.modules || []).length }})</span>
                    </button>
                </div>
            </div>

            <!-- Empty State for Search / Filter -->
            <div
                v-if="filteredClusters.length === 0"
                class="text-center py-16 px-4 bg-slate-900/60 rounded-3xl border border-slate-800 space-y-3"
            >
                <div class="text-4xl">🔎</div>
                <h3 class="text-lg font-bold text-white">Tidak ada rumus yang cocok</h3>
                <p class="text-sm text-slate-400 max-w-md mx-auto">
                    Tidak ditemukan modul rumus yang cocok dengan kata kunci "{{ searchQuery }}". Coba gunakan istilah umum seperti 'verb', 'connector', atau 'tense'.
                </p>
                <button
                    @click="searchQuery = ''; selectedClusterId = 'all'"
                    class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-white transition"
                >
                    Reset Filter Pencarian
                </button>
            </div>

            <!-- Cluster Cards & Accordion Modules List -->
            <div v-else class="space-y-8">
                <div
                    v-for="cluster in filteredClusters"
                    :key="cluster.id"
                    class="space-y-4"
                >
                    <!-- Cluster Section Banner -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-4 rounded-2xl bg-slate-900/80 border border-slate-800/90 shadow-sm">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-cyan-500/20 to-indigo-500/20 border border-cyan-500/30 flex items-center justify-center text-xl shrink-0">
                                {{ cluster.icon }}
                            </div>
                            <div>
                                <h2 class="text-base sm:text-lg font-bold text-white flex items-center gap-2">
                                    {{ cluster.title }}
                                </h2>
                                <p class="text-xs text-slate-400">
                                    {{ cluster.description }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0 self-start sm:self-auto">
                            <span class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-slate-800 text-cyan-300 border border-slate-700">
                                {{ cluster.badge }}
                            </span>
                            <span class="text-[11px] font-medium text-slate-400">
                                {{ (cluster.modules || []).length }} Modul
                            </span>
                        </div>
                    </div>

                    <!-- Modules in this Cluster -->
                    <div class="space-y-3">
                        <div
                            v-for="mod in cluster.modules"
                            :key="mod.code"
                            class="rounded-2xl border transition-all duration-200 overflow-hidden"
                            :class="expandedModules.has(mod.code)
                                ? 'bg-slate-900 border-cyan-500/30 shadow-lg shadow-cyan-950/20'
                                : 'bg-slate-900/60 border-slate-800/80 hover:border-slate-700'"
                        >
                            <!-- Module Accordion Header -->
                            <div
                                @click="toggleExpand(mod.code)"
                                class="p-4 sm:p-5 flex items-start justify-between gap-3 cursor-pointer select-none transition-colors"
                                :class="expandedModules.has(mod.code) ? 'bg-slate-800/40' : 'hover:bg-slate-800/30'"
                            >
                                <div class="flex items-start gap-3 min-w-0 flex-1">
                                    <span class="px-2.5 py-1 rounded-lg bg-cyan-950/90 border border-cyan-500/30 text-cyan-300 font-mono text-xs font-bold shrink-0 mt-0.5">
                                        {{ mod.code }}
                                    </span>
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <h3 class="text-sm sm:text-base font-bold text-slate-100 break-words leading-snug flex items-center flex-wrap gap-2">
                                            <span>{{ mod.title }}</span>
                                            <span
                                                v-if="isMastered(mod.code)"
                                                class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/30"
                                            >
                                                ✓ Paham
                                            </span>
                                        </h3>
                                        <p v-if="mod.subtitle" class="text-xs text-slate-400 break-words leading-relaxed">
                                            {{ mod.subtitle }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0 pt-0.5">
                                    <!-- Checkbox: Tandai Paham -->
                                    <label
                                        @click.stop
                                        class="flex items-center gap-2 px-2.5 py-1.5 rounded-xl text-xs font-semibold cursor-pointer select-none transition-all border"
                                        :class="isMastered(mod.code)
                                            ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-300'
                                            : 'bg-slate-800/80 border-slate-700/80 text-slate-400 hover:text-slate-200 hover:border-slate-600'"
                                        :title="isMastered(mod.code) ? 'Klik untuk batal tanda paham' : 'Tandai sudah paham materi ini'"
                                    >
                                        <input
                                            type="checkbox"
                                            :checked="isMastered(mod.code)"
                                            @change="toggleMastered(mod.code)"
                                            class="sr-only"
                                        />
                                        <span
                                            class="w-4 h-4 rounded-md flex items-center justify-center border transition-all shrink-0"
                                            :class="isMastered(mod.code)
                                                ? 'bg-emerald-500 border-emerald-400 text-slate-950 font-bold shadow-sm shadow-emerald-500/30'
                                                : 'border-slate-600 bg-slate-900/90 text-transparent'"
                                        >
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </span>
                                        <span class="hidden sm:inline text-xs font-medium">
                                            {{ isMastered(mod.code) ? 'Dipahami' : 'Paham' }}
                                        </span>
                                    </label>

                                    <!-- Accordion Expand/Collapse Chevron -->
                                    <div
                                        class="w-8 h-8 rounded-xl bg-slate-800/80 flex items-center justify-center text-slate-400 hover:text-slate-200 transition-transform duration-200"
                                        :class="{ 'rotate-180 text-cyan-400': expandedModules.has(mod.code) }"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                </div>
                            </div>

                            <!-- Module Details Content (Collapsible) -->
                            <div
                                v-show="expandedModules.has(mod.code)"
                                class="p-4 sm:p-6 border-t border-slate-800/80 space-y-5 bg-slate-950/40"
                            >
                                <!-- 1. Rumus Intuitif (Formula Chip) -->
                                <div class="space-y-1.5">
                                    <div class="flex items-center gap-2 text-xs font-bold text-cyan-400 uppercase tracking-wider">
                                        <span>📐</span>
                                        <span>Pola Rumus Intuitif</span>
                                    </div>
                                    <div class="p-3.5 rounded-xl bg-gradient-to-r from-slate-900 to-slate-950 border border-cyan-500/30 text-cyan-200 font-mono text-xs sm:text-sm font-semibold shadow-inner break-words whitespace-pre-wrap">
                                        {{ mod.formula }}
                                    </div>
                                </div>

                                <!-- 2. The TOEFL Trap (Jebakan Penguji) -->
                                <div class="space-y-1.5">
                                    <div class="flex items-center gap-2 text-xs font-bold text-amber-400 uppercase tracking-wider">
                                        <span>⚠️</span>
                                        <span>The TOEFL Trap (Jebakan Penguji)</span>
                                    </div>
                                    <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-200 text-xs sm:text-sm leading-relaxed break-words">
                                        {{ mod.trap }}
                                    </div>
                                </div>

                                <!-- 3. Trigger Words (Kata Kunci Pemicu) -->
                                <div v-if="mod.triggers && mod.triggers.length" class="space-y-2">
                                    <div class="flex items-center gap-2 text-xs font-bold text-slate-400 uppercase tracking-wider">
                                        <span>🔑</span>
                                        <span>Kata Kunci Pemicu (Exam Triggers)</span>
                                    </div>
                                    <div class="flex flex-wrap gap-1.5">
                                        <span
                                            v-for="trigger in mod.triggers"
                                            :key="trigger"
                                            class="px-2.5 py-1 rounded-lg text-xs font-mono font-medium bg-slate-800 border border-slate-700 text-slate-200"
                                        >
                                            {{ trigger }}
                                        </span>
                                    </div>
                                </div>

                                <!-- 4. Contoh Soal Ujian (Salah vs Benar) -->
                                <div v-if="mod.examples && mod.examples.length" class="space-y-3">
                                    <div class="flex items-center gap-2 text-xs font-bold text-slate-400 uppercase tracking-wider">
                                        <span>⚖️</span>
                                        <span>Analisis Contoh Ujian (Salah vs Benar)</span>
                                    </div>
                                    <div class="space-y-3">
                                        <div
                                            v-for="(example, exIdx) in mod.examples"
                                            :key="exIdx"
                                            class="p-4 rounded-xl bg-slate-900/90 border border-slate-800 space-y-2.5"
                                        >
                                            <div class="flex items-start gap-2.5 text-xs sm:text-sm">
                                                <span class="px-2 py-0.5 rounded bg-rose-500/20 text-rose-300 font-bold shrink-0 text-xs">
                                                    SALAH
                                                </span>
                                                <span class="text-rose-200/90 line-through decoration-rose-500 font-serif">
                                                    {{ example.wrong }}
                                                </span>
                                            </div>
                                            <div class="flex items-start gap-2.5 text-xs sm:text-sm">
                                                <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 font-bold shrink-0 text-xs">
                                                    BENAR
                                                </span>
                                                <span class="text-emerald-300 font-medium font-serif">
                                                    {{ example.correct }}
                                                </span>
                                            </div>
                                            <div v-if="example.explanation" class="text-xs text-slate-400 pl-2 border-l-2 border-slate-700">
                                                💡 {{ example.explanation }}
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- 5. SOP Eliminasi Sistematis -->
                                <div v-if="mod.elimination" class="space-y-2">
                                    <div class="flex items-center gap-2 text-xs font-bold text-indigo-400 uppercase tracking-wider">
                                        <span>🎯</span>
                                        <span>SOP Eliminasi Cepat</span>
                                    </div>
                                    <div class="p-3.5 rounded-xl bg-slate-900 border border-indigo-500/20 text-slate-300 text-xs leading-relaxed whitespace-pre-line font-mono">
                                        {{ mod.elimination }}
                                    </div>
                                </div>

                                <!-- Action CTA -->
                                <div class="pt-2 flex flex-wrap items-center justify-between gap-3 border-t border-slate-800/60">
                                    <div class="text-xs text-slate-500">
                                        Topik {{ mod.code }}: {{ mod.title }}
                                    </div>
                                    <Link
                                        :href="route('toefl.practice.structure.play', { module: mod.code })"
                                        class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-cyan-600/20 hover:bg-cyan-600/30 text-cyan-300 border border-cyan-500/40 text-xs font-bold transition"
                                    >
                                        <span>Latihan Soal Topik Ini ➔</span>
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
