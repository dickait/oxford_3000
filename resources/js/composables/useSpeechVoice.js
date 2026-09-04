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

    // Pemutar suara melalui Laravel Backend Audio Proxy (Native MP3)
    const playSpeech = (text, onEnd = null) => {
        if (!text || typeof window === 'undefined') {
            if (onEnd) onEnd();
            return;
        }

        // Hentikan audio sebelumnya jika ada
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

        audio.onended = () => {
            currentAudio = null;
            if (onEnd) onEnd();
        };

        audio.onerror = () => {
            currentAudio = null;
            // Fallback halus ke SpeechSynthesis lokal jika server audio tidak merespon
            fallbackSpeechSynthesis(cleanWord, accent, onEnd);
        };

        audio.play().catch(() => {
            currentAudio = null;
            fallbackSpeechSynthesis(cleanWord, accent, onEnd);
        });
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
        testVoice,
        getCleanVoiceName,
        loadVoices: () => Promise.resolve(),
    };
}
