<script setup>
defineProps({
    count: {
        type: Number,
        default: 12,
    },
});
</script>

<template>
    <div class="space-y-4">
        <!-- Top Shimmer Loading Indicator -->
        <div class="flex items-center justify-between px-1 py-0.5">
            <div class="inline-flex items-center space-x-2 text-xs text-indigo-400 font-semibold bg-indigo-500/10 border border-indigo-500/20 px-3 py-1.5 rounded-full">
                <svg class="animate-spin h-3.5 w-3.5 text-indigo-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span class="animate-pulse">Menyaring kosakata...</span>
            </div>
            <span class="text-[11px] text-slate-500 font-medium hidden sm:inline">Mohon tunggu sebentar</span>
        </div>

        <!-- Skeleton Cards Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4">
            <div
                v-for="i in count"
                :key="i"
                class="p-4 sm:p-5 rounded-2xl bg-slate-900/60 border border-slate-800/80 shadow-lg shadow-black/20 flex flex-col justify-between animate-pulse min-h-[160px]"
            >
                <div>
                    <!-- Header: Word title + Audio circle + Status badge -->
                    <div class="flex items-start justify-between gap-2">
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <div
                                    class="h-5 sm:h-6 bg-slate-800 rounded-lg"
                                    :style="{ width: `${70 + ((i * 17) % 50)}px` }"
                                ></div>
                                <div class="w-6 h-6 rounded-full bg-slate-800 shrink-0"></div>
                            </div>
                            <div
                                v-if="i % 3 === 0"
                                class="h-2.5 w-16 bg-slate-800/60 rounded"
                            ></div>
                        </div>
                        <div class="h-5 w-14 bg-slate-800 rounded-full shrink-0"></div>
                    </div>

                    <!-- Senses Preview (Simulating 1 or 2 senses) -->
                    <div class="mt-4 space-y-3">
                        <!-- Sense 1 -->
                        <div class="space-y-1.5">
                            <div class="flex items-center space-x-1.5">
                                <div class="h-4 w-7 bg-slate-800 rounded"></div>
                                <div class="h-3 w-10 bg-slate-800/70 rounded"></div>
                            </div>
                            <div
                                class="h-3.5 bg-slate-800/80 rounded"
                                :style="{ width: `${80 + ((i * 13) % 20)}%` }"
                            ></div>
                        </div>

                        <!-- Sense 2 (shown on some cards) -->
                        <div v-if="i % 2 !== 0" class="space-y-1.5">
                            <div class="flex items-center space-x-1.5">
                                <div class="h-4 w-7 bg-slate-800 rounded"></div>
                                <div class="h-3 w-12 bg-slate-800/70 rounded"></div>
                            </div>
                            <div
                                class="h-3.5 bg-slate-800/60 rounded"
                                :style="{ width: `${65 + ((i * 19) % 25)}%` }"
                            ></div>
                        </div>
                    </div>
                </div>

                <!-- Footer: Arrow and detail text preview -->
                <div class="mt-4 pt-2.5 border-t border-slate-800/60 flex items-center justify-between">
                    <div class="h-3 w-24 bg-slate-800/60 rounded"></div>
                    <div class="h-3 w-3 bg-slate-800/60 rounded"></div>
                </div>
            </div>
        </div>
    </div>
</template>
