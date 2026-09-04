<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AudioButton from '@/Components/AudioButton.vue';
import VoiceSelector from '@/Components/VoiceSelector.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useSpeechVoice } from '@/composables/useSpeechVoice';

const props = defineProps({
    words: {
        type: Array,
        default: () => [],
    },
    dailyGoal: {
        type: Number,
        default: 5,
    },
    streakCount: {
        type: Number,
        default: 0,
    },
    hasStudiedToday: {
        type: Boolean,
        default: false,
    },
});

const { playSpeech } = useSpeechVoice();

// Antrean kartu yang sedang dipelajari
const queue = ref([...props.words]);
const completedWords = ref([]);
const isFlipped = ref(false);
const isCompleted = ref(false);
const isSubmitting = ref(false);
const autoPlayAudio = ref(true);

const totalWords = computed(() => props.words.length);
const currentCard = computed(() => queue.value[0] || null);
const currentIndex = computed(() => {
    return Math.min(completedWords.value.length + 1, totalWords.value);
});
const progressPercent = computed(() => {
    if (totalWords.value === 0) return 100;
    return Math.round((completedWords.value.length / totalWords.value) * 100);
});

// Helper warna CEFR
const getCefrTheme = (cefr) => {
    switch (cefr) {
        case 'A1':
            return {
                badge: 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40',
                glow: 'from-emerald-600/20 via-slate-900 to-slate-950',
                border: 'border-emerald-500/30',
                text: 'text-emerald-400',
            };
        case 'A2':
            return {
                badge: 'bg-sky-500/20 text-sky-300 border-sky-500/40',
                glow: 'from-sky-600/20 via-slate-900 to-slate-950',
                border: 'border-sky-500/30',
                text: 'text-sky-400',
            };
        case 'B1':
            return {
                badge: 'bg-purple-500/20 text-purple-300 border-purple-500/40',
                glow: 'from-purple-600/20 via-slate-900 to-slate-950',
                border: 'border-purple-500/30',
                text: 'text-purple-400',
            };
        case 'B2':
            return {
                badge: 'bg-amber-500/20 text-amber-300 border-amber-500/40',
                glow: 'from-amber-600/20 via-slate-900 to-slate-950',
                border: 'border-amber-500/30',
                text: 'text-amber-400',
            };
        default:
            return {
                badge: 'bg-indigo-500/20 text-indigo-300 border-indigo-500/40',
                glow: 'from-indigo-600/20 via-slate-900 to-slate-950',
                border: 'border-indigo-500/30',
                text: 'text-indigo-400',
            };
    }
};

// Pembalikan kartu
const toggleFlip = () => {
    isFlipped.value = !isFlipped.value;
    if (isFlipped.value && autoPlayAudio.value && currentCard.value) {
        playSpeech(currentCard.value.headword);
    }
};

// Jawaban: Masih Asing / Belum Paham (masukkan kembali ke antrean akhir)
const handleNeedReview = () => {
    if (!currentCard.value) return;
    const card = queue.value.shift();
    queue.value.push(card);
    isFlipped.value = false;
};

// Jawaban: Paham! (lulus)
const handleUnderstood = () => {
    if (!currentCard.value) return;
    const card = queue.value.shift();
    if (!completedWords.value.some(w => w.id === card.id)) {
        completedWords.value.push(card);
    }

    isFlipped.value = false;

    // Jika semua antrean habis, selesaikan sesi
    if (queue.value.length === 0) {
        finishSession();
    } else if (autoPlayAudio.value && queue.value[0]) {
        // Otomatis putar audio kata berikutnya
        setTimeout(() => {
            if (queue.value[0]) {
                playSpeech(queue.value[0].headword);
            }
        }, 200);
    }
};

// Submit hasil sesi ke backend
const finishSession = async () => {
    isSubmitting.value = true;
    try {
        const payload = {
            sense_ids: completedWords.value.map(w => w.id),
            duration_seconds: 60,
        };

        const response = await fetch('/learn/complete', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                'Accept': 'application/json',
            },
            body: JSON.stringify(payload),
        });

        if (response.ok) {
            isCompleted.value = true;
        } else {
            console.error('Gagal menyimpan sesi belajar');
            isCompleted.value = true;
        }
    } catch (e) {
        console.error('Error finishing session:', e);
        isCompleted.value = true;
    } finally {
        isSubmitting.value = false;
    }
};

// Keyboard shortcut navigation
const handleKeydown = (e) => {
    if (isCompleted.value) return;

    if (e.code === 'Space') {
        e.preventDefault();
        toggleFlip();
    } else if (e.key === '1') {
        e.preventDefault();
        handleNeedReview();
    } else if (e.key === '2' || e.code === 'Enter') {
        e.preventDefault();
        handleUnderstood();
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
    if (autoPlayAudio.value && currentCard.value) {
        playSpeech(currentCard.value.headword);
    }
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <Head title="Pelajari Kata Baru — Oxford 3000" />

    <AuthenticatedLayout>
        <div class="max-w-2xl mx-auto space-y-4 sm:space-y-6 pb-20 sm:pb-8">
            <!-- 1. Top Bar: Navigasi, Progress & Audio Quick Settings -->
            <div class="flex items-center justify-between gap-3">
                <Link
                    :href="route('dashboard')"
                    class="inline-flex items-center space-x-1 px-3 py-1.5 rounded-xl bg-slate-900 border border-slate-800 text-xs font-semibold text-slate-300 hover:text-white transition-colors"
                >
                    <span>←</span>
                    <span>Dashboard</span>
                </Link>

                <!-- Step Counter & Mini Progress -->
                <div class="flex items-center space-x-2">
                    <span class="text-xs font-bold text-slate-300">
                        {{ isCompleted ? totalWords : currentIndex }} / {{ totalWords }} Kata
                    </span>
                    <div class="w-24 sm:w-36 h-2 bg-slate-800 rounded-full overflow-hidden p-0.5 border border-slate-700/60">
                        <div
                            class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-indigo-500 transition-all duration-300"
                            :style="{ width: `${progressPercent}%` }"
                        ></div>
                    </div>
                </div>

                <!-- Auto-Play Audio Toggle -->
                <button
                    type="button"
                    @click="autoPlayAudio = !autoPlayAudio"
                    :class="[
                        'px-2.5 py-1.5 rounded-xl border text-xs font-semibold transition-colors flex items-center space-x-1 cursor-pointer',
                        autoPlayAudio
                            ? 'bg-indigo-600/20 border-indigo-500/40 text-indigo-300'
                            : 'bg-slate-900 border-slate-800 text-slate-500'
                    ]"
                    :title="autoPlayAudio ? 'Audio Otomatis Aktif' : 'Audio Otomatis Nonaktif'"
                >
                    <span>🔊</span>
                    <span class="hidden sm:inline">{{ autoPlayAudio ? 'Auto' : 'Mute' }}</span>
                </button>
            </div>

            <!-- 2. Main Sesi Belajar: 3D Flip Card -->
            <div v-if="!isCompleted && currentCard" class="space-y-4 sm:space-y-5">
                <!-- 3D Card Scene Container -->
                <div
                    class="scene w-full h-[380px] sm:h-[430px] cursor-pointer select-none"
                    @click="toggleFlip"
                >
                    <div
                        :class="[
                            'card-3d w-full h-full relative rounded-3xl shadow-2xl transition-transform duration-500',
                            isFlipped ? 'is-flipped' : ''
                        ]"
                    >
                        <!-- ================= SISI DEPAN (FRONT CARD) ================= -->
                        <div
                            :class="[
                                'card-face card-front absolute inset-0 rounded-3xl p-6 sm:p-8 flex flex-col justify-between border bg-gradient-to-br',
                                getCefrTheme(currentCard.cefr).glow,
                                getCefrTheme(currentCard.cefr).border
                            ]"
                        >
                            <!-- Top Header: CEFR & Part of Speech -->
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-2">
                                    <span
                                        :class="[
                                            'px-3 py-1 rounded-full text-xs font-extrabold border uppercase tracking-wider',
                                            getCefrTheme(currentCard.cefr).badge
                                        ]"
                                    >
                                        {{ currentCard.cefr }}
                                    </span>
                                    <span class="px-2.5 py-1 rounded-full bg-slate-800/80 border border-slate-700/60 text-slate-300 text-xs font-semibold capitalize">
                                        {{ currentCard.pos }}
                                    </span>
                                </div>

                                <div @click.stop>
                                    <AudioButton
                                        :word="currentCard.headword"
                                        size="md"
                                        title="Dengarkan pelafalan kata"
                                    />
                                </div>
                            </div>

                            <!-- Center: Headword & Clarification -->
                            <div class="text-center space-y-2 my-auto">
                                <h2 class="text-3xl sm:text-5xl font-black text-white tracking-tight drop-shadow-md">
                                    {{ currentCard.headword }}
                                </h2>
                                <p v-if="currentCard.clarification" class="text-xs sm:text-sm text-slate-400 italic">
                                    ({{ currentCard.clarification }})
                                </p>
                                <p class="text-xs text-indigo-300 font-mono tracking-wider pt-1">
                                    Oxford 3000 Vocabulary
                                </p>
                            </div>

                            <!-- Bottom Prompt -->
                            <div class="text-center pt-4 border-t border-slate-800/80 flex items-center justify-center space-x-1.5 text-xs text-slate-400">
                                <span>👆</span>
                                <span>Ketuk kartu untuk melihat arti & contoh kalimat</span>
                                <span class="hidden sm:inline text-slate-500 font-mono">[Spasi]</span>
                            </div>
                        </div>

                        <!-- ================= SISI BELAKANG (BACK CARD) ================= -->
                        <div
                            :class="[
                                'card-face card-back absolute inset-0 rounded-3xl p-5 sm:p-7 flex flex-col justify-between border bg-slate-900/95',
                                getCefrTheme(currentCard.cefr).border
                            ]"
                        >
                            <!-- Top: Mini Header -->
                            <div class="flex items-center justify-between border-b border-slate-800 pb-2.5">
                                <div class="flex items-center space-x-2">
                                    <span class="text-base sm:text-lg font-black text-white">
                                        {{ currentCard.headword }}
                                    </span>
                                    <span class="text-xs text-slate-400 italic">
                                        ({{ currentCard.pos }})
                                    </span>
                                </div>
                                <div @click.stop>
                                    <AudioButton
                                        :word="currentCard.headword"
                                        size="sm"
                                    />
                                </div>
                            </div>

                            <!-- Center: Arti & Definisi -->
                            <div class="space-y-3 sm:space-y-4 my-auto overflow-y-auto max-h-[220px] sm:max-h-[250px] pr-1">
                                <!-- Arti Utama -->
                                <div class="space-y-1">
                                    <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-emerald-400">
                                        Arti Indonesia
                                    </span>
                                    <div class="text-xl sm:text-2xl font-black text-white leading-snug">
                                        {{ currentCard.meaning_id }}
                                    </div>
                                </div>

                                <!-- Definisi Konteks -->
                                <div v-if="currentCard.definition_id" class="text-xs sm:text-sm text-slate-300 leading-relaxed bg-slate-950/60 p-2.5 sm:p-3 rounded-xl border border-slate-800">
                                    💡 <span class="font-medium">{{ currentCard.definition_id }}</span>
                                </div>

                                <!-- Contoh Kalimat -->
                                <div v-if="currentCard.example_en" class="space-y-1.5 p-3 rounded-xl bg-indigo-950/30 border border-indigo-500/20">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="text-xs sm:text-sm text-indigo-100 font-medium italic">
                                            "{{ currentCard.example_en }}"
                                        </p>
                                        <div @click.stop class="shrink-0">
                                            <AudioButton
                                                :word="currentCard.example_en"
                                                size="sm"
                                                title="Dengarkan contoh kalimat"
                                            />
                                        </div>
                                    </div>
                                    <p v-if="currentCard.example_id" class="text-[11px] sm:text-xs text-slate-400">
                                        {{ currentCard.example_id }}
                                    </p>
                                </div>
                            </div>

                            <!-- Bottom Hint -->
                            <div class="text-center pt-2 border-t border-slate-800/80 text-[11px] text-slate-400">
                                <span>👆 Ketuk kartu untuk membalik kembali</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Bottom Action Controls (Thumb-Zone Ergonomics) -->
                <div class="grid grid-cols-2 gap-3 pt-1">
                    <!-- Tombol 1: Belum Paham (Kaji Ulang) -->
                    <button
                        type="button"
                        @click="handleNeedReview"
                        class="w-full py-3 sm:py-3.5 px-4 rounded-2xl bg-slate-900/90 hover:bg-rose-950/40 text-rose-300 hover:text-rose-200 border border-rose-500/30 text-xs sm:text-sm font-bold shadow-lg transition-all active:scale-[0.98] flex items-center justify-center space-x-2 cursor-pointer"
                    >
                        <span>🔴</span>
                        <span>Belum Paham</span>
                        <span class="hidden sm:inline text-[10px] text-rose-400/80 font-mono">[1]</span>
                    </button>

                    <!-- Tombol 2: Paham! (Lulus ke Box 1) -->
                    <button
                        type="button"
                        @click="handleUnderstood"
                        class="w-full py-3 sm:py-3.5 px-4 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white border border-emerald-400/40 text-xs sm:text-sm font-bold shadow-lg shadow-emerald-600/30 transition-all active:scale-[0.98] flex items-center justify-center space-x-2 cursor-pointer"
                    >
                        <span>🟢</span>
                        <span>Paham! Lanjut</span>
                        <span class="hidden sm:inline text-[10px] text-emerald-200 font-mono">[2]</span>
                    </button>
                </div>
            </div>

            <!-- 4. Layar Perayaan Selesai (Victory Screen) -->
            <div
                v-else-if="isCompleted"
                class="p-6 sm:p-8 rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950/50 to-slate-900 border border-indigo-500/30 shadow-2xl text-center space-y-6"
            >
                <!-- Trophy Icon -->
                <div class="relative w-20 h-20 mx-auto">
                    <div class="absolute inset-0 rounded-full bg-emerald-500/20 blur-xl"></div>
                    <div class="w-20 h-20 rounded-2xl bg-gradient-to-tr from-emerald-500 via-teal-500 to-indigo-500 p-0.5 shadow-xl relative z-10 flex items-center justify-center text-4xl">
                        🏆
                    </div>
                </div>

                <div class="space-y-1.5">
                    <h2 class="text-2xl sm:text-3xl font-black text-white tracking-tight">
                        Luar Biasa! Sesi Selesai 🎉
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-300 max-w-md mx-auto leading-relaxed">
                        Anda telah berhasil mempelajari <span class="text-emerald-400 font-bold">5 kata Oxford baru</span>. Kata-kata ini sekarang resmi masuk ke antrean <span class="text-indigo-300 font-bold">Leitner Box 1</span> untuk di-review besok!
                    </p>
                </div>

                <!-- Rewards Grid -->
                <div class="grid grid-cols-2 gap-3 max-w-sm mx-auto">
                    <div class="p-3.5 rounded-2xl bg-amber-500/10 border border-amber-500/20 text-center">
                        <div class="text-2xl font-black text-amber-400">+50 XP</div>
                        <div class="text-[11px] font-semibold text-amber-300">Poin Pengalaman</div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-orange-500/10 border border-orange-500/20 text-center">
                        <div class="text-2xl font-black text-orange-400">🔥 +1 Hari</div>
                        <div class="text-[11px] font-semibold text-orange-300">Streak Harian Aktif</div>
                    </div>
                </div>

                <!-- Ringkasan 5 Kata yang Dipelajari -->
                <div class="space-y-2 text-left bg-slate-950/60 p-4 rounded-2xl border border-slate-800">
                    <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">
                        Kosakata yang Baru Anda Kuasai:
                    </div>
                    <div class="divide-y divide-slate-800/80">
                        <div
                            v-for="word in completedWords"
                            :key="word.id"
                            class="py-2 flex items-center justify-between text-xs"
                        >
                            <div class="flex items-center space-x-2">
                                <span class="font-bold text-white text-sm">{{ word.headword }}</span>
                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-800 text-slate-400 font-semibold uppercase">
                                    {{ word.pos }}
                                </span>
                                <span class="text-slate-400 truncate max-w-[150px] sm:max-w-[220px]">
                                    — {{ word.meaning_id }}
                                </span>
                            </div>
                            <AudioButton :word="word.headword" size="sm" />
                        </div>
                    </div>
                </div>

                <!-- Tombol Navigasi Lanjutan -->
                <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                    <Link
                        :href="route('dashboard')"
                        class="w-full sm:w-auto px-6 py-3 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white font-bold text-xs sm:text-sm shadow-lg shadow-indigo-600/30 transition-all text-center"
                    >
                        Kembali ke Dashboard ➔
                    </Link>
                    <Link
                        :href="route('pokedex')"
                        class="w-full sm:w-auto px-6 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white font-semibold text-xs sm:text-sm transition-colors text-center"
                    >
                        Lihat di Pokédex
                    </Link>
                </div>
            </div>

            <!-- State Kosong jika tidak ada kata -->
            <div
                v-else
                class="p-8 rounded-3xl bg-slate-900/60 border border-slate-800 text-center space-y-4"
            >
                <div class="text-4xl">📚</div>
                <h3 class="text-lg font-bold text-white">Belum Ada Kata untuk Dipelajari</h3>
                <p class="text-xs text-slate-400 max-w-sm mx-auto">
                    Katalog kosakata sedang dipersiapkan atau Anda telah mempelajari seluruh kata yang tersedia saat ini!
                </p>
                <Link
                    :href="route('dashboard')"
                    class="inline-block px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-xs font-bold"
                >
                    Kembali ke Dashboard
                </Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
/* 3D CSS Perspective & Transform Setup */
.scene {
    perspective: 1200px;
}

.card-3d {
    transform-style: preserve-3d;
    transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);
}

.card-3d.is-flipped {
    transform: rotateY(180deg);
}

.card-face {
    backface-visibility: hidden;
    -webkit-backface-visibility: hidden;
}

.card-front {
    transform: rotateY(0deg);
}

.card-back {
    transform: rotateY(180deg);
}
</style>
