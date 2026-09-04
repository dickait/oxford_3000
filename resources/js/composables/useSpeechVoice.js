import { ref, computed } from 'vue';

const voices = ref([]);
const selectedVoiceURI = ref(
    typeof window !== 'undefined'
        ? localStorage.getItem('oxford_selected_voice_uri') || ''
        : ''
);
const isLoaded = ref(false);
const isTesting = ref(false);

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

const getCountryFlag = (lang) => {
    if (!lang) return '🌐';
    const l = lang.toLowerCase();
    if (l.startsWith('en-us') || l.startsWith('en_us')) return '🇺🇸';
    if (l.startsWith('en-gb') || l.startsWith('en_gb')) return '🇬🇧';
    if (l.startsWith('en-au') || l.startsWith('en_au')) return '🇦🇺';
    if (l.startsWith('en-ca') || l.startsWith('en_ca')) return '🇨🇦';
    if (l.startsWith('en-in') || l.startsWith('en_in')) return '🇮🇳';
    if (l.startsWith('en-ie') || l.startsWith('en_ie')) return '🇮🇪';
    return '🌐';
};

const getCleanVoiceName = (voice) => {
    const flag = getCountryFlag(voice.lang);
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

    return `${flag} ${shortName} (${gender})`;
};

const loadVoices = () => {
    if (typeof window === 'undefined' || !('speechSynthesis' in window)) return;

    const available = window.speechSynthesis.getVoices();
    if (available && available.length > 0) {
        voices.value = available;
        isLoaded.value = true;

        const exists = available.some(v => v.voiceURI === selectedVoiceURI.value);
        if (!selectedVoiceURI.value || !exists) {
            // Coba temukan default suara en-US atau yang pertama
            const preferred = available.find(v => (v.lang === 'en-US' || v.lang === 'en_US') && getVoiceGenderLabel(v).includes('Perempuan'))
                || available.find(v => v.lang === 'en-US' || v.lang === 'en_US')
                || available.find(v => v.lang && v.lang.toLowerCase().startsWith('en'))
                || available[0];

            if (preferred) {
                selectedVoiceURI.value = preferred.voiceURI;
                localStorage.setItem('oxford_selected_voice_uri', preferred.voiceURI);
            }
        }
    }
};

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

// Pasang event listener saat modul dimuat di client
if (typeof window !== 'undefined' && 'speechSynthesis' in window) {
    loadVoices();
    window.speechSynthesis.onvoiceschanged = () => {
        loadVoices();
    };
}

export function useSpeechVoice() {
    const englishVoices = computed(() => {
        let list = voices.value.filter(v => v.lang && v.lang.toLowerCase().startsWith('en'));

        if (onlyAmericanAccent.value) {
            const usList = list.filter(v => {
                const l = (v.lang || '').toLowerCase();
                return l === 'en-us' || l === 'en_us';
            });
            if (usList.length > 0) {
                list = usList;
            }
        }

        return list.length > 0 ? list : voices.value;
    });

    const currentVoice = computed(() => {
        return voices.value.find(v => v.voiceURI === selectedVoiceURI.value) || null;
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

        // Jika suara terpilih saat ini bukan US, otomatis pilih suara US pertama yang tersedia
        if (onlyAmericanAccent.value && currentVoice.value) {
            const isUs = (currentVoice.value.lang || '').toLowerCase().includes('us');
            if (!isUs) {
                const firstUs = voices.value.find(v => (v.lang || '').toLowerCase().includes('us'));
                if (firstUs) {
                    selectVoice(firstUs.voiceURI);
                }
            }
        }
    };

    const resetAudioSettings = () => {
        setRate(0.9);
        setPitch(1.0);
        setOnlyAmerican(false);
    };

    const testVoice = (sampleText = 'Hello! Welcome to Oxford 3000.', customRate = null, customPitch = null) => {
        if (typeof window === 'undefined' || !('speechSynthesis' in window)) return;

        window.speechSynthesis.cancel();
        const utterance = new SpeechSynthesisUtterance(sampleText);

        if (currentVoice.value) {
            utterance.voice = currentVoice.value;
            utterance.lang = currentVoice.value.lang || 'en-US';
        } else {
            utterance.lang = 'en-US';
        }

        utterance.rate = customRate !== null ? customRate : speechRate.value;
        utterance.pitch = customPitch !== null ? customPitch : speechPitch.value;

        isTesting.value = true;
        utterance.onend = () => { isTesting.value = false; };
        utterance.onerror = () => { isTesting.value = false; };

        window.speechSynthesis.speak(utterance);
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
        testVoice,
        getCleanVoiceName,
        loadVoices,
    };
}
