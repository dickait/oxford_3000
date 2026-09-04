import { ref, computed, watch, onMounted } from 'vue';
import { useSpeechSynthesis } from 'vue-text-to-speech';

export function useSpeechVoice() {
    const tts = useSpeechSynthesis({
        rate: typeof window !== 'undefined'
            ? parseFloat(localStorage.getItem('oxford_speech_rate') || '0.9')
            : 0.9,
        pitch: typeof window !== 'undefined'
            ? parseFloat(localStorage.getItem('oxford_speech_pitch') || '1.0')
            : 1.0,
    });

    const selectedVoiceURI = ref(
        typeof window !== 'undefined'
            ? localStorage.getItem('oxford_selected_voice_uri') || ''
            : ''
    );

    const speechRate = ref(tts.rate.value || 0.9);
    const speechPitch = ref(tts.pitch.value || 1.0);
    const onlyAmericanAccent = ref(
        typeof window !== 'undefined'
            ? localStorage.getItem('oxford_only_us_accent') === 'true'
            : false
    );
    const isTesting = ref(false);

    const getVoiceGenderLabel = (voice) => {
        const name = (voice.name || '').toLowerCase();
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

    const hasUsVoice = computed(() => {
        return (tts.voices.value || []).some(v => {
            const l = (v.lang || '').toLowerCase();
            return l === 'en-us' || l === 'en_us';
        });
    });

    const englishVoices = computed(() => {
        const list = (tts.voices.value || []).filter(v => v.lang && v.lang.toLowerCase().startsWith('en'));

        if (onlyAmericanAccent.value) {
            const usList = list.filter(v => {
                const l = (v.lang || '').toLowerCase();
                return l === 'en-us' || l === 'en_us';
            });
            if (usList.length > 0) return usList;
        }

        return list.length > 0 ? list : (tts.voices.value || []);
    });

    const currentVoice = computed(() => {
        const list = tts.voices.value || [];
        const found = list.find(v => (v.id === selectedVoiceURI.value || v.name === selectedVoiceURI.value));
        return found || englishVoices.value[0] || null;
    });

    // Inisialisasi suara dari localStorage jika tersedia
    const syncSelectedVoice = () => {
        if (!selectedVoiceURI.value && englishVoices.value.length > 0) {
            const defaultVoice = englishVoices.value.find(v => (v.lang || '').toLowerCase().includes('us'))
                || englishVoices.value[0];
            if (defaultVoice) {
                selectedVoiceURI.value = defaultVoice.id || defaultVoice.name;
            }
        }
    };

    watch(() => tts.voices.value, () => {
        syncSelectedVoice();
    }, { immediate: true });

    onMounted(() => {
        tts.loadVoices().then(() => {
            syncSelectedVoice();
        });
    });

    const selectVoice = (uri) => {
        selectedVoiceURI.value = uri;
        const voiceObj = (tts.voices.value || []).find(v => v.id === uri || v.name === uri);
        if (voiceObj) {
            tts.selectedVoice.value = voiceObj;
        }
        if (typeof window !== 'undefined') {
            localStorage.setItem('oxford_selected_voice_uri', uri);
        }
    };

    const setRate = (rateVal) => {
        const val = Math.min(2.0, Math.max(0.5, parseFloat(rateVal) || 0.9));
        speechRate.value = Math.round(val * 100) / 100;
        tts.rate.value = speechRate.value;
        if (typeof window !== 'undefined') {
            localStorage.setItem('oxford_speech_rate', speechRate.value.toString());
        }
    };

    const setPitch = (pitchVal) => {
        const val = Math.min(1.5, Math.max(0.6, parseFloat(pitchVal) || 1.0));
        speechPitch.value = Math.round(val * 100) / 100;
        tts.pitch.value = speechPitch.value;
        if (typeof window !== 'undefined') {
            localStorage.setItem('oxford_speech_pitch', speechPitch.value.toString());
        }
    };

    const setOnlyAmerican = (val) => {
        onlyAmericanAccent.value = Boolean(val);
        if (typeof window !== 'undefined') {
            localStorage.setItem('oxford_only_us_accent', onlyAmericanAccent.value.toString());
        }
    };

    const resetAudioSettings = () => {
        setRate(0.9);
        setPitch(1.0);
        setOnlyAmerican(false);
    };

    const playSpeech = async (text, onEnd = null) => {
        if (!text) {
            if (onEnd) onEnd();
            return;
        }

        try {
            tts.stop();

            const voiceToUse = currentVoice.value || tts.selectedVoice.value;
            await tts.speak(text, {
                voice: voiceToUse,
                rate: speechRate.value,
                pitch: speechPitch.value,
            });
        } catch (e) {
            console.error('[vue-text-to-speech] Playback error:', e);
        } finally {
            if (onEnd) onEnd();
        }
    };

    const testVoice = (sampleText = 'According to the weather report, it will rain tomorrow.') => {
        isTesting.value = true;
        playSpeech(sampleText, () => {
            isTesting.value = false;
        });
    };

    return {
        // Dari vue-text-to-speech
        tts,
        isSupported: tts.isSupported,
        isSpeaking: tts.isSpeaking,
        // Properti yang digunakan UI Pokédex
        voices: tts.voices,
        englishVoices,
        currentVoice,
        selectedVoiceURI,
        speechRate,
        speechPitch,
        onlyAmericanAccent,
        hasUsVoice,
        isLoaded: computed(() => !tts.isLoadingVoices.value),
        isTesting,
        selectVoice,
        setRate,
        setPitch,
        setOnlyAmerican,
        resetAudioSettings,
        playSpeech,
        testVoice,
        getCleanVoiceName,
        loadVoices: tts.loadVoices,
    };
}
