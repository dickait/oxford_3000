<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AudioButton from '@/Components/AudioButton.vue';
import LearnTargetModal from '@/Components/LearnTargetModal.vue';
import { Head, Link } from '@inertiajs/vue3';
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
    selectedTier: {
        type: String,
        default: 'mixed',
    },
    selectedPos: {
        type: String,
        default: 'all',
    },
});

const isTargetModalOpen = ref(false);

const tierInfo = computed(() => {
    switch (props.selectedTier) {
        case 'beginner':
            return { label: 'Beginner (A1-A2)', icon: '🌱', badge: 'text-emerald-400 border-emerald-500/30 bg-emerald-500/15' };
        case 'intermediate':
            return { label: 'Intermediate (B1-B2)', icon: '⚡', badge: 'text-purple-400 border-purple-500/30 bg-purple-500/15' };
        case 'advanced':
            return { label: 'Advanced (C1)', icon: '🔥', badge: 'text-rose-400 border-rose-500/30 bg-rose-500/15' };
        default:
            return { label: 'Adaptif (A1-C1)', icon: '✨', badge: 'text-indigo-400 border-indigo-500/30 bg-indigo-500/15' };
    }
});

const posInfo = computed(() => {
    switch (props.selectedPos) {
        case 'noun':
            return { label: 'Noun (Benda)', icon: '📦' };
        case 'verb':
            return { label: 'Verb (Kerja)', icon: '⚡' };
        case 'adjective':
        case 'adj':
            return { label: 'Adjective (Sifat)', icon: '🎨' };
        case 'adverb':
            return { label: 'Adverb (Keterangan)', icon: '🚀' };
        case 'other':
            return { label: 'Lainnya / Grammar', icon: '🧩' };
        default:
            return { label: 'Semua Tipe', icon: '✨' };
    }
});

const { playSpeech, playSequence, stopSpeech } = useSpeechVoice();

// Antrean kartu yang sedang dipelajari
const queue = ref([...props.words]);
const completedWords = ref([]);
const isFlipped = ref(false);
const isCompleted = ref(false);
const isSubmitting = ref(false);
const autoPlayAudio = ref(true);

// State Multi Kotak-Kotak Ejaan di Flip Card (Active Recall - Langkah 1)
const cardStep = ref('word'); // 'word' (Kuis Multi Kotak Ejaan) | 'sentence' (Praktik Kalimat)
const typedEnglish = ref('');
const typedIndoMeanings = ref([]);
const englishClueIndex = ref(0);
const indoClueIndices = ref([]);
const englishInputRef = ref(null);
const indonesianInputRefs = ref([]);
const activeField = ref('english'); // 'english' | 'indo_0' | 'indo_1' ...
const inputFeedbackState = ref({});
const feedbackState = ref(null); // null | 'correct' | 'wrong'
const isChecking = ref(false);

// State Praktik Kalimat (Langkah 2)
const typedSentence = ref('');
const sentenceInput = ref(null);
const isSentenceChecking = ref(false);
const sentenceFeedback = ref(null); // null | 'correct' | 'wrong'

const totalWords = computed(() => props.words.length);
const currentCard = computed(() => queue.value[0] || null);
const currentIndex = computed(() => {
    return Math.min(completedWords.value.length + 1, totalWords.value);
});
const progressPercent = computed(() => {
    if (totalWords.value === 0) return 100;
    return Math.round((completedWords.value.length / totalWords.value) * 100);
});

// Padanan arti bahasa Indonesia dipisahkan menjadi array bersih (menghilangkan keterangan konteks kurung misal "(posisi)")
const indonesianMeanings = computed(() => {
    if (!currentCard.value || !currentCard.value.meaning_id) return [];
    const raw = String(currentCard.value.meaning_id);
    const withoutParens = raw.replace(/\([^)]*\)/g, '');
    return withoutParens
        .split(/[,;/]/)
        .map(s => s.trim())
        .filter(Boolean);
});

const englishTargetWord = computed(() => {
    if (!currentCard.value) return '';
    return (currentCard.value.clean_word || currentCard.value.headword || '').trim();
});

// Dynamic sizing kotak huruf agar muat sempurna di layar mobile untuk kata panjang maupun pendek
const getSlotSizeClass = (targetWord) => {
    if (!targetWord) return 'w-8 h-10 text-sm rounded-lg';
    const cleanLetters = targetWord.replace(/[^a-zA-Z0-9]/g, '');
    const count = cleanLetters.length;
    if (count <= 4) {
        return 'w-9 h-11 sm:w-11 sm:h-13 text-sm sm:text-xl rounded-xl';
    } else if (count <= 7) {
        return 'w-7 h-9 sm:w-9 sm:h-11 text-xs sm:text-base rounded-lg';
    } else if (count <= 10) {
        return 'w-6 h-8 sm:w-7 sm:h-9 text-[11px] sm:text-sm rounded-md';
    } else {
        return 'w-5 h-7 sm:w-6 sm:h-8 text-[10px] sm:text-xs rounded-md';
    }
};

// Pilih posisi index huruf acak (random) sebagai clue untuk memperkuat daya ingat
const getRandomClueIndex = (word) => {
    if (!word) return 0;
    const clean = word.replace(/[^a-zA-Z0-9]/g, '');
    if (clean.length <= 1) return 0;
    return Math.floor(Math.random() * clean.length);
};

const initClueIndices = () => {
    englishClueIndex.value = getRandomClueIndex(englishTargetWord.value);
    indoClueIndices.value = indonesianMeanings.value.map(m => getRandomClueIndex(m));
};

// Generator barisan slot huruf interaktif dengan posisi clue acak
const generateSlotsForWord = (targetWord, typedValue, clueIndex = 0) => {
    if (!targetWord) return [];
    const word = targetWord.trim();
    const typedClean = (typedValue || '').replace(/[^a-zA-Z0-9]/g, '');
    let letterIdx = 0;

    return word.split('').map((char, index) => {
        const isLetterOrDigit = /[a-zA-Z0-9]/.test(char);
        const isSeparator = !isLetterOrDigit;

        if (isSeparator) {
            return {
                id: `sep-${index}`,
                isSeparator: true,
                char: char,
            };
        }

        const currentLetterIdx = letterIdx;
        letterIdx++;

        const typedChar = typedClean[currentLetterIdx] || '';
        const isFilled = Boolean(typedChar);
        const isCurrent = currentLetterIdx === typedClean.length;
        // Huruf petunjuk (clue): huruf di posisi clueIndex acak jika belum diketik
        const isClue = currentLetterIdx === clueIndex && !typedChar;

        return {
            id: `slot-${index}`,
            isSeparator: false,
            letterIndex: currentLetterIdx,
            char: char,
            typedChar: typedChar,
            isFilled: isFilled,
            isCurrent: isCurrent,
            isClue: isClue,
        };
    });
};

const englishSlots = computed(() => {
    return generateSlotsForWord(englishTargetWord.value, typedEnglish.value, englishClueIndex.value);
});

const getIndoSlots = (targetMeaning, idx) => {
    const typed = typedIndoMeanings.value[idx] || '';
    const clueIdx = indoClueIndices.value[idx] ?? 0;
    return generateSlotsForWord(targetMeaning, typed, clueIdx);
};

const setIndoInputRef = (el, idx) => {
    if (el) {
        indonesianInputRefs.value[idx] = el;
    }
};

const handleCardClick = () => {
    if (!isFlipped.value) {
        toggleFlip();
    }
};

const focusInitialInput = () => {
    nextTick(() => {
        activeField.value = 'english';
        englishInputRef.value?.focus();
    });
};

// Penanganan pengetikan cerdas jika pengguna melompati huruf clue yang sudah ditampilkan
const handleSmartClueInput = (val, targetWord, clueIndex) => {
    if (!targetWord || !val || clueIndex === null || clueIndex === undefined) return val;
    const cleanWord = targetWord.replace(/[^a-zA-Z0-9]/g, '');
    const cleanVal = val.replace(/[^a-zA-Z0-9]/g, '');

    // Jika clue di index 0 dan pengguna langsung mengetik huruf index 1
    if (clueIndex === 0 && cleanVal.length === 1) {
        const firstChar = cleanWord[0] || '';
        const secondChar = cleanWord[1] || '';
        if (firstChar && secondChar && cleanVal.toLowerCase() === secondChar.toLowerCase()) {
            return firstChar + cleanVal;
        }
    }

    // Jika clue di posisi clueIndex > 0 dan pengguna melompati huruf clue dengan mengetik huruf berikutnya
    if (clueIndex > 0 && cleanVal.length === clueIndex + 1) {
        const clueChar = cleanWord[clueIndex];
        const nextChar = cleanWord[clueIndex + 1];
        const typedAtCluePos = cleanVal[clueIndex];
        if (nextChar && clueChar && typedAtCluePos.toLowerCase() === nextChar.toLowerCase()) {
            const prefix = cleanVal.slice(0, clueIndex);
            return prefix + clueChar + typedAtCluePos;
        }
    }

    return cleanVal;
};

const onEnglishInput = () => {
    if (!currentCard.value) return;
    const targetWord = englishTargetWord.value;
    typedEnglish.value = handleSmartClueInput(typedEnglish.value, targetWord, englishClueIndex.value);

    const cleanWord = targetWord.replace(/[^a-zA-Z0-9]/g, '');
    const typedClean = typedEnglish.value.replace(/[^a-zA-Z0-9]/g, '');

    // Auto-advance ke input arti bahasa Indonesia pertama
    if (typedClean.length >= cleanWord.length) {
        if (indonesianInputRefs.value[0]) {
            activeField.value = 'indo_0';
            indonesianInputRefs.value[0].focus();
        }
    }
};

const onIndoInput = (idx) => {
    if (!indonesianMeanings.value[idx]) return;
    const targetWord = indonesianMeanings.value[idx];
    typedIndoMeanings.value[idx] = handleSmartClueInput(
        typedIndoMeanings.value[idx] || '',
        targetWord,
        indoClueIndices.value[idx] ?? 0
    );

    const cleanWord = targetWord.replace(/[^a-zA-Z0-9]/g, '');
    const typedClean = (typedIndoMeanings.value[idx] || '').replace(/[^a-zA-Z0-9]/g, '');

    // Auto-advance ke input arti berikutnya atau submit jika baris terakhir
    if (typedClean.length >= cleanWord.length) {
        const nextIdx = idx + 1;
        if (indonesianInputRefs.value[nextIdx]) {
            activeField.value = `indo_${nextIdx}`;
            indonesianInputRefs.value[nextIdx].focus();
        } else {
            // Jika seluruh baris sudah terisi lengkap, auto-check
            if (isFormComplete.value && !isChecking.value && feedbackState.value === null) {
                setTimeout(() => {
                    checkAnswer();
                }, 220);
            }
        }
    }
};

const focusNextIndoOrCheck = (idx) => {
    const nextIdx = idx + 1;
    if (indonesianInputRefs.value[nextIdx]) {
        activeField.value = `indo_${nextIdx}`;
        indonesianInputRefs.value[nextIdx].focus();
    } else {
        checkAnswer();
    }
};

const isFormComplete = computed(() => {
    const cleanEnglish = englishTargetWord.value.replace(/[^a-zA-Z0-9]/g, '');
    const cleanTypedEng = typedEnglish.value.replace(/[^a-zA-Z0-9]/g, '');
    if (!cleanTypedEng || cleanTypedEng.length < Math.max(1, cleanEnglish.length - 1)) return false;

    if (typedIndoMeanings.value.length !== indonesianMeanings.value.length) return false;
    return indonesianMeanings.value.every((targetIndo, idx) => {
        const cleanTarget = targetIndo.replace(/[^a-zA-Z0-9]/g, '');
        const cleanTyped = (typedIndoMeanings.value[idx] || '').replace(/[^a-zA-Z0-9]/g, '');
        return cleanTyped.length >= Math.max(1, cleanTarget.length - 1);
    });
});

watch(currentCard, () => {
    initClueIndices();
    typedEnglish.value = '';
    typedIndoMeanings.value = indonesianMeanings.value.map(() => '');
    inputFeedbackState.value = {};
    activeField.value = 'english';
}, { immediate: true });

// Contoh kalimat dengan kata target disamarkan (masked) agar tidak membocorkan ejaan
const maskedExample = computed(() => {
    if (!currentCard.value || !currentCard.value.example_en) return '';
    const word = currentCard.value.clean_word || currentCard.value.headword;
    if (!word) return currentCard.value.example_en;
    try {
        const regex = new RegExp(`\\b${word}\\b`, 'gi');
        return currentCard.value.example_en.replace(regex, '______');
    } catch (e) {
        return currentCard.value.example_en;
    }
});

// Terjemahan kalimat contoh: saring placeholder dummy & samarkan jika mengandung kata
const cleanExampleId = computed(() => {
    if (!currentCard.value || !currentCard.value.example_id) return '';
    const text = currentCard.value.example_id;
    if (text.toLowerCase().includes('contoh kalimat untuk')) {
        return '';
    }
    const word = currentCard.value.clean_word || currentCard.value.headword;
    if (word) {
        try {
            const regex = new RegExp(`\\b${word}\\b`, 'gi');
            return text.replace(regex, '______');
        } catch (e) {
            return text;
        }
    }
    return text;
});

// Terjemahan kalimat contoh untuk sisi depan (tanpa disamarkan / unmasked)
const frontExampleId = computed(() => {
    if (!currentCard.value || !currentCard.value.example_id) return '';
    const text = currentCard.value.example_id;
    if (text.toLowerCase().includes('contoh kalimat untuk')) {
        return '';
    }
    return text;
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
        case 'C1':
            return {
                badge: 'bg-rose-500/20 text-rose-300 border-rose-500/40',
                glow: 'from-rose-600/20 via-slate-900 to-slate-950',
                border: 'border-rose-500/30',
                text: 'text-rose-400',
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

// Reset seluruh state input kartu
const resetCardState = () => {
    initClueIndices();
    cardStep.value = 'word';
    typedEnglish.value = '';
    typedIndoMeanings.value = indonesianMeanings.value.map(() => '');
    typedSentence.value = '';
    feedbackState.value = null;
    sentenceFeedback.value = null;
    inputFeedbackState.value = {};
    activeField.value = 'english';
    isChecking.value = false;
    isSentenceChecking.value = false;
};

// State pemutaran sekuens audio kartu depan
const isFrontAudioPlaying = ref(false);

// Penyesuaian singkatan jenis kata (pos) agar diucapkan lengkap dalam bahasa Inggris
const expandPos = (pos) => {
    if (!pos) return '';
    const clean = pos.trim().toLowerCase();
    const map = {
        'n.': 'noun',
        'v.': 'verb',
        'adj.': 'adjective',
        'adv.': 'adverb',
        'prep.': 'preposition',
        'conj.': 'conjunction',
        'pron.': 'pronoun',
    };
    return map[clean] || pos;
};

// Urutan audio kartu depan: 1. Kata -> 2. Part of Speech -> 3. Contoh Kalimat
const getFrontCardAudioSequence = (card) => {
    if (!card) return [];
    const seq = [];
    if (card.headword) seq.push(card.headword);
    if (card.pos) seq.push(expandPos(card.pos));
    if (card.example_en) seq.push(card.example_en);
    return seq;
};

// Mainkan urutan audio kartu depan secara sekuensial (1 per 1)
const playFrontCardSequence = (card) => {
    if (!card) return;
    const seq = getFrontCardAudioSequence(card);
    if (!seq.length) return;

    isFrontAudioPlaying.value = true;
    playSequence(seq, 120, () => {
        isFrontAudioPlaying.value = false;
    });
};

// Hentikan sekuens audio kartu depan
const stopFrontCardAudio = () => {
    isFrontAudioPlaying.value = false;
    stopSpeech();
};

// Toggle pemutaran audio kartu depan (play / stop)
const toggleFrontCardAudio = () => {
    if (isFrontAudioPlaying.value) {
        stopFrontCardAudio();
    } else if (currentCard.value) {
        playFrontCardSequence(currentCard.value);
    }
};

// Pemutar suara mandiri untuk satu kalimat saja
const playSingleSentence = (sentence) => {
    if (!sentence) return;
    stopFrontCardAudio();
    playSpeech(sentence);
};

// Pembalikan kartu (Otomatis hentikan audio depan saat kartu dibalik)
const toggleFlip = () => {
    if (isChecking.value || isSentenceChecking.value) return;
    isFlipped.value = !isFlipped.value;
    if (isFlipped.value) {
        stopFrontCardAudio();
        resetCardState();
        focusInitialInput();
    }
};

// Selesaikan kartu saat ini dan lanjutkan ke kartu berikutnya
const advanceToNextCard = () => {
    const card = queue.value.shift();
    if (!completedWords.value.some(w => w.id === card.id)) {
        completedWords.value.push(card);
    }
    stopFrontCardAudio();
    resetCardState();
    isFlipped.value = false;

    if (queue.value.length === 0) {
        finishSession();
    } else if (autoPlayAudio.value && queue.value[0]) {
        setTimeout(() => {
            if (queue.value[0]) {
                playFrontCardSequence(queue.value[0]);
            }
        }, 100);
    }
};

const normalizeWord = (str) => {
    if (!str) return '';
    return str
        .toLowerCase()
        .replace(/[^a-z0-9]/gi, '')
        .trim();
};

const isWordMatch = (typed, target, clueIndex = null) => {
    const cleanTyped = normalizeWord(typed);
    const cleanTarget = normalizeWord(target);

    if (!cleanTyped || !cleanTarget) return false;
    if (cleanTyped === cleanTarget) return true;

    // Toleransi jika pengguna melompati huruf clue di posisi clueIndex
    if (clueIndex !== null && clueIndex >= 0 && clueIndex < cleanTarget.length) {
        const withClue = cleanTyped.slice(0, clueIndex) + cleanTarget[clueIndex] + cleanTyped.slice(clueIndex);
        if (withClue === cleanTarget) return true;
    }
    return false;
};

// Verifikasi Jawaban Kotak Ejaan Kata (Langkah 1: Inggris & Indonesia)
const checkAnswer = () => {
    if (!currentCard.value || feedbackState.value !== null || isChecking.value) return;

    isChecking.value = true;
    const targetEnglish = englishTargetWord.value;
    const isEnglishCorrect = isWordMatch(typedEnglish.value, targetEnglish, englishClueIndex.value);

    const indoResults = indonesianMeanings.value.map((targetIndo, idx) => {
        const typed = typedIndoMeanings.value[idx] || '';
        return isWordMatch(typed, targetIndo, indoClueIndices.value[idx] ?? 0);
    });

    const isAllIndoCorrect = indoResults.every(Boolean);
    const isAllCorrect = isEnglishCorrect && isAllIndoCorrect;

    // Set feedback visual per input field
    const feedbackMap = {
        english: isEnglishCorrect ? 'correct' : 'wrong',
    };
    indoResults.forEach((res, idx) => {
        feedbackMap[`indo_${idx}`] = res ? 'correct' : 'wrong';
    });
    inputFeedbackState.value = feedbackMap;

    if (isAllCorrect) {
        // ================= JAWABAN SELURUH INPUT BENAR! =================
        feedbackState.value = 'correct';
        playSpeech(currentCard.value.headword); // Putar suara apresiasi pelafalan kata

        const hasSentence = Boolean(currentCard.value.example_en && currentCard.value.example_en.trim());

        setTimeout(() => {
            if (hasSentence) {
                // Transisi ke Langkah 2: Praktik Kalimat
                cardStep.value = 'sentence';
                feedbackState.value = null;
                inputFeedbackState.value = {};
                isChecking.value = false;

                setTimeout(() => {
                    if (currentCard.value?.example_en) {
                        playSpeech(currentCard.value.example_en);
                    }
                }, 200);

                nextTick(() => {
                    sentenceInput.value?.focus();
                });
            } else {
                advanceToNextCard();
            }
        }, 800);
    } else {
        // ================= JAWABAN SALAH / BELUM LENGKAP =================
        feedbackState.value = 'wrong';

        setTimeout(() => {
            const card = queue.value.shift();
            queue.value.push(card); // Selipkan kembali ke antrean akhir sesi
            stopFrontCardAudio();
            resetCardState();
            isFlipped.value = false;

            if (autoPlayAudio.value && queue.value[0]) {
                setTimeout(() => {
                    if (queue.value[0]) {
                        playFrontCardSequence(queue.value[0]);
                    }
                }, 100);
            }
        }, 1800);
    }
};

// Normalisasi kalimat: abaikan tanda baca, huruf besar/kecil, dan spasi berlebih
const normalizeSentence = (str) => {
    if (!str) return '';
    return str
        .toLowerCase()
        .replace(/[^a-z0-9\s]/gi, '')
        .replace(/\s+/g, ' ')
        .trim();
};

// Verifikasi Pengetikan Kalimat Ulang (Langkah 2)
const checkSentenceAnswer = () => {
    if (isSentenceChecking.value || !currentCard.value) return;

    const expected = normalizeSentence(currentCard.value.example_en);
    const actual = normalizeSentence(typedSentence.value);

    if (!actual) return;

    isSentenceChecking.value = true;

    if (actual === expected) {
        // ================= JAWABAN KALIMAT BENAR! =================
        sentenceFeedback.value = 'correct';
        setTimeout(() => {
            advanceToNextCard();
        }, 750);
    } else {
        // ================= JAWABAN KALIMAT SALAH! =================
        sentenceFeedback.value = 'wrong';
        setTimeout(() => {
            sentenceFeedback.value = null;
            isSentenceChecking.value = false;
            nextTick(() => {
                sentenceInput.value?.focus();
            });
        }, 1400);
    }
};

// Lewati pengetikan kalimat dan langsung lanjut
const skipSentence = () => {
    if (isSentenceChecking.value) return;
    advanceToNextCard();
};

// Opsi Menyerah / Lupa: Tampilkan jawaban, tandai salah & selipkan kembali ke antrean
const handleGiveUp = () => {
    if (!currentCard.value || feedbackState.value !== null || isChecking.value) return;
    isChecking.value = true;
    feedbackState.value = 'wrong';

    setTimeout(() => {
        const card = queue.value.shift();
        queue.value.push(card);
        stopFrontCardAudio();
        resetCardState();
        isFlipped.value = false;

        if (autoPlayAudio.value && queue.value[0]) {
            setTimeout(() => {
                if (queue.value[0]) {
                    playFrontCardSequence(queue.value[0]);
                }
            }, 100);
        }
    }, 1600);
};

// Submit hasil sesi belajar ke backend
const finishSession = async () => {
    stopFrontCardAudio();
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

    // Abaikan shortcut jika pengguna sedang aktif mengetik di input / textarea
    const activeTag = document.activeElement?.tagName;
    if (activeTag === 'INPUT' || activeTag === 'TEXTAREA') {
        return;
    }

    if (!isFlipped.value) {
        if (e.key === ' ' || e.code === 'Space' || e.key === 'Spacebar' || e.key === 'Enter' || e.code === 'Enter') {
            e.preventDefault();
            toggleFlip();
        }
    } else {
        if (e.key === 'Escape') {
            e.preventDefault();
            toggleFlip();
        }
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
    if (autoPlayAudio.value && currentCard.value) {
        playFrontCardSequence(currentCard.value);
    }
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown);
    stopFrontCardAudio();
});
</script>

<template>
    <Head title="Pelajari Kata Baru">
        <meta head-key="description" name="description" content="Kuasai kosakata bahasa Inggris baru dengan flashcard interaktif Spaced Repetition (SRS), contoh kalimat kontekstual, dan audio pengucapan asli." />
        <meta head-key="og:title" property="og:title" content="Pelajari Kata Baru — VOCAB" />
        <meta head-key="og:description" property="og:description" content="Kuasai kosakata bahasa Inggris baru dengan flashcard interaktif Spaced Repetition (SRS), contoh kalimat kontekstual, dan audio pengucapan asli." />
    </Head>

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
                    class="scene w-full min-h-[430px] sm:min-h-[460px] select-none"
                >
                    <div
                        :class="[
                            'card-3d w-full h-full min-h-[430px] sm:min-h-[460px] relative rounded-3xl shadow-2xl transition-transform duration-500',
                            isFlipped ? 'is-flipped' : 'cursor-pointer'
                        ]"
                        @click="handleCardClick"
                    >
                        <!-- ================= SISI DEPAN (FRONT CARD) ================= -->
                        <div
                            :class="[
                                'card-face card-front absolute inset-0 rounded-3xl p-5 sm:p-7 flex flex-col justify-between border bg-gradient-to-br',
                                isFlipped ? 'pointer-events-none z-0' : 'pointer-events-auto z-10 cursor-pointer',
                                getCefrTheme(currentCard.cefr).glow,
                                getCefrTheme(currentCard.cefr).border
                            ]"
                            @click="handleCardClick"
                        >
                            <!-- Top Header: Brand Tag & Selected Difficulty Tier + POS with Modal Button -->
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full bg-slate-900/60 border border-slate-800 text-[11px] font-semibold text-slate-400">
                                    <span>📚</span>
                                    <span>Oxford 3000/5000</span>
                                </span>

                                <button
                                    type="button"
                                    @click.stop="isTargetModalOpen = true"
                                    class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full border text-[11px] font-bold shadow-sm hover:scale-105 active:scale-95 transition-all cursor-pointer"
                                    :class="tierInfo.badge"
                                    title="Klik untuk mengubah level atau tipe kata"
                                >
                                    <span>{{ tierInfo.icon }}</span>
                                    <span>{{ tierInfo.label }}</span>
                                    <span v-if="selectedPos !== 'all'" class="text-slate-300 font-normal">
                                        • {{ posInfo.icon }} {{ posInfo.label }}
                                    </span>
                                    <span class="text-[10px] opacity-75">⚙️</span>
                                </button>
                            </div>

                            <!-- Center: Headword, Arti, Definisi, Badges & Contoh Kalimat -->
                            <div class="text-center space-y-3 sm:space-y-3.5 my-auto py-1">
                                <!-- Kata Utama & IPA Phonetic / Pelafalan -->
                                <div class="space-y-1">
                                    <h2 class="text-3xl sm:text-4xl font-black text-white tracking-tight drop-shadow-md">
                                        {{ currentCard.headword }}
                                    </h2>
                                    <div v-if="currentCard.ipa" class="flex items-center justify-center pt-0.5">
                                        <span class="px-2.5 py-0.5 rounded-lg bg-indigo-950/70 border border-indigo-500/30 text-indigo-300 font-mono text-xs sm:text-sm shadow-sm tracking-wide">
                                            {{ currentCard.ipa }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Arti & Definisi di Bawah Kata -->
                                <div class="space-y-1">
                                    <div v-if="currentCard.meaning_id" class="text-base sm:text-lg font-bold text-emerald-400 tracking-wide">
                                        {{ currentCard.meaning_id }}
                                    </div>
                                    <p v-if="currentCard.definition_id" class="text-xs sm:text-sm text-slate-300/85 max-w-md mx-auto leading-relaxed px-2">
                                        {{ currentCard.definition_id }}
                                    </p>
                                    <p v-if="currentCard.clarification" class="text-[11px] text-slate-400 italic">
                                        ({{ currentCard.clarification }})
                                    </p>
                                </div>

                                <!-- Badges CEFR, PoS, dan Audio Tepat di Bawah Kata/Definisi -->
                                <div class="flex items-center justify-center space-x-2 pt-0.5">
                                    <span
                                        :class="[
                                            'px-3 py-1 rounded-full text-xs font-extrabold border uppercase tracking-wider shadow-sm',
                                            getCefrTheme(currentCard.cefr).badge
                                        ]"
                                    >
                                        {{ currentCard.cefr }}
                                    </span>
                                    <span class="px-3 py-1 rounded-full bg-slate-800/90 border border-slate-700/80 text-slate-200 text-xs font-semibold capitalize shadow-sm">
                                        {{ currentCard.pos }}
                                    </span>
                                    <div @click.stop class="inline-flex">
                                        <AudioButton
                                            :sequence="getFrontCardAudioSequence(currentCard)"
                                            :active="isFrontAudioPlaying"
                                            size="md"
                                            title="Dengarkan urutan kata, jenis kata, dan contoh kalimat"
                                            @toggle="toggleFrontCardAudio"
                                        />
                                    </div>
                                </div>

                                <!-- Contoh Penggunaan pada Kalimat di Bawah Badge -->
                                <div
                                    v-if="currentCard.example_en"
                                    class="p-3 rounded-2xl bg-slate-950/70 border border-slate-800/80 text-left space-y-1 max-w-md mx-auto shadow-inner"
                                >
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-400 flex items-center gap-1">
                                            <span>📖</span>
                                            <span>Contoh Kalimat</span>
                                        </span>
                                        <button
                                            type="button"
                                            @click.stop="playSingleSentence(currentCard.example_en)"
                                            class="px-2 py-0.5 rounded-md bg-indigo-600/20 hover:bg-indigo-600/40 text-indigo-300 border border-indigo-500/30 text-[10px] font-semibold flex items-center gap-1 transition-all cursor-pointer"
                                            title="Dengarkan audio kalimat"
                                        >
                                            <span>🔊</span>
                                            <span>Audio</span>
                                        </button>
                                    </div>
                                    <p class="text-xs sm:text-sm text-indigo-100/90 italic font-medium leading-relaxed font-sans">
                                        "{{ currentCard.example_en }}"
                                    </p>
                                    <p v-if="frontExampleId" class="text-[11px] text-slate-400 leading-snug">
                                        {{ frontExampleId }}
                                    </p>
                                </div>
                            </div>

                            <!-- Bottom Prompt -->
                            <div class="text-center pt-3 border-t border-slate-800/80 flex items-center justify-center space-x-1.5 text-xs text-slate-400">
                                <span>👆</span>
                                <span>Ketuk kartu untuk menguji ingatan Anda</span>
                                <span class="hidden sm:inline text-slate-500 font-mono">[Spasi]</span>
                            </div>
                        </div>

                        <!-- ================= SISI BELAKANG (BACK CARD: 2-STEP RECALL) ================= -->
                        <div
                            :class="[
                                'card-face card-back absolute inset-0 rounded-3xl p-5 sm:p-7 flex flex-col justify-between border bg-slate-900/95 overflow-y-auto',
                                isFlipped ? 'pointer-events-auto z-10' : 'pointer-events-none z-0',
                                (feedbackState === 'correct' || sentenceFeedback === 'correct')
                                    ? 'border-emerald-500 ring-2 ring-emerald-500/50'
                                    : (feedbackState === 'wrong' || sentenceFeedback === 'wrong')
                                    ? 'border-rose-500 ring-2 ring-rose-500/50'
                                    : getCefrTheme(currentCard.cefr).border
                            ]"
                        >
                            <!-- ================= LANGKAH 1: KUIS KATA & ARTI (DUAL KOTAK-KOTAK HURUF) ================= -->
                            <template v-if="cardStep === 'word'">
                                <!-- Top: Langkah 1 & Badges CEFR/PoS -->
                                <div class="flex items-center justify-between border-b border-slate-800 pb-2">
                                    <div class="flex items-center gap-1.5 sm:space-x-2 flex-wrap">
                                        <span class="px-2.5 py-0.5 rounded-full bg-indigo-500/20 border border-indigo-500/30 text-indigo-300 text-xs font-bold uppercase tracking-wide">
                                            🎯 Langkah 1: Tebak Ejaan & Arti
                                        </span>
                                        <span
                                            :class="[
                                                'px-2.5 py-0.5 rounded-full text-xs font-extrabold border uppercase tracking-wider shadow-sm',
                                                getCefrTheme(currentCard.cefr).badge
                                            ]"
                                        >
                                            {{ currentCard.cefr }}
                                        </span>
                                        <span class="px-2.5 py-0.5 rounded-full bg-slate-800/90 border border-slate-700/80 text-slate-200 text-xs font-semibold capitalize shadow-sm">
                                            {{ currentCard.pos }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Center: Multi Kotak Huruf Area -->
                                <div class="space-y-3.5 my-auto py-1 w-full">
                                    <!-- Clue Konteks: Definisi Kosakata (Ukuran Font Lebih Jelas & Nyaman) -->
                                    <div v-if="currentCard.definition_id" class="p-3 sm:p-3.5 rounded-2xl bg-slate-950/85 border border-slate-800/90 text-center shadow-inner">
                                        <p class="text-xs sm:text-sm text-slate-200 leading-relaxed font-medium">
                                            💡 <span class="italic">{{ currentCard.definition_id }}</span>
                                        </p>
                                    </div>

                                    <!-- 1. Baris Kotak Kata Bahasa Inggris -->
                                    <div class="space-y-1 w-full" @click.stop="englishInputRef?.focus()">
                                        <div class="flex items-center justify-between text-[11px]">
                                            <span class="font-bold text-indigo-300 flex items-center gap-1">
                                                <span>🇬🇧</span>
                                                <span>Kata Bahasa Inggris</span>
                                            </span>
                                        </div>

                                        <div class="relative w-full py-1 flex flex-col items-center select-none cursor-pointer">
                                            <input
                                                ref="englishInputRef"
                                                v-model="typedEnglish"
                                                type="text"
                                                autocapitalize="off"
                                                autocorrect="off"
                                                spellcheck="false"
                                                autocomplete="off"
                                                :disabled="isChecking || feedbackState !== null"
                                                :maxlength="englishTargetWord.length + 10"
                                                class="absolute inset-0 w-full h-full opacity-0 z-20 cursor-pointer"
                                                @keydown.enter.prevent="indonesianInputRefs[0]?.focus() || checkAnswer()"
                                                @input="onEnglishInput"
                                                @focus="activeField = 'english'"
                                            />

                                            <div class="flex flex-wrap items-center justify-center gap-1 sm:gap-1.5 max-w-full z-10 pointer-events-none">
                                                <template v-for="slot in englishSlots" :key="slot.id">
                                                    <div
                                                        v-if="slot.isSeparator"
                                                        class="flex items-center justify-center px-0.5 text-slate-400 font-bold text-xs sm:text-sm"
                                                    >
                                                        <span v-if="slot.char === ' '" class="w-1.5 sm:w-2 inline-block"></span>
                                                        <span v-else>{{ slot.char }}</span>
                                                    </div>
                                                    <div
                                                        v-else
                                                        :class="[
                                                            getSlotSizeClass(englishTargetWord),
                                                            'flex items-center justify-center font-mono font-black border transition-all duration-150 relative',
                                                            inputFeedbackState['english'] === 'correct'
                                                                ? 'bg-emerald-500/25 border-emerald-400 text-emerald-300 shadow-[0_0_12px_rgba(52,211,153,0.35)] scale-105'
                                                                : inputFeedbackState['english'] === 'wrong'
                                                                ? 'bg-rose-500/25 border-rose-500 text-rose-300 animate-shake shadow-[0_0_12px_rgba(244,63,94,0.35)]'
                                                                : slot.isFilled
                                                                ? 'bg-indigo-950/70 border-indigo-400 text-white shadow-md ring-1 ring-indigo-500/30'
                                                                : (slot.isCurrent && activeField === 'english')
                                                                ? 'bg-slate-900 border-indigo-400 text-indigo-200 ring-2 ring-indigo-400/50 scale-105 shadow-md'
                                                                : slot.isClue
                                                                ? 'bg-indigo-950/40 border-indigo-500/40 text-indigo-300 ring-1 ring-indigo-500/20'
                                                                : 'bg-slate-950/80 border-slate-700/80 text-slate-500'
                                                        ]"
                                                    >
                                                        <span v-if="slot.isFilled" class="uppercase">{{ slot.typedChar }}</span>
                                                        <span v-else-if="slot.isClue" class="uppercase text-indigo-400/70 font-extrabold">{{ slot.char }}</span>
                                                        <span v-else-if="slot.isCurrent && activeField === 'english'" class="w-1.5 sm:w-2 h-0.5 bg-indigo-400 animate-pulse rounded-full"></span>
                                                        <span v-else class="text-slate-600 font-normal">_</span>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 2+. Baris Kotak Arti Bahasa Indonesia (Dinamis per arti) -->
                                    <div
                                        v-for="(targetMeaning, idx) in indonesianMeanings"
                                        :key="`indo-${idx}`"
                                        class="space-y-1 w-full"
                                        @click.stop="indonesianInputRefs[idx]?.focus()"
                                    >
                                        <div class="flex items-center justify-between text-[11px]">
                                            <span class="font-bold text-emerald-400 flex items-center gap-1">
                                                <span>🇮🇩</span>
                                                <span>Arti {{ indonesianMeanings.length > 1 ? (idx + 1) : 'Indonesia' }}</span>
                                            </span>
                                        </div>

                                        <div class="relative w-full py-1 flex flex-col items-center select-none cursor-pointer">
                                            <input
                                                :ref="el => setIndoInputRef(el, idx)"
                                                v-model="typedIndoMeanings[idx]"
                                                type="text"
                                                autocapitalize="off"
                                                autocorrect="off"
                                                spellcheck="false"
                                                autocomplete="off"
                                                :disabled="isChecking || feedbackState !== null"
                                                :maxlength="targetMeaning.length + 10"
                                                class="absolute inset-0 w-full h-full opacity-0 z-20 cursor-pointer"
                                                @keydown.enter.prevent="focusNextIndoOrCheck(idx)"
                                                @input="onIndoInput(idx)"
                                                @focus="activeField = `indo_${idx}`"
                                            />

                                            <div class="flex flex-wrap items-center justify-center gap-1 sm:gap-1.5 max-w-full z-10 pointer-events-none">
                                                <template v-for="slot in getIndoSlots(targetMeaning, idx)" :key="slot.id">
                                                    <div
                                                        v-if="slot.isSeparator"
                                                        class="flex items-center justify-center px-0.5 text-slate-400 font-bold text-xs sm:text-sm"
                                                    >
                                                        <span v-if="slot.char === ' '" class="w-1.5 sm:w-2 inline-block"></span>
                                                        <span v-else>{{ slot.char }}</span>
                                                    </div>
                                                    <div
                                                        v-else
                                                        :class="[
                                                            getSlotSizeClass(targetMeaning),
                                                            'flex items-center justify-center font-mono font-black border transition-all duration-150 relative',
                                                            inputFeedbackState[`indo_${idx}`] === 'correct'
                                                                ? 'bg-emerald-500/25 border-emerald-400 text-emerald-300 shadow-[0_0_12px_rgba(52,211,153,0.35)] scale-105'
                                                                : inputFeedbackState[`indo_${idx}`] === 'wrong'
                                                                ? 'bg-rose-500/25 border-rose-500 text-rose-300 animate-shake shadow-[0_0_12px_rgba(244,63,94,0.35)]'
                                                                : slot.isFilled
                                                                ? 'bg-emerald-950/70 border-emerald-400 text-white shadow-md ring-1 ring-emerald-500/30'
                                                                : (slot.isCurrent && activeField === `indo_${idx}`)
                                                                ? 'bg-slate-900 border-emerald-400 text-emerald-200 ring-2 ring-emerald-400/50 scale-105 shadow-md'
                                                                : slot.isClue
                                                                ? 'bg-emerald-950/40 border-emerald-500/40 text-emerald-300 ring-1 ring-emerald-500/20'
                                                                : 'bg-slate-950/80 border-slate-700/80 text-slate-500'
                                                        ]"
                                                    >
                                                        <span v-if="slot.isFilled" class="uppercase">{{ slot.typedChar }}</span>
                                                        <span v-else-if="slot.isClue" class="uppercase text-emerald-400/70 font-extrabold">{{ slot.char }}</span>
                                                        <span v-else-if="slot.isCurrent && activeField === `indo_${idx}`" class="w-1.5 sm:w-2 h-0.5 bg-emerald-400 animate-pulse rounded-full"></span>
                                                        <span v-else class="text-slate-600 font-normal">_</span>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Feedback Pesan Jika Benar / Salah -->
                                    <div v-if="feedbackState === 'correct'" class="text-center text-xs font-bold text-emerald-400 animate-fade-in py-0.5">
                                        🎉 Benar sekali! Membuka kalimat contoh...
                                    </div>
                                    <div v-else-if="feedbackState === 'wrong'" class="text-center text-xs font-bold text-rose-400 animate-fade-in space-y-1 py-1">
                                        <div>Belum tepat! Jawaban yang benar adalah:</div>
                                        <div class="flex items-center justify-center gap-1.5 flex-wrap text-xs font-black font-mono">
                                            <span class="px-2 py-0.5 rounded-md bg-slate-800 text-indigo-300 border border-indigo-500/30 uppercase">
                                                {{ currentCard.headword }}
                                            </span>
                                            <span class="text-slate-500">=</span>
                                            <span class="px-2 py-0.5 rounded-md bg-slate-800 text-emerald-300 border border-emerald-500/30 uppercase">
                                                {{ currentCard.meaning_id }}
                                            </span>
                                        </div>
                                        <div class="text-[10px] text-slate-400 font-normal">
                                            (Akan diselipkan kembali ke antrean akhir sesi)
                                        </div>
                                    </div>
                                </div>

                                <!-- Bottom Prompt & Tombol Balik Depan -->
                                <div class="pt-2 border-t border-slate-800/80 flex items-center justify-between text-[11px] text-slate-400" @click.stop>
                                    <button
                                        type="button"
                                        @click="toggleFlip"
                                        class="hover:text-slate-200 text-slate-400 flex items-center space-x-1 cursor-pointer"
                                    >
                                        <span>←</span>
                                        <span>Lihat Kata Depan</span>
                                    </button>
                                    <button
                                        type="button"
                                        @click="handleGiveUp"
                                        :disabled="isChecking"
                                        class="text-rose-400 hover:text-rose-300 text-xs font-semibold cursor-pointer disabled:opacity-50"
                                    >
                                        Lupa / Menyerah ❓
                                    </button>
                                </div>
                            </template>

                            <!-- ================= LANGKAH 2: PRAKTIK KALIMAT (SENTENCE ECHO) ================= -->
                            <template v-else-if="cardStep === 'sentence'">
                                <!-- Top: Ringkasan Kata Berhasil Ditaklukkan -->
                                <div class="flex items-center justify-between border-b border-slate-800 pb-2.5">
                                    <div class="flex items-center space-x-2">
                                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 border border-emerald-500/30 text-emerald-300 text-xs font-bold uppercase tracking-wide flex items-center gap-1">
                                            <span>✓</span>
                                            <span>{{ currentCard.headword }}</span>
                                        </span>
                                        <span
                                            :class="[
                                                'px-2.5 py-0.5 rounded-full text-xs font-extrabold border uppercase tracking-wider shadow-sm',
                                                getCefrTheme(currentCard.cefr).badge
                                            ]"
                                        >
                                            {{ currentCard.cefr }}
                                        </span>
                                        <span class="px-2.5 py-0.5 rounded-full bg-slate-800/90 border border-slate-700/80 text-slate-200 text-xs font-semibold capitalize shadow-sm">
                                            {{ currentCard.pos }}
                                        </span>
                                    </div>

                                    <!-- Tombol Audio Kalimat Replay -->
                                    <button
                                        type="button"
                                        @click="playSpeech(currentCard.example_en)"
                                        class="px-2.5 py-0.5 rounded-md bg-indigo-600/30 hover:bg-indigo-600/50 border border-indigo-500/40 text-indigo-200 text-xs font-semibold flex items-center gap-1 transition-all cursor-pointer"
                                        title="Dengarkan kembali audio kalimat"
                                    >
                                        <span>🔊</span>
                                        <span>Putar Audio</span>
                                    </button>
                                </div>

                                <!-- Center: Kalimat Contoh & Form Input Pengetikan Kalimat -->
                                <div class="space-y-3.5 my-auto py-1 animate-fade-in" @click.stop>
                                    <!-- Kotak Kalimat Contoh Bahasa Inggris & Terjemahan -->
                                    <div class="p-3 rounded-2xl bg-slate-950/80 border border-indigo-500/30 text-left space-y-1">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-indigo-400 flex items-center justify-between">
                                            <span>📖 Langkah 2: Kalimat Contoh</span>
                                            <span class="text-slate-400 font-normal text-[10px]">Dengarkan & ketik ulang</span>
                                        </div>
                                        <p class="text-xs sm:text-sm text-indigo-100 font-medium leading-relaxed font-sans">
                                            "{{ currentCard.example_en }}"
                                        </p>
                                        <p v-if="cleanExampleId" class="text-[11px] text-slate-400 font-normal">
                                            {{ cleanExampleId }}
                                        </p>
                                    </div>

                                    <!-- Form Input Pengetikan Ulang Kalimat -->
                                    <form @submit.prevent="checkSentenceAnswer" class="space-y-1.5">
                                        <div class="relative">
                                            <input
                                                ref="sentenceInput"
                                                v-model="typedSentence"
                                                type="text"
                                                autocapitalize="off"
                                                autocorrect="off"
                                                spellcheck="false"
                                                autocomplete="off"
                                                :disabled="isSentenceChecking"
                                                placeholder="Ketik ulang kalimat di atas..."
                                                :class="[
                                                    'w-full py-2.5 px-3.5 rounded-xl text-xs sm:text-sm font-medium transition-all shadow-inner focus:outline-none',
                                                    sentenceFeedback === 'correct'
                                                        ? 'bg-emerald-500/20 border-2 border-emerald-500 text-emerald-200'
                                                        : sentenceFeedback === 'wrong'
                                                        ? 'bg-rose-500/20 border-2 border-rose-500 text-rose-200 animate-shake'
                                                        : 'bg-slate-950 border border-slate-700 text-white placeholder-slate-500 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500'
                                                ]"
                                            />
                                        </div>

                                        <div v-if="sentenceFeedback === 'correct'" class="text-center text-xs font-bold text-emerald-400 animate-fade-in py-0.5">
                                            🎉 Sempurna! Lanjut ke kata berikutnya...
                                        </div>
                                        <div v-else-if="sentenceFeedback === 'wrong'" class="text-center text-xs font-bold text-rose-400 animate-fade-in py-0.5">
                                            Belum tepat! Periksa kembali ejaan kalimat di atas.
                                        </div>
                                    </form>
                                </div>

                                <!-- Bottom Prompt & Tombol Lewati -->
                                <div class="pt-2 border-t border-slate-800/80 flex items-center justify-between text-[11px] text-slate-400" @click.stop>
                                    <span class="text-[10px] text-slate-500">Tanda baca diabaikan</span>
                                    <button
                                        type="button"
                                        @click="skipSentence"
                                        :disabled="isSentenceChecking"
                                        class="text-indigo-400 hover:text-indigo-300 font-semibold cursor-pointer flex items-center gap-1"
                                    >
                                        <span>Lewati Ketik & Lanjut</span>
                                        <span>➔</span>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- 3. Bottom Action Controls -->
                <div class="pt-1">
                    <!-- Jika di SISI DEPAN: Tombol untuk Membalik Kartu -->
                    <button
                        v-if="!isFlipped"
                        type="button"
                        @click="toggleFlip"
                        class="w-full py-3.5 px-4 rounded-2xl bg-indigo-600 hover:bg-indigo-500 active:scale-[0.99] text-white border border-indigo-400/40 text-sm font-bold shadow-lg shadow-indigo-600/30 transition-all flex items-center justify-center space-x-2 cursor-pointer"
                    >
                        <span>🔄</span>
                        <span>Balik Kartu & Uji Ingatan Ejaan</span>
                        <span class="hidden sm:inline text-xs text-indigo-200 font-mono">[Spasi]</span>
                    </button>

                    <!-- Jika di SISI BELAKANG LANGKAH 1 (KUIS KATA): Tombol Periksa Kata -->
                    <div v-else-if="cardStep === 'word'" class="grid grid-cols-3 gap-2">
                        <button
                            type="button"
                            @click="handleGiveUp"
                            :disabled="isChecking"
                            class="py-3 px-3 rounded-2xl bg-slate-900 hover:bg-rose-950/40 text-rose-300 hover:text-rose-200 border border-rose-500/30 text-xs font-bold transition-all disabled:opacity-50 cursor-pointer"
                        >
                            <span>Lupa ✕</span>
                        </button>

                        <button
                            type="button"
                            @click="checkAnswer"
                            :disabled="isChecking || !isFormComplete"
                            class="col-span-2 py-3 px-4 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white border border-emerald-400/40 text-xs sm:text-sm font-bold shadow-lg shadow-emerald-600/30 transition-all disabled:opacity-40 active:scale-[0.99] flex items-center justify-center space-x-2 cursor-pointer"
                        >
                            <span>Periksa Jawaban</span>
                            <span>➔</span>
                            <span class="hidden sm:inline text-[10px] text-emerald-200 font-mono">[Enter]</span>
                        </button>
                    </div>

                    <!-- Jika di SISI BELAKANG LANGKAH 2 (PRAKTIK KALIMAT): Tombol Periksa Kalimat -->
                    <div v-else-if="cardStep === 'sentence'" class="grid grid-cols-3 gap-2">
                        <button
                            type="button"
                            @click="skipSentence"
                            :disabled="isSentenceChecking"
                            class="py-3 px-3 rounded-2xl bg-slate-900 hover:bg-indigo-950/40 text-indigo-300 hover:text-indigo-200 border border-indigo-500/30 text-xs font-bold transition-all disabled:opacity-50 cursor-pointer"
                        >
                            <span>Lewati ➔</span>
                        </button>

                        <button
                            type="button"
                            @click="checkSentenceAnswer"
                            :disabled="isSentenceChecking || !typedSentence.trim()"
                            class="col-span-2 py-3 px-4 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white border border-emerald-400/40 text-xs sm:text-sm font-bold shadow-lg shadow-emerald-600/30 transition-all disabled:opacity-40 active:scale-[0.99] flex items-center justify-center space-x-2 cursor-pointer"
                        >
                            <span>Periksa Kalimat</span>
                            <span>➔</span>
                            <span class="hidden sm:inline text-[10px] text-emerald-200 font-mono">[Enter]</span>
                        </button>
                    </div>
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
                        Anda telah berhasil mengingat dan mengetik dengan benar <span class="text-emerald-400 font-bold">5 kata Oxford baru</span>. Kata-kata ini sekarang resmi masuk ke antrean <span class="text-indigo-300 font-bold">Leitner Box 1</span> untuk di-review besok!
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
                    <button
                        type="button"
                        @click="isTargetModalOpen = true"
                        class="w-full sm:w-auto px-5 py-3 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-bold text-xs sm:text-sm shadow-lg shadow-emerald-600/30 transition-all text-center flex items-center justify-center space-x-1.5 cursor-pointer"
                    >
                        <span>🎯</span>
                        <span>Pelajari Lagi (Pilih Target)</span>
                    </button>
                    <Link
                        :href="route('dashboard')"
                        class="w-full sm:w-auto px-5 py-3 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white font-bold text-xs sm:text-sm shadow-lg shadow-indigo-600/30 transition-all text-center"
                    >
                        Dashboard ➔
                    </Link>
                    <Link
                        :href="route('pokedex')"
                        class="w-full sm:w-auto px-5 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white font-semibold text-xs sm:text-sm transition-colors text-center"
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
                    Katalog kosakata sedang dipersiapkan atau Anda telah mempelajari seluruh kata pada filter ini!
                </p>
                <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                    <button
                        type="button"
                        @click="isTargetModalOpen = true"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition-all shadow-md shadow-emerald-600/20 cursor-pointer"
                    >
                        🎯 Ganti Level / Tipe Kata
                    </button>
                    <Link
                        :href="route('dashboard')"
                        class="inline-block px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold"
                    >
                        Kembali ke Dashboard
                    </Link>
                </div>
            </div>
        </div>

        <!-- Modal Pemilihan Target Belajar (Difficulty Tier & POS) -->
        <LearnTargetModal
            :show="isTargetModalOpen"
            :initial-tier="selectedTier"
            :initial-pos="selectedPos"
            @close="isTargetModalOpen = false"
        />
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

.card-face.card-front {
    transform: rotateY(0deg) translateZ(1px);
}

.card-3d.is-flipped .card-face.card-front {
    transform: rotateY(0deg) translateZ(0px);
}

.card-face.card-back {
    transform: rotateY(180deg) translateZ(0px);
}

.card-3d.is-flipped .card-face.card-back {
    transform: rotateY(180deg) translateZ(1px);
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    20%, 60% { transform: translateX(-6px); }
    40%, 80% { transform: translateX(6px); }
}

.animate-shake {
    animation: shake 0.4s ease-in-out;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(4px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-fade-in {
    animation: fadeIn 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
</style>
