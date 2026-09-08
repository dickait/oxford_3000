import { ref, computed } from 'vue';

const ACCENT_OPTIONS = [
    { id: 'us', label: '[US] American English (Native HD 🎙️)', lang: 'en-US' },
    { id: 'uk', label: '[UK] British English (Native HD 🎙️)', lang: 'en-GB' },
];

const selectedAccent = ref(
    typeof window !== 'undefined'
        ? localStorage.getItem('oxford_audio_accent') || 'us'
        : 'us'
);

const speechRate = ref(
    typeof window !== 'undefined'
        ? parseFloat(localStorage.getItem('oxford_speech_rate') || '0.9')
        : 0.9
);

const isTesting = ref(false);
let currentAudio = null;
let sequenceToken = 0;

export function useSpeechVoice() {
    const englishVoices = computed(() => ACCENT_OPTIONS);

    const currentVoice = computed(() => {
        return ACCENT_OPTIONS.find(a => a.id === selectedAccent.value) || ACCENT_OPTIONS[0];
    });

    const selectedVoiceURI = computed({
        get: () => selectedAccent.value,
        set: (val) => selectVoice(val),
    });

    const selectVoice = (accentId) => {
        selectedAccent.value = accentId === 'uk' ? 'uk' : 'us';
        if (typeof window !== 'undefined') {
            localStorage.setItem('oxford_audio_accent', selectedAccent.value);
        }
    };

    const setRate = (rateVal) => {
        const val = Math.min(2.0, Math.max(0.5, parseFloat(rateVal) || 0.9));
        speechRate.value = Math.round(val * 100) / 100;
        if (typeof window !== 'undefined') {
            localStorage.setItem('oxford_speech_rate', speechRate.value.toString());
        }
    };

    const resetAudioSettings = () => {
        selectVoice('us');
        setRate(0.9);
    };

    const getCleanVoiceName = (voice) => {
        return voice.label || voice.name || '[US] American English';
    };

    // Hentikan pemutaran audio aktif dan batalkan urutan sekuensial
    const stopSpeech = () => {
        sequenceToken++;
        if (currentAudio) {
            currentAudio.pause();
            currentAudio.currentTime = 0;
            currentAudio = null;
        }
        if (typeof window !== 'undefined' && 'speechSynthesis' in window) {
            window.speechSynthesis.cancel();
        }
    };

    const fallbackSpeechSynthesis = (text, accent, onEnd = null) => {
        if (!('speechSynthesis' in window)) {
            if (onEnd) onEnd();
            return;
        }

        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = accent === 'uk' ? 'en-GB' : 'en-US';
        utterance.rate = speechRate.value;

        utterance.onend = () => {
            if (onEnd) onEnd();
        };
        utterance.onerror = () => {
            if (onEnd) onEnd();
        };

        window.speechSynthesis.speak(utterance);
    };

    // Pemutar suara internal tanpa mereset sequenceToken
    const playAudioItem = (text, onEnd = null) => {
        if (!text || typeof window === 'undefined') {
            if (onEnd) onEnd();
            return;
        }

        if (currentAudio) {
            currentAudio.pause();
            currentAudio.currentTime = 0;
            currentAudio = null;
        }
        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
        }

        const cleanWord = text.trim();
        const accent = selectedAccent.value;
        const audioUrl = `/audio/pronounce?word=${encodeURIComponent(cleanWord)}&accent=${accent}`;

        const audio = new Audio(audioUrl);
        audio.playbackRate = speechRate.value;
        currentAudio = audio;

        let ended = false;
        const triggerEnd = () => {
            if (ended) return;
            ended = true;
            currentAudio = null;
            if (onEnd) onEnd();
        };

        audio.onended = () => {
            triggerEnd();
        };

        audio.onerror = () => {
            currentAudio = null;
            fallbackSpeechSynthesis(cleanWord, accent, triggerEnd);
        };

        audio.play().catch(() => {
            currentAudio = null;
            fallbackSpeechSynthesis(cleanWord, accent, triggerEnd);
        });
    };

    // Pemutar suara tunggal melalui Laravel Backend Audio Proxy (Native MP3)
    const playSpeech = (text, onEnd = null) => {
        stopSpeech();
        playAudioItem(text, onEnd);
    };

    // Pemutar sekuensial 1 per 1 dengan jeda waktu antar elemen (default 120ms untuk jeda cepat dan responsif)
    const playSequence = (items, delayMs = 120, onAllEnd = null) => {
        stopSpeech();
        const validItems = (Array.isArray(items) ? items : [items])
            .filter(t => Boolean(t && String(t).trim()));

        if (validItems.length === 0) {
            if (onAllEnd) onAllEnd();
            return;
        }

        const currentToken = sequenceToken;

        const playNext = (index) => {
            if (currentToken !== sequenceToken) return;
            if (index >= validItems.length) {
                if (onAllEnd) onAllEnd();
                return;
            }

            const itemText = String(validItems[index]).trim();
            playAudioItem(itemText, () => {
                if (currentToken !== sequenceToken) return;
                if (index + 1 < validItems.length) {
                    setTimeout(() => {
                        if (currentToken !== sequenceToken) return;
                        playNext(index + 1);
                    }, delayMs);
                } else {
                    if (onAllEnd) onAllEnd();
                }
            });
        };

        playNext(0);
    };

    const testVoice = (sampleText = 'According to the weather report, it will rain tomorrow.') => {
        isTesting.value = true;
        playSpeech(sampleText, () => {
            isTesting.value = false;
        });
    };

    return {
        selectedAccent,
        englishVoices,
        currentVoice,
        selectedVoiceURI,
        speechRate,
        isLoaded: ref(true),
        isTesting,
        selectVoice,
        setRate,
        resetAudioSettings,
        playSpeech,
        playSequence,
        stopSpeech,
        testVoice,
        getCleanVoiceName,
        loadVoices: () => Promise.resolve(),
    };
}
