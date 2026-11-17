<script setup>
import { computed, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    summary: {
        type: Object,
        required: true,
    },
    clusters: {
        type: Array,
        default: () => [],
    },
});

const activeSectionTab = ref('structure'); // 'listening' | 'structure' | 'reading'

const sectionTabs = [
    { id: 'listening', label: 'Listening', available: false },
    { id: 'structure', label: 'Structure & Written', available: true },
    { id: 'reading', label: 'Reading', available: false },
];

const searchQuery = ref('');
const selectedCluster = ref('all');
const statusFilter = ref('all'); // 'all' | 'empty' | 'low' | 'ready'
const sortBy = ref('order'); // 'order' | 'least' | 'most'

const LOW_THRESHOLD = 15;

const getModuleStatus = (total) => {
    if (total === 0) {
        return {
            key: 'empty',
            label: 'Kosong',
            badgeClass: 'bg-rose-950/80 text-rose-300 border-rose-800',
        };
    }
    if (total < LOW_THRESHOLD) {
        return {
            key: 'low',
            label: 'Perlu Tambah',
            badgeClass: 'bg-amber-950/80 text-amber-300 border-amber-800',
        };
    }
    return {
        key: 'ready',
        label: 'Cukup',
        badgeClass: 'bg-emerald-950/80 text-emerald-300 border-emerald-800',
    };
};

const hasActiveFilters = computed(() => {
    return (
        searchQuery.value.trim() !== '' ||
        selectedCluster.value !== 'all' ||
        statusFilter.value !== 'all' ||
        sortBy.value !== 'order'
    );
});

const resetFilters = () => {
    searchQuery.value = '';
    selectedCluster.value = 'all';
    statusFilter.value = 'all';
    sortBy.value = 'order';
};

const filteredClusters = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.clusters
        .filter((cluster) => {
            if (selectedCluster.value !== 'all' && String(cluster.cluster_id) !== String(selectedCluster.value)) {
                return false;
            }
            return true;
        })
        .map((cluster) => {
            let modules = cluster.modules.filter((mod) => {
                if (statusFilter.value !== 'all') {
                    const status = getModuleStatus(mod.total_questions).key;
                    if (status !== statusFilter.value) {
                        return false;
                    }
                }

                if (query !== '') {
                    const haystack = `${mod.module_code} ${mod.title} ${mod.subtitle || ''}`.toLowerCase();
                    if (!haystack.includes(query)) {
                        return false;
                    }
                }

                return true;
            });

            if (sortBy.value === 'least') {
                modules = [...modules].sort((a, b) => a.total_questions - b.total_questions);
            } else if (sortBy.value === 'most') {
                modules = [...modules].sort((a, b) => b.total_questions - a.total_questions);
            }

            return {
                ...cluster,
                filteredModules: modules,
            };
        })
        .filter((cluster) => cluster.filteredModules.length > 0);
});

const totalPartAPercent = computed(() => {
    if (!props.summary.total_questions) return 0;
    return Math.round((props.summary.total_part_a / props.summary.total_questions) * 100);
});

const totalPartBPercent = computed(() => {
    if (!props.summary.total_questions) return 0;
    return Math.round((props.summary.total_part_b / props.summary.total_questions) * 100);
});

const getPartWidth = (partCount, total) => {
    if (!total || total <= 0) return '0%';
    return `${Math.round((partCount / total) * 100)}%`;
};
</script>

<template>
    <Head title="Bank Soal TOEFL per MOD" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-100 tracking-tight">
                        Distribusi Bank Soal TOEFL Structure
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm text-slate-400">
                        Pantau jumlah soal Part A dan Part B untuk setiap klaster MOD-1 hingga MOD-6 beserta subpointnya.
                    </p>
                </div>

                <Link
                    :href="route('toefl.practice.structure')"
                    class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-200 text-xs sm:text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-400 shrink-0"
                >
                    Buka Halaman Latihan TOEFL
                </Link>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Section Tabs: Listening, Structure & Written, Reading -->
            <div
                role="tablist"
                aria-label="Bagian TOEFL ITP"
                class="flex flex-wrap items-center gap-2 border-b border-slate-800 pb-3"
            >
                <button
                    v-for="tab in sectionTabs"
                    :key="tab.id"
                    type="button"
                    role="tab"
                    :aria-selected="activeSectionTab === tab.id"
                    @click="activeSectionTab = tab.id"
                    class="min-h-[44px] px-4 py-2 rounded-lg text-xs sm:text-sm font-semibold border transition-colors cursor-pointer inline-flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-400"
                    :class="activeSectionTab === tab.id
                        ? 'bg-cyan-500/15 text-cyan-300 border-cyan-500/60'
                        : 'bg-slate-900 text-slate-300 border-slate-800 hover:border-slate-700 hover:text-slate-100'"
                >
                    <span>{{ tab.label }}</span>
                    <span
                        v-if="!tab.available"
                        class="px-1.5 py-0.5 rounded bg-slate-800 text-slate-400 text-[10px] font-medium border border-slate-700"
                    >
                        Segera
                    </span>
                </button>
            </div>

            <!-- Tab Content: Listening / Reading (Belum Tersedia) -->
            <section
                v-if="activeSectionTab !== 'structure'"
                role="tabpanel"
                class="rounded-xl bg-slate-900 border border-slate-800 p-8 sm:p-10 text-center"
            >
                <h2 class="text-base sm:text-lg font-semibold text-slate-100">
                    Bank soal {{ activeSectionTab === 'listening' ? 'Listening (Section 1)' : 'Reading (Section 3)' }} belum tersedia
                </h2>
                <p class="mt-2 text-sm text-slate-400 max-w-lg mx-auto">
                    Saat ini modul dan bank soal yang aktif di sistem baru mencakup Section 2 (Structure &amp; Written Expression). Data distribusi untuk bagian ini akan tampil otomatis setelah modulnya ditambahkan.
                </p>
                <button
                    type="button"
                    @click="activeSectionTab = 'structure'"
                    class="mt-5 inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-slate-950 font-semibold text-sm transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-400"
                >
                    Lihat Distribusi Structure &amp; Written
                </button>
            </section>

            <!-- Tab Content: Structure & Written -->
            <div v-else role="tabpanel" class="space-y-6">
            <!-- Ringkasan Distribusi Global (Satu Baris Terpadu) -->
            <section
                aria-label="Ringkasan total soal TOEFL"
                class="rounded-xl bg-slate-900 border border-slate-800 p-4 sm:p-5"
            >
                <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 sm:gap-6">
                    <div>
                        <div class="text-xs text-slate-400">Total Soal Structure</div>
                        <div class="mt-1 text-2xl sm:text-3xl font-bold text-slate-100 tabular-nums">
                            {{ summary.total_questions.toLocaleString() }}
                        </div>
                        <div class="mt-1 text-xs text-slate-400">
                            {{ summary.total_clusters }} klaster, {{ summary.total_subpoints }} subpoint
                        </div>
                    </div>

                    <div>
                        <div class="text-xs text-slate-400">Part A (Structure)</div>
                        <div class="mt-1 text-2xl sm:text-3xl font-bold text-cyan-400 tabular-nums">
                            {{ summary.total_part_a.toLocaleString() }}
                        </div>
                        <div class="mt-1 text-xs text-slate-400">
                            {{ totalPartAPercent }}% dari total soal
                        </div>
                    </div>

                    <div>
                        <div class="text-xs text-slate-400">Part B (Written Expression)</div>
                        <div class="mt-1 text-2xl sm:text-3xl font-bold text-amber-400 tabular-nums">
                            {{ summary.total_part_b.toLocaleString() }}
                        </div>
                        <div class="mt-1 text-xs text-slate-400">
                            {{ totalPartBPercent }}% dari total soal
                        </div>
                    </div>

                    <div>
                        <div class="text-xs text-slate-400">Subpoint Kosong (0 Soal)</div>
                        <div
                            class="mt-1 text-2xl sm:text-3xl font-bold tabular-nums"
                            :class="summary.empty_subpoints > 0 ? 'text-rose-400' : 'text-emerald-400'"
                        >
                            {{ summary.empty_subpoints }}
                        </div>
                        <div class="mt-1 text-xs text-slate-400">
                            Prioritas utama untuk ditambah
                        </div>
                    </div>

                    <div>
                        <div class="text-xs text-slate-400">Subpoint Perlu Tambah (&lt; {{ LOW_THRESHOLD }})</div>
                        <div
                            class="mt-1 text-2xl sm:text-3xl font-bold tabular-nums"
                            :class="summary.low_subpoints > 0 ? 'text-amber-300' : 'text-emerald-400'"
                        >
                            {{ summary.low_subpoints }}
                        </div>
                        <div class="mt-1 text-xs text-slate-400">
                            Target minimal {{ LOW_THRESHOLD }} soal per subpoint
                        </div>
                    </div>
                </div>

                <div
                    v-if="summary.unassigned_count > 0"
                    class="mt-4 pt-3 border-t border-slate-800 text-xs text-amber-300"
                >
                    Catatan: Terdapat {{ summary.unassigned_count }} soal section structure yang belum terhubung ke subpoint (skill_id kosong).
                </div>
            </section>

            <!-- Kontrol Filter & Pencarian -->
            <section
                aria-label="Filter dan pencarian modul"
                class="rounded-xl bg-slate-900 border border-slate-800 p-4 space-y-4"
            >
                <div class="flex flex-col lg:flex-row lg:items-center gap-3">
                    <div class="flex-1">
                        <label for="mod-search" class="sr-only">Cari kode atau judul MOD</label>
                        <input
                            id="mod-search"
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cari kode atau topik (contoh: MOD-2.3, Inversion, Tenses)..."
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:border-cyan-400 focus-visible:ring-2 focus-visible:ring-cyan-400"
                        />
                    </div>

                    <div class="grid grid-cols-2 sm:flex sm:items-center gap-2.5">
                        <div>
                            <label for="status-filter" class="sr-only">Filter status jumlah soal</label>
                            <select
                                id="status-filter"
                                v-model="statusFilter"
                                class="w-full min-h-[44px] px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-200 focus:outline-none focus:border-cyan-400 focus-visible:ring-2 focus-visible:ring-cyan-400"
                            >
                                <option value="all">Semua Status</option>
                                <option value="empty">Kosong (0 soal)</option>
                                <option value="low">Perlu Tambah (1-{{ LOW_THRESHOLD - 1 }})</option>
                                <option value="ready">Cukup (&ge; {{ LOW_THRESHOLD }})</option>
                            </select>
                        </div>

                        <div>
                            <label for="sort-by" class="sr-only">Urutkan subpoint</label>
                            <select
                                id="sort-by"
                                v-model="sortBy"
                                class="w-full min-h-[44px] px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-sm text-slate-200 focus:outline-none focus:border-cyan-400 focus-visible:ring-2 focus-visible:ring-cyan-400"
                            >
                                <option value="order">Urutan MOD</option>
                                <option value="least">Soal Paling Sedikit</option>
                                <option value="most">Soal Paling Banyak</option>
                            </select>
                        </div>

                        <button
                            v-if="hasActiveFilters"
                            type="button"
                            @click="resetFilters"
                            class="col-span-2 sm:col-span-1 min-h-[44px] px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs sm:text-sm font-medium text-slate-200 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-400"
                        >
                            Reset Filter
                        </button>
                    </div>
                </div>

                <!-- Tab Klaster MOD-1 s/d MOD-6 -->
                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <button
                        type="button"
                        @click="selectedCluster = 'all'"
                        class="min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-400"
                        :class="selectedCluster === 'all'
                            ? 'bg-cyan-500/15 text-cyan-300 border-cyan-500/60'
                            : 'bg-slate-950 text-slate-300 border-slate-800 hover:border-slate-700'"
                    >
                        Semua Klaster
                    </button>

                    <button
                        v-for="cluster in clusters"
                        :key="cluster.cluster_id"
                        type="button"
                        @click="selectedCluster = String(cluster.cluster_id)"
                        class="min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-400"
                        :class="String(selectedCluster) === String(cluster.cluster_id)
                            ? 'bg-cyan-500/15 text-cyan-300 border-cyan-500/60'
                            : 'bg-slate-950 text-slate-300 border-slate-800 hover:border-slate-700'"
                    >
                        {{ cluster.code }} ({{ cluster.total_questions }})
                    </button>
                </div>
            </section>

            <!-- Empty State: Belum ada data modul sama sekali -->
            <section
                v-if="clusters.length === 0"
                class="rounded-xl bg-slate-900 border border-slate-800 p-8 text-center"
            >
                <h2 class="text-base font-semibold text-slate-200">
                    Belum ada data modul TOEFL Structure di database
                </h2>
                <p class="mt-1.5 text-sm text-slate-400 max-w-md mx-auto">
                    Data modul (toefl_skills) belum tersedia. Jalankan seeder TOEFL terlebih dahulu agar daftar MOD-1 hingga MOD-6 muncul di halaman ini.
                </p>
            </section>

            <!-- Empty State: Filter tidak menemukan hasil -->
            <section
                v-else-if="filteredClusters.length === 0"
                class="rounded-xl bg-slate-900 border border-slate-800 p-8 text-center"
            >
                <h2 class="text-base font-semibold text-slate-200">
                    Tidak ada subpoint MOD yang cocok dengan filter
                </h2>
                <p class="mt-1.5 text-sm text-slate-400">
                    Ubah kata kunci pencarian atau pilih ulang filter status dan klaster.
                </p>
                <button
                    type="button"
                    @click="resetFilters"
                    class="mt-4 inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-slate-950 font-semibold text-sm transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-400"
                >
                    Tampilkan Semua MOD
                </button>
            </section>

            <!-- Daftar Klaster MOD-1 s/d MOD-6 -->
            <div v-else class="space-y-5">
                <section
                    v-for="cluster in filteredClusters"
                    :key="cluster.cluster_id"
                    class="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden"
                >
                    <!-- Header Klaster -->
                    <div class="px-4 py-3.5 sm:px-5 bg-slate-950/60 border-b border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2.5">
                                <span class="px-2 py-0.5 rounded bg-slate-800 border border-slate-700 text-xs font-bold text-cyan-300 tabular-nums">
                                    {{ cluster.code }}
                                </span>
                                <h2 class="text-sm sm:text-base font-semibold text-slate-100">
                                    {{ cluster.title }}
                                </h2>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-300 tabular-nums">
                            <span>Part A: <strong class="text-cyan-400">{{ cluster.part_a_count }}</strong></span>
                            <span>Part B: <strong class="text-amber-400">{{ cluster.part_b_count }}</strong></span>
                            <span>Total Klaster: <strong class="text-slate-100">{{ cluster.total_questions }} soal</strong></span>
                        </div>
                    </div>

                    <!-- Tabel Desktop / Tablet -->
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-800 text-xs font-medium text-slate-400 bg-slate-900">
                                    <th class="py-3 px-5 w-28">Kode</th>
                                    <th class="py-3 px-4">Topik Subpoint</th>
                                    <th class="py-3 px-4 w-28 text-right">Part A</th>
                                    <th class="py-3 px-4 w-28 text-right">Part B</th>
                                    <th class="py-3 px-4 w-28 text-right">Total</th>
                                    <th class="py-3 px-4 w-44">Rasio A / B</th>
                                    <th class="py-3 px-5 w-32 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/80 text-sm">
                                <tr
                                    v-for="mod in cluster.filteredModules"
                                    :key="mod.id"
                                    class="hover:bg-slate-800/40 transition-colors"
                                >
                                    <td class="py-3.5 px-5 font-mono text-xs font-semibold text-slate-200 whitespace-nowrap">
                                        {{ mod.module_code }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-medium text-slate-100">{{ mod.title }}</div>
                                        <div v-if="mod.subtitle" class="text-xs text-slate-400 mt-0.5">
                                            {{ mod.subtitle }}
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-semibold text-cyan-400 tabular-nums">
                                        {{ mod.part_a_count }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-semibold text-amber-400 tabular-nums">
                                        {{ mod.part_b_count }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-bold text-slate-100 tabular-nums">
                                        {{ mod.total_questions }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div
                                            v-if="mod.total_questions > 0"
                                            class="h-2 w-full rounded-full bg-slate-800 overflow-hidden flex"
                                            :title="`Part A: ${mod.part_a_count}, Part B: ${mod.part_b_count}`"
                                        >
                                            <div
                                                class="h-full bg-cyan-400"
                                                :style="{ width: getPartWidth(mod.part_a_count, mod.total_questions) }"
                                            />
                                            <div
                                                class="h-full bg-amber-400"
                                                :style="{ width: getPartWidth(mod.part_b_count, mod.total_questions) }"
                                            />
                                        </div>
                                        <div v-else class="text-xs text-slate-500">
                                            Belum ada soal
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                        <span
                                            class="inline-block px-2.5 py-0.5 rounded text-xs font-medium border"
                                            :class="getModuleStatus(mod.total_questions).badgeClass"
                                        >
                                            {{ getModuleStatus(mod.total_questions).label }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Tampilan Mobile (Stacked List, Tanpa Overflow Horizontal) -->
                    <div class="md:hidden divide-y divide-slate-800">
                        <div
                            v-for="mod in cluster.filteredModules"
                            :key="mod.id"
                            class="p-4 space-y-2.5"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="font-mono text-xs font-semibold text-cyan-300">
                                        {{ mod.module_code }}
                                    </span>
                                    <h3 class="text-sm font-semibold text-slate-100 mt-0.5">
                                        {{ mod.title }}
                                    </h3>
                                </div>
                                <span
                                    class="shrink-0 px-2 py-0.5 rounded text-xs font-medium border"
                                    :class="getModuleStatus(mod.total_questions).badgeClass"
                                >
                                    {{ getModuleStatus(mod.total_questions).label }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between text-xs text-slate-300 tabular-nums">
                                <span>Part A: <strong class="text-cyan-400">{{ mod.part_a_count }}</strong></span>
                                <span>Part B: <strong class="text-amber-400">{{ mod.part_b_count }}</strong></span>
                                <span>Total: <strong class="text-slate-100">{{ mod.total_questions }}</strong></span>
                            </div>

                            <div
                                v-if="mod.total_questions > 0"
                                class="h-1.5 w-full rounded-full bg-slate-800 overflow-hidden flex"
                            >
                                <div
                                    class="h-full bg-cyan-400"
                                    :style="{ width: getPartWidth(mod.part_a_count, mod.total_questions) }"
                                />
                                <div
                                    class="h-full bg-amber-400"
                                    :style="{ width: getPartWidth(mod.part_b_count, mod.total_questions) }"
                                />
                            </div>
                        </div>
                    </div>
                </section>
            </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

