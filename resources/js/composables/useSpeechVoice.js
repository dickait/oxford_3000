import { ref, computed } from 'vue';

const voices = ref([]);
const isLoaded = ref(false);
const isTesting = ref(false);

// Sumber Suara Online Berkualitas Tinggi (American & British)
const ONLINE_VOICES = [
    {
        voiceURI: 'online-us-natural',
        name: 'American English (US Native HD)',
        lang: 'en-US',
        isOnline: true,
        gender: '👩 Perempuan',
        label: '[US] American Native (Online HD • 👩)',
        url: (text) => `https://translate.google.com/translate_tts?ie=UTF-8&tl=en-US&client=tw-ob&q=${encodeURIComponent(text)}`,
    },
    {
        voiceURI: 'online-uk-natural',
        name: 'British English (UK Native HD)',
        lang: 'en-GB',
        isOnline: true,
        gender: '👩 Perempuan',
        label: '[UK] British Native (Online HD • 👩)',
        url: (text) => `https://translate.google.com/translate_tts?ie=UTF-8&tl=en-GB&client=tw-ob&q=${encodeURIComponent(text)}`,
    },
];

const selectedVoiceURI = ref(
    typeof window !== 'undefined'
        ? localStorage.getItem('oxford_selected_voice_uri') || 'online-us-natural'
        : 'online-us-natural'
);

const speechRate = ref(
    typeof window !== 'undefined'
        ? parseFloat(localStorage.getItem('oxford_speech_rate') || '0.9')
        : 0.9
);
const speechPitch = ref(
    typeof window !== 'undefined'
        ? parseFloat(localStorage.getItem('oxford_speech_pitch') || '1.0')
        : 1.0
);
const onlyAmericanAccent = ref(
    typeof window !== 'undefined'
        ? localStorage.getItem('oxford_only_us_accent') === 'true'
        : false
);

const getVoiceGenderLabel = (voice) => {
    const name = (voice.name || '').toLowerCase();
    // Female indicators
    if (
        name.includes('female') ||
        name.includes('zira') ||
        name.includes('jenny') ||
        name.includes('aria') ||
        name.includes('samantha') ||
        name.includes('victoria') ||
        name.includes('susan') ||
        name.includes('hazel') ||
        name.includes('catherine') ||
        name.includes('karen') ||
        name.includes('lisa') ||
        name.includes('emma') ||
        name.includes('ana') ||
        name.includes('stephanie') ||
        name.includes('clara') ||
        name.includes('sonia') ||
        name.includes('natasha') ||
        (name.includes('google') && name.includes('us english'))
    ) {
        return '👩 Perempuan';
    }
    // Male indicators
    if (
        name.includes('male') ||
        name.includes('david') ||
        name.includes('guy') ||
        name.includes('mark') ||
        name.includes('george') ||
        name.includes('alex') ||
        name.includes('fred') ||
        name.includes('daniel') ||
        name.includes('james') ||
        name.includes('brian') ||
        name.includes('ryan') ||
        name.includes('oliver')
    ) {
        return '👨 Laki-laki';
    }
    return '🎙️ Netral';
};

const getCountryTag = (lang) => {
    if (!lang) return '[EN]';
    const l = lang.toLowerCase();
    if (l.startsWith('en-us') || l.startsWith('en_us')) return '[US]';
    if (l.startsWith('en-gb') || l.startsWith('en_gb')) return '[UK]';
    if (l.startsWith('en-au') || l.startsWith('en_au')) return '[AU]';
    if (l.startsWith('en-ca') || l.startsWith('en_ca')) return '[CA]';
    if (l.startsWith('en-in') || l.startsWith('en_in')) return '[IN]';
    return '[EN]';
};

const getCleanVoiceName = (voice) => {
    if (voice.label) return voice.label;

    const tag = getCountryTag(voice.lang);
    const gender = getVoiceGenderLabel(voice);
    let shortName = (voice.name || '')
        .replace(/ - English \(United States\)/gi, '')
        .replace(/ - English \(United Kingdom\)/gi, '')
        .replace(/ - English \(Australia\)/gi, '')
        .replace(/ - English \(Canada\)/gi, '')
        .replace(/English \(United States\)/gi, '')
        .replace(/English \(United Kingdom\)/gi, '')
        .replace(/Microsoft /gi, 'MS ')
        .trim();

    return `${tag} ${shortName} (${gender})`;
};

const loadVoices = () => {
    if (typeof window === 'undefined' || !('speechSynthesis' in window)) return;

    const available = window.speechSynthesis.getVoices();
    if (available && available.length > 0) {
        voices.value = available;
        isLoaded.value = true;
    }
};

// Inisialisasi SpeechSynthesis di browser
if (typeof window !== 'undefined' && 'speechSynthesis' in window) {
    loadVoices();
    window.speechSynthesis.onvoiceschanged = () => {
        loadVoices();
    };
}

let currentAudio = null;

export function useSpeechVoice() {
    const englishVoices = computed(() => {
        // 1. Suara Online
        let onlineList = ONLINE_VOICES;
        if (onlyAmericanAccent.value) {
            onlineList = onlineList.filter(v => v.lang === 'en-US');
        }

        // 2. Suara Browser / Sistem Lokal
        let localList = voices.value.filter(v => v.lang && v.lang.toLowerCase().startsWith('en'));
        if (onlyAmericanAccent.value) {
            const usList = localList.filter(v => {
                const l = (v.lang || '').toLowerCase();
                return l === 'en-us' || l === 'en_us';
            });
            // Jika ada suara US lokal, gunakan; jika belum diinstal di OS, tetap tampilkan list online
            if (usList.length > 0) {
                localList = usList;
            }
        }

        const formattedLocal = localList.map(v => ({
            voiceURI: v.voiceURI,
            name: v.name,
            lang: v.lang,
            isOnline: false,
            gender: getVoiceGenderLabel(v),
            label: getCleanVoiceName(v),
            rawVoice: v,
        }));

        return [...onlineList, ...formattedLocal];
    });

    const currentVoice = computed(() => {
        const foundOnline = ONLINE_VOICES.find(v => v.voiceURI === selectedVoiceURI.value);
        if (foundOnline) return foundOnline;

        const foundLocal = voices.value.find(v => v.voiceURI === selectedVoiceURI.value);
        if (foundLocal) {
            return {
                voiceURI: foundLocal.voiceURI,
                name: foundLocal.name,
                lang: foundLocal.lang,
                isOnline: false,
                gender: getVoiceGenderLabel(foundLocal),
                label: getCleanVoiceName(foundLocal),
                rawVoice: foundLocal,
            };
        }

        return ONLINE_VOICES[0];
    });

    const selectVoice = (uri) => {
        selectedVoiceURI.value = uri;
        if (typeof window !== 'undefined') {
            localStorage.setItem('oxford_selected_voice_uri', uri);
        }
    };

    const setRate = (rate) => {
        const val = Math.min(2.0, Math.max(0.5, parseFloat(rate) || 0.9));
        speechRate.value = Math.round(val * 100) / 100;
        if (typeof window !== 'undefined') {
            localStorage.setItem('oxford_speech_rate', speechRate.value.toString());
        }
    };

    const setPitch = (pitch) => {
        const val = Math.min(1.5, Math.max(0.6, parseFloat(pitch) || 1.0));
        speechPitch.value = Math.round(val * 100) / 100;
        if (typeof window !== 'undefined') {
            localStorage.setItem('oxford_speech_pitch', speechPitch.value.toString());
        }
    };

    const setOnlyAmerican = (val) => {
        onlyAmericanAccent.value = Boolean(val);
        if (typeof window !== 'undefined') {
            localStorage.setItem('oxford_only_us_accent', onlyAmericanAccent.value.toString());
        }

        // Jika suara terpilih saat ini bukan US, otomatis alihkan ke American Native Online
        if (onlyAmericanAccent.value && currentVoice.value) {
            const isUs = (currentVoice.value.lang || '').toLowerCase().includes('us');
            if (!isUs) {
                selectVoice('online-us-natural');
            }
        }
    };

    const resetAudioSettings = () => {
        selectVoice('online-us-natural');
        setRate(0.9);
        setPitch(1.0);
        setOnlyAmerican(false);
    };

    // Fungsi pemutar audio universal: mendukung Online HD & SpeechSynthesis Browser
    const playSpeech = (text, onEnd = null) => {
        if (typeof window === 'undefined') {
            if (onEnd) onEnd();
            return;
        }

        // Hentikan pemutaran sebelumnya
        if (currentAudio) {
            currentAudio.pause();
            currentAudio.currentTime = 0;
            currentAudio = null;
        }
        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
        }

        const voice = currentVoice.value;
        const rate = speechRate.value;

        // 1. Jika sumber Online HD dipilih
        if (voice?.isOnline && voice?.url) {
            const audio = new Audio(voice.url(text));
            audio.playbackRate = rate;
            currentAudio = audio;

            audio.onended = () => {
                currentAudio = null;
                if (onEnd) onEnd();
            };

            audio.onerror = () => {
                currentAudio = null;
                // Fallback otomatis ke speech synthesis jika jaringan offline
                speakWithSpeechSynthesis(text, onEnd);
            };

            audio.play().catch(() => {
                currentAudio = null;
                speakWithSpeechSynthesis(text, onEnd);
            });
            return;
        }

        // 2. Pemutaran via browser SpeechSynthesis lokal
        speakWithSpeechSynthesis(text, onEnd);
    };

    const speakWithSpeechSynthesis = (text, onEnd = null) => {
        if (!('speechSynthesis' in window)) {
            if (onEnd) onEnd();
            return;
        }

        window.speechSynthesis.cancel();
        const utterance = new SpeechSynthesisUtterance(text);

        const voiceObj = currentVoice.value?.rawVoice
            || voices.value.find(v => v.voiceURI === selectedVoiceURI.value)
            || voices.value.find(v => (v.lang || '').startsWith('en'))
            || voices.value[0];

        if (voiceObj) {
            utterance.voice = voiceObj;
            utterance.lang = voiceObj.lang || 'en-US';
        } else {
            utterance.lang = 'en-US';
        }

        utterance.rate = speechRate.value;
        utterance.pitch = speechPitch.value;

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
        voices,
        englishVoices,
        currentVoice,
        selectedVoiceURI,
        speechRate,
        speechPitch,
        onlyAmericanAccent,
        isLoaded,
        isTesting,
        selectVoice,
        setRate,
        setPitch,
        setOnlyAmerican,
        resetAudioSettings,
        playSpeech,
        testVoice,
        getCleanVoiceName,
        loadVoices,
    };
}
