<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: {
        type: String,
        required: true,
    },
    active: {
        type: Boolean,
        default: false,
    },
});

const classes = computed(() =>
    props.active
        ? 'inline-flex items-center px-3.5 py-1.5 rounded-xl text-xs sm:text-sm font-bold bg-indigo-600/20 text-indigo-300 border border-indigo-500/40 shadow-sm shadow-indigo-600/10 transition-all duration-150'
        : 'inline-flex items-center px-3.5 py-1.5 rounded-xl text-xs sm:text-sm font-medium text-slate-400 hover:text-white hover:bg-slate-800/80 border border-transparent transition-all duration-150'
);
</script>

<template>
    <Link :href="href" :class="classes">
        <slot />
    </Link>
</template>
