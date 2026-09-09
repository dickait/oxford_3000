<script setup>
import { computed, ref, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AudioButton from '@/Components/AudioButton.vue';
import Modal from '@/Components/Modal.vue';
import DangerButton from '@/Components/DangerButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';

const props = defineProps({
    journals: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            month: '',
        }),
    },
    stats: {
        type: Object,
        default: () => ({
            total_journals: 0,
            total_sentences: 0,
            distinct_words: 0,
            has_today_journal: false,
        }),
    },
});

const page = usePage();
const flash = computed(() => page.props.flash || {});

// State Search & Filter
const search = ref(props.filters.search || '');
const month = ref(props.filters.month || '');

let searchTimeout = null;
const applyFilters = () => {
    router.get(
        route('journals.index'),
        {
            search: search.value || undefined,
            month: month.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 350);
});

watch(month, () => {
    applyFilters();
});

const resetFilters = () => {
    search.value = '';
    month.value = '';
    applyFilters();
};

const hasActiveFilters = computed(() => {
    return Boolean(search.value || month.value);
});

// Mood details map
const moodMap = {
    productive: { label: 'Produktif', emoji: '⚡', color: 'text-amber-400 bg-amber-500/15 border-amber-500/30' },
    focused: { label: 'Fokus', emoji: '🎯', color: 'text-cyan-400 bg-cyan-500/15 border-cyan-500/30' },
    happy: { label: 'Bahagia', emoji: '😊', color: 'text-emerald-400 bg-emerald-500/15 border-emerald-500/30' },
    thoughtful: { label: 'Reflektif', emoji: '🤔', color: 'text-purple-400 bg-purple-500/15 border-purple-500/30' },
    tired: { label: 'Lelah', emoji: '😴', color: 'text-slate-400 bg-slate-500/15 border-slate-500/30' },
    challenging: { label: 'Menantang', emoji: '🔥', color: 'text-rose-400 bg-rose-500/15 border-rose-500/30' },
};

const getMoodDetail = (moodKey) => {
    return moodMap[moodKey] || { label: moodKey || 'Biasa', emoji: '📝', color: 'text-slate-300 bg-slate-800 border-slate-700' };
};

// Delete confirmation modal
const isDeleteModalOpen = ref(false);
const journalToDelete = ref(null);
const deleteForm = useForm({});

const confirmDelete = (journal) => {
    journalToDelete.value = journal;
    isDeleteModalOpen.value = true;
};

const submitDelete = () => {
    if (!journalToDelete.value) return;
    deleteForm.delete(route('journals.destroy', journalToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            isDeleteModalOpen.value = false;
            journalToDelete.value = null;
        },
    });
};
</script>

<template>
    <Head title="Jurnal Harian & Catatan Praktik" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center space-x-2.5">
                        <span class="text-2xl">📝</span>
                        <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">
                            Jurnal & Catatan Harian
                        </h1>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-indigo-500/15 border border-indigo-500/30 text-indigo-300">
                            Active Recall
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-400 mt-1">
                        Catat apa yang kamu kerjakan hari ini dan kembangkan pemahaman dengan membuat contoh kalimat sendiri.
                    </p>
                </div>

                <!-- Action Button: Write Journal -->
                <Link
                    :href="route('journals.create')"
                    class="inline-flex items-center justify-center space-x-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 via-purple-600 to-pink-600 hover:from-indigo-500 hover:to-pink-500 text-white font-semibold text-xs sm:text-sm shadow-lg shadow-indigo-600/25 active:scale-95 transition-all cursor-pointer border border-indigo-400/30 shrink-0"
                >
                    <span class="text-base">✍️</span>
                    <span>Tulis Jurnal Hari Ini</span>
                </Link>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Flash Message Toast -->
            <div
                v-if="flash.success"
                class="flex items-center justify-between p-3.5 sm:p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs sm:text-sm"
            >
                <div class="flex items-center space-x-2.5">
                    <span class="text-base">✓</span>
                    <span>{{ flash.success }}</span>
                </div>
            </div>

            <!-- 1. Stats Overview Cards -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                <!-- Total Journals -->
                <div class="p-3.5 sm:p-4 rounded-2xl bg-slate-900/80 border border-slate-800/90 backdrop-blur-md">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-slate-400 font-medium">Jurnal Ditulis</span>
                        <span class="text-lg">📖</span>
                    </div>
                    <div class="mt-2 text-xl sm:text-2xl font-black text-white">
                        {{ stats.total_journals.toLocaleString() }}
                    </div>
                    <div class="text-[10px] sm:text-xs text-slate-500 mt-0.5">Catatan aktivitas</div>
                </div>

                <!-- Total Sentences Formed -->
                <div class="p-3.5 sm:p-4 rounded-2xl bg-slate-900/80 border border-indigo-500/20 backdrop-blur-md">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-indigo-400 font-medium">Kalimat Praktik</span>
                        <span class="text-lg">💬</span>
                    </div>
                    <div class="mt-2 text-xl sm:text-2xl font-black text-indigo-300">
                        {{ stats.total_sentences.toLocaleString() }}
                    </div>
                    <div class="text-[10px] sm:text-xs text-slate-500 mt-0.5">Kalimat buatan sendiri</div>
                </div>

                <!-- Distinct Target Words -->
                <div class="p-3.5 sm:p-4 rounded-2xl bg-slate-900/80 border border-purple-500/20 backdrop-blur-md">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-purple-400 font-medium">Kosakata Aktif</span>
                        <span class="text-lg">🎯</span>
                    </div>
                    <div class="mt-2 text-xl sm:text-2xl font-black text-purple-300">
                        {{ stats.distinct_words.toLocaleString() }}
                    </div>
                    <div class="text-[10px] sm:text-xs text-slate-500 mt-0.5">Kata unik terpakai</div>
                </div>

                <!-- Today Status -->
                <div
                    class="p-3.5 sm:p-4 rounded-2xl backdrop-blur-md border transition-all"
                    :class="stats.has_today_journal
                        ? 'bg-emerald-500/10 border-emerald-500/30'
                        : 'bg-amber-500/10 border-amber-500/30'"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium" :class="stats.has_today_journal ? 'text-emerald-400' : 'text-amber-400'">
                            Jurnal Hari Ini
                        </span>
                        <span class="text-lg">{{ stats.has_today_journal ? '🌟' : '⏳' }}</span>
                    </div>
                    <div class="mt-2 text-base sm:text-lg font-black" :class="stats.has_today_journal ? 'text-emerald-300' : 'text-amber-300'">
                        {{ stats.has_today_journal ? 'Sudah Ditulis' : 'Belum Ditulis' }}
                    </div>
                    <div class="text-[10px] sm:text-xs text-slate-400 mt-0.5">
                        {{ stats.has_today_journal ? 'Streak terjaga!' : 'Tulis untuk raih +XP' }}
                    </div>
                </div>
            </div>

            <!-- 2. Search & Month Toolbar -->
            <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between">
                <!-- Search Input -->
                <div class="relative flex-1">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-500">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input
                        type="text"
                        v-model="search"
                        placeholder="Cari catatan, kata target, atau kalimat buatan..."
                        class="w-full pl-9 pr-4 py-2 bg-slate-950/70 border border-slate-800 rounded-xl text-xs sm:text-sm text-slate-200 placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all"
                    />
                </div>

                <!-- Month Picker & Reset -->
                <div class="flex items-center space-x-2">
                    <input
                        type="month"
                        v-model="month"
                        class="bg-slate-950/70 border border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-slate-200 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all cursor-pointer"
                    />

                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        @click="resetFilters"
                        class="px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition-colors cursor-pointer shrink-0"
                    >
                        Reset
                    </button>
                </div>
            </div>

            <!-- 3. Journals List / Timeline -->
            <div v-if="journals.data.length > 0" class="space-y-4">
                <article
                    v-for="journal in journals.data"
                    :key="journal.id"
                    class="p-4 sm:p-6 rounded-2xl bg-slate-900/80 border border-slate-800/80 hover:border-slate-700/80 transition-all shadow-md backdrop-blur-md space-y-4"
                >
                    <!-- Card Top Header -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-3 border-b border-slate-800/70">
                        <div class="flex items-center space-x-2.5 flex-wrap">
                            <span class="text-xs font-bold text-slate-400 flex items-center space-x-1">
                                <span>🗓️</span>
                                <span>{{ journal.entry_date_formatted }}</span>
                            </span>

                            <!-- Mood Badge -->
                            <span
                                v-if="journal.mood"
                                :class="[
                                    'inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold border',
                                    getMoodDetail(journal.mood).color
                                ]"
                            >
                                <span>{{ getMoodDetail(journal.mood).emoji }}</span>
                                <span>{{ getMoodDetail(journal.mood).label }}</span>
                            </span>

                            <!-- XP Badge -->
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/15 border border-amber-500/30 text-amber-300">
                                +{{ journal.xp_earned }} XP
                            </span>
                        </div>

                        <!-- Card Action Buttons -->
                        <div class="flex items-center space-x-1.5 self-end sm:self-auto">
                            <Link
                                :href="route('journals.edit', journal.id)"
                                class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700 text-xs font-medium transition-colors"
                                title="Edit Jurnal"
                            >
                                <span>✏️</span>
                                <span class="hidden sm:inline">Edit</span>
                            </Link>

                            <button
                                type="button"
                                @click="confirmDelete(journal)"
                                class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-300 border border-rose-500/30 text-xs font-medium transition-colors cursor-pointer"
                                title="Hapus Jurnal"
                            >
                                <span>🗑️</span>
                                <span class="hidden sm:inline">Hapus</span>
                            </button>
                        </div>
                    </div>

                    <!-- Journal Title & Content Body -->
                    <div>
                        <h2 class="text-base sm:text-lg font-black text-white tracking-tight">
                            {{ journal.title }}
                        </h2>
                        <div class="mt-2 text-xs sm:text-sm text-slate-300 whitespace-pre-line leading-relaxed font-sans">
                            {{ journal.content }}
                        </div>
                    </div>

                    <!-- Practiced Sentences Section -->
                    <div v-if="journal.sentences && journal.sentences.length > 0" class="pt-3 border-t border-slate-800/60">
                        <div class="flex items-center space-x-2 mb-2.5">
                            <span class="text-xs font-bold uppercase tracking-wider text-indigo-400 flex items-center space-x-1.5">
                                <span>💬</span>
                                <span>Praktik Kosakata ({{ journal.sentences.length }} Kalimat):</span>
                            </span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                            <div
                                v-for="item in journal.sentences"
                                :key="item.id"
                                class="p-3 rounded-xl bg-slate-950/60 border border-slate-800 hover:border-indigo-500/30 transition-all flex flex-col justify-between"
                            >
                                <div>
                                    <!-- Word Headword & Audio -->
                                    <div class="flex items-center justify-between gap-2 pb-1.5 border-b border-slate-800/50">
                                        <div class="flex items-center space-x-2">
                                            <span class="font-extrabold text-sm text-indigo-300 tracking-wide">
                                                {{ item.target_word }}
                                            </span>
                                            <span v-if="item.ipa" class="text-[11px] text-slate-400 font-mono">
                                                {{ item.ipa }}
                                            </span>
                                        </div>

                                        <!-- Pronounce Target Word -->
                                        <AudioButton :word="item.target_word" size="sm" />
                                    </div>

                                    <!-- User's Example Sentence with Speak Button -->
                                    <div class="mt-2 flex items-start justify-between gap-2">
                                        <p class="text-xs sm:text-sm text-slate-100 font-medium leading-normal italic">
                                            "{{ item.sentence }}"
                                        </p>
                                        <!-- Pronounce Whole Sentence -->
                                        <AudioButton
                                            :word="item.sentence"
                                            size="sm"
                                            title="Dengarkan pengucapan kalimat lengkap"
                                            class="shrink-0"
                                        />
                                    </div>

                                    <!-- Indonesian Translation -->
                                    <p v-if="item.translation" class="mt-1 text-[11px] sm:text-xs text-slate-400">
                                        Artinya: {{ item.translation }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </article>

                <!-- Pagination -->
                <div
                    v-if="journals.links && journals.links.length > 3"
                    class="p-4 bg-slate-900/60 rounded-2xl border border-slate-800/80 flex items-center justify-between flex-wrap gap-2 text-xs"
                >
                    <div class="text-slate-400">
                        Menampilkan {{ journals.from || 0 }} - {{ journals.to || 0 }} dari {{ journals.total }} jurnal
                    </div>

                    <div class="flex items-center space-x-1">
                        <Link
                            v-for="(link, idx) in journals.links"
                            :key="idx"
                            :href="link.url || '#'"
                            :class="[
                                'px-3 py-1.5 rounded-lg border transition-all',
                                link.active
                                    ? 'bg-indigo-600 text-white font-bold border-indigo-500 shadow-sm'
                                    : (link.url ? 'bg-slate-800/80 text-slate-300 border-slate-700/60 hover:bg-slate-700' : 'bg-slate-900/40 text-slate-600 border-transparent cursor-not-allowed')
                            ]"
                            v-html="link.label"
                        />
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div
                v-else
                class="p-8 sm:p-12 rounded-3xl bg-slate-900/60 border border-slate-800/80 text-center space-y-4 backdrop-blur-md"
            >
                <div class="text-5xl sm:text-6xl">📖</div>
                <div class="max-w-md mx-auto">
                    <h2 class="text-lg sm:text-xl font-bold text-white">Belum Ada Jurnal Tersimpan</h2>
                    <p class="text-xs sm:text-sm text-slate-400 mt-1">
                        Mulai hari ini dengan menulis catatan apa yang sudah kamu kerjakan, lalu praktikkan 1-3 kata bahasa Inggris dalam kalimat buatanmu!
                    </p>
                </div>
                <div>
                    <Link
                        :href="route('journals.create')"
                        class="inline-flex items-center space-x-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white font-semibold text-xs sm:text-sm shadow-lg shadow-indigo-600/30 transition-all active:scale-95"
                    >
                        <span>✍️</span>
                        <span>Mulai Tulis Jurnal Pertama</span>
                    </Link>
                </div>
            </div>
        </div>

        <!-- MODAL: Delete Confirmation -->
        <Modal :show="isDeleteModalOpen" @close="isDeleteModalOpen = false" max-width="md">
            <div class="p-6 bg-slate-900 text-slate-100 rounded-2xl border border-rose-500/30">
                <div class="flex items-center space-x-3 text-rose-400">
                    <span class="text-2xl">⚠️</span>
                    <h2 class="text-lg font-bold text-white">Hapus Jurnal</h2>
                </div>

                <p class="mt-3 text-xs sm:text-sm text-slate-300">
                    Apakah kamu yakin ingin menghapus jurnal
                    <strong class="text-white">"{{ journalToDelete?.title }}"</strong>
                    ({{ journalToDelete?.entry_date_formatted }})?
                </p>

                <p class="mt-2 text-xs text-rose-400 bg-rose-500/10 p-2.5 rounded-xl border border-rose-500/20">
                    Catatan beserta seluruh kalimat praktik kosakata di dalamnya akan ikut terhapus.
                </p>

                <div class="flex items-center justify-end space-x-3 mt-6">
                    <SecondaryButton
                        type="button"
                        @click="isDeleteModalOpen = false"
                        class="border-slate-700 text-slate-300 hover:bg-slate-800"
                    >
                        Batal
                    </SecondaryButton>
                    <DangerButton
                        type="button"
                        @click="submitDelete"
                        :disabled="deleteForm.processing"
                    >
                        {{ deleteForm.processing ? 'Menghapus...' : 'Ya, Hapus Jurnal' }}
                    </DangerButton>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
