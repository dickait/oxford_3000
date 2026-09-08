<script setup>
import { computed, ref, watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    initialTier: {
        type: String,
        default: 'mixed',
    },
    initialPos: {
        type: String,
        default: 'all',
    },
    tierStats: {
        type: Object,
        default: () => ({}),
    },
});

const emit = defineEmits(['close', 'start']);

const selectedTier = ref(props.initialTier || 'mixed');
const selectedPos = ref(props.initialPos || 'all');

watch(() => props.show, (newVal) => {
    if (newVal) {
        selectedTier.value = props.initialTier || 'mixed';
        selectedPos.value = props.initialPos || 'all';
    }
});

const TIERS = [
    {
        id: 'mixed',
        title: 'Adaptif (Campuran)',
        badge: 'A1 - C1',
        icon: '✨',
        description: 'Rekomendasi otomatis sistem, memprioritaskan kata yang belum dipelajari secara bertahap.',
        color: 'indigo',
        glow: 'border-indigo-500/40 bg-gradient-to-br from-indigo-950/50 via-slate-900 to-slate-950',
        activeRing: 'ring-2 ring-indigo-500 border-indigo-400',
        badgeClass: 'bg-indigo-500/20 text-indigo-300 border-indigo-500/40',
    },
    {
        id: 'beginner',
        title: 'Beginner (Pemula)',
        badge: 'A1 & A2',
        icon: '🌱',
        description: 'Kosakata dasar, benda sehari-hari, aktivitas harian, dan percakapan fundamental.',
        color: 'emerald',
        glow: 'border-emerald-500/40 bg-gradient-to-br from-emerald-950/50 via-slate-900 to-slate-950',
        activeRing: 'ring-2 ring-emerald-500 border-emerald-400',
        badgeClass: 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40',
    },
    {
        id: 'intermediate',
        title: 'Intermediate (Menengah)',
        badge: 'B1 & B2',
        icon: '⚡',
        description: 'Komunikasi kerja, opini & argumen, situasi sosial, dan kosakata ekspresif.',
        color: 'purple',
        glow: 'border-purple-500/40 bg-gradient-to-br from-purple-950/50 via-slate-900 to-slate-950',
        activeRing: 'ring-2 ring-purple-500 border-purple-400',
        badgeClass: 'bg-purple-500/20 text-purple-300 border-purple-500/40',
    },
    {
        id: 'advanced',
        title: 'Advanced (Mahir)',
        badge: 'C1',
        icon: '🔥',
        description: 'Kosakata profesional mendalam, teks ilmiah, literatur akademis, dan nuansa kompleks.',
        color: 'rose',
        glow: 'border-rose-500/40 bg-gradient-to-br from-rose-950/50 via-slate-900 to-slate-950',
        activeRing: 'ring-2 ring-rose-500 border-rose-400',
        badgeClass: 'bg-rose-500/20 text-rose-300 border-rose-500/40',
    },
];

const POS_TYPES = [
    { id: 'all', label: 'Semua Tipe', sub: 'Campuran', icon: '✨', color: 'indigo' },
    { id: 'noun', label: 'Noun', sub: 'Kata Benda', icon: '📦', color: 'sky' },
    { id: 'verb', label: 'Verb', sub: 'Kata Kerja', icon: '⚡', color: 'amber' },
    { id: 'adjective', label: 'Adjective', sub: 'Kata Sifat', icon: '🎨', color: 'pink' },
    { id: 'adverb', label: 'Adverb', sub: 'Kata Keterangan', icon: '🚀', color: 'emerald' },
    { id: 'other', label: 'Lainnya', sub: 'Grammar / Frasa', icon: '🧩', color: 'purple' },
];

const currentTierObj = computed(() => {
    return TIERS.find(t => t.id === selectedTier.value) || TIERS[0];
});

const currentPosObj = computed(() => {
    return POS_TYPES.find(p => p.id === selectedPos.value) || POS_TYPES[0];
});

const startLearning = () => {
    emit('close');
    emit('start', { tier: selectedTier.value, pos: selectedPos.value });
    router.visit(route('learn.index', {
        tier: selectedTier.value,
        pos: selectedPos.value,
    }));
};
</script>

<template>
    <Modal :show="show" @close="emit('close')" max-width="2xl">
        <div class="p-4 sm:p-7 bg-slate-900 text-slate-100 rounded-2xl sm:rounded-3xl space-y-4 sm:space-y-5 border border-slate-800 max-h-[90vh] overflow-y-auto">
            <!-- Modal Header -->
            <div class="flex items-start justify-between pb-3.5 border-b border-slate-800">
                <div class="space-y-1">
                    <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 text-[11px] font-semibold">
                        <span>🎯</span>
                        <span>Target Sesi Belajar</span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-black text-white tracking-tight">Pilih Target Kosakata</h2>
                    <p class="text-slate-400 text-xs sm:text-sm">
                        Sesuaikan tingkat kesulitan dan tipe kata untuk 5 flashcard harian Anda.
                    </p>
                </div>
                <button
                    type="button"
                    @click="emit('close')"
                    class="w-8 h-8 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white flex items-center justify-center transition-colors text-sm cursor-pointer shrink-0 ml-2"
                >
                    ✕
                </button>
            </div>

            <!-- Section 1: Tingkat Kesulitan (CEFR Tier) -->
            <div class="space-y-2.5">
                <div class="flex items-center justify-between">
                    <label class="text-xs sm:text-sm font-bold text-slate-200 flex items-center gap-1.5 uppercase tracking-wider">
                        <span>📊</span>
                        <span>1. Tingkat Kesulitan (CEFR Level)</span>
                    </label>
                    <span class="text-[11px] text-slate-400">Pilih 1 level</span>
                </div>

                <div class="grid grid-cols-2 gap-2 sm:gap-3">
                    <button
                        v-for="tier in TIERS"
                        :key="tier.id"
                        type="button"
                        @click="selectedTier = tier.id"
                        :class="[
                            'text-left p-2.5 sm:p-4 rounded-xl sm:rounded-2xl border transition-all duration-200 cursor-pointer flex flex-col justify-between group relative overflow-hidden',
                            selectedTier === tier.id
                                ? [tier.glow, tier.activeRing, 'shadow-lg']
                                : 'bg-slate-950/60 border-slate-800/90 hover:border-slate-700 hover:bg-slate-950/90'
                        ]"
                    >
                        <!-- Active Indicator Dot -->
                        <div
                            v-if="selectedTier === tier.id"
                            class="absolute top-2.5 right-2.5 sm:top-3 sm:right-3 w-2 sm:w-2.5 h-2 sm:h-2.5 rounded-full bg-emerald-400 animate-pulse shadow-sm shadow-emerald-400"
                        ></div>

                        <div class="space-y-1 sm:space-y-1.5">
                            <div class="flex items-center justify-between pr-3 sm:pr-4">
                                <span class="text-base sm:text-xl">{{ tier.icon }}</span>
                                <span :class="['px-1.5 sm:px-2 py-0.5 rounded-full border text-[9px] sm:text-[10px] font-bold', tier.badgeClass]">
                                    {{ tier.badge }}
                                </span>
                            </div>
                            <h3 class="text-xs sm:text-sm md:text-base font-bold text-white group-hover:text-indigo-200 transition-colors leading-tight">
                                {{ tier.title }}
                            </h3>
                            <p class="text-slate-400 text-[10px] sm:text-[11px] leading-relaxed line-clamp-2">
                                {{ tier.description }}
                            </p>
                        </div>

                        <!-- Sub-info unseen count if available -->
                        <div
                            v-if="tierStats && tierStats[tier.id]"
                            class="mt-2 sm:mt-2.5 pt-1.5 sm:pt-2 border-t border-slate-800/70 text-[9px] sm:text-[10px] text-slate-400 flex items-center justify-between flex-wrap gap-1"
                        >
                            <span class="truncate">{{ tierStats[tier.id].unseen ?? 0 }} kata belum</span>
                            <span v-if="selectedTier === tier.id" class="text-emerald-400 font-semibold shrink-0">✓</span>
                        </div>
                    </button>
                </div>
            </div>

            <!-- Section 2: Tipe Kata (Part of Speech / Sense POS) -->
            <div class="space-y-2.5 pt-1">
                <div class="flex items-center justify-between">
                    <label class="text-xs sm:text-sm font-bold text-slate-200 flex items-center gap-1.5 uppercase tracking-wider">
                        <span>🏷️</span>
                        <span>2. Tipe Kata (Part of Speech)</span>
                    </label>
                    <span class="text-[11px] text-slate-400">Pilih 1 jenis kata</span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    <button
                        v-for="p in POS_TYPES"
                        :key="p.id"
                        type="button"
                        @click="selectedPos = p.id"
                        :class="[
                            'text-left p-2.5 sm:p-3 rounded-xl border transition-all duration-200 cursor-pointer flex items-center space-x-2.5',
                            selectedPos === p.id
                                ? 'bg-indigo-600/20 border-indigo-500 ring-2 ring-indigo-500/60 shadow-md shadow-indigo-950/50 text-white'
                                : 'bg-slate-950/60 border-slate-800/80 hover:border-slate-700 text-slate-300 hover:text-white'
                        ]"
                    >
                        <span class="text-lg sm:text-xl shrink-0">{{ p.icon }}</span>
                        <div class="min-w-0">
                            <div class="text-xs sm:text-sm font-bold truncate leading-tight">
                                {{ p.label }}
                            </div>
                            <div class="text-[10px] text-slate-400 truncate">
                                {{ p.sub }}
                            </div>
                        </div>
                    </button>
                </div>
            </div>

            <!-- Section 3: Summary Bar & CTA Action -->
            <div class="pt-3 border-t border-slate-800 space-y-3">
                <div class="p-3 sm:p-3.5 rounded-2xl bg-slate-950/80 border border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
                    <div class="space-y-1.5 sm:space-y-0 sm:flex sm:items-center sm:gap-2.5">
                        <div class="flex items-center justify-between sm:justify-start">
                            <span class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">
                                Target Anda:
                            </span>
                            <span class="sm:hidden inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-500/15 border border-indigo-500/30 text-indigo-300">
                                5 Kartu Baru
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-950/50 border border-indigo-500/30 text-indigo-200 text-xs font-semibold">
                                <span>{{ currentTierObj.icon }}</span>
                                <span>{{ currentTierObj.title }}</span>
                            </span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-950/50 border border-emerald-500/30 text-emerald-200 text-xs font-semibold">
                                <span>{{ currentPosObj.icon }}</span>
                                <span>{{ currentPosObj.label }}</span>
                            </span>
                        </div>
                    </div>
                    <span class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 shrink-0">
                        5 Kartu Baru
                    </span>
                </div>

                <div class="flex items-center justify-end space-x-2.5">
                    <button
                        type="button"
                        @click="emit('close')"
                        class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs sm:text-sm font-semibold transition-colors cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="startLearning"
                        class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 via-teal-600 to-indigo-600 hover:from-emerald-500 hover:to-indigo-500 text-white text-xs sm:text-sm font-bold transition-all shadow-lg shadow-emerald-950/50 hover:shadow-emerald-600/30 flex items-center justify-center space-x-1.5 cursor-pointer active:scale-95 flex-1 sm:flex-initial"
                    >
                        <span>Mulai Belajar 5 Kata</span>
                        <span>➔</span>
                    </button>
                </div>
            </div>
        </div>
    </Modal>
</template>
