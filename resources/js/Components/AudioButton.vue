<script setup>
import { ref, computed } from 'vue';
import { useSpeechVoice } from '@/composables/useSpeechVoice';

const props = defineProps({
    word: {
        type: String,
        default: '',
    },
    sequence: {
        type: Array,
        default: null,
    },
    active: {
        type: Boolean,
        default: undefined,
    },
    size: {
        type: String,
        default: 'md', // sm, md, lg
    },
    title: {
        type: String,
        default: 'Dengarkan pengucapan',
    },
});

const emit = defineEmits(['toggle', 'start', 'end']);

const localIsPlaying = ref(false);
const isPlaying = computed(() => {
    return props.active !== undefined ? props.active : localIsPlaying.value;
});

const { playSpeech, playSequence, stopSpeech } = useSpeechVoice();

const speak = (e) => {
    e.stopPropagation();

    if (props.active !== undefined) {
        emit('toggle');
        return;
    }

    if (localIsPlaying.value) {
        stopSpeech();
        localIsPlaying.value = false;
        emit('end');
        return;
    }

    localIsPlaying.value = true;
    emit('start');

    if (props.sequence && props.sequence.length > 0) {
        playSequence(props.sequence, 400, () => {
            localIsPlaying.value = false;
            emit('end');
        });
    } else if (props.word) {
        playSpeech(props.word, () => {
            localIsPlaying.value = false;
            emit('end');
        });
    } else {
        localIsPlaying.value = false;
        emit('end');
    }
};
</script>

<template>
    <button
        type="button"
        @click="speak"
        :title="title"
        :class="[
            'inline-flex items-center justify-center rounded-full transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 touch-manipulation select-none shrink-0 active:scale-95',
            isPlaying
                ? 'bg-indigo-600 text-white scale-110 shadow-lg shadow-indigo-500/50'
                : 'bg-slate-100 hover:bg-indigo-50 text-slate-600 hover:text-indigo-600 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:text-indigo-400',
            size === 'sm' ? 'w-7 h-7' : size === 'lg' ? 'w-12 h-12' : 'w-9 h-9'
        ]"
    >
        <svg
            v-if="!isPlaying"
            :class="size === 'sm' ? 'w-3.5 h-3.5' : size === 'lg' ? 'w-6 h-6' : 'w-4 h-4'"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
        >
            <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"
            />
        </svg>
        <span v-else class="flex space-x-0.5 items-center justify-center">
            <span class="w-1 h-3 bg-white rounded-full animate-bounce"></span>
            <span class="w-1 h-4 bg-white rounded-full animate-bounce [animation-delay:0.15s]"></span>
            <span class="w-1 h-3 bg-white rounded-full animate-bounce [animation-delay:0.3s]"></span>
        </span>
    </button>
</template>
