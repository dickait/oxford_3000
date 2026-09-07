<script setup>
import { ref } from 'vue';

const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    errorMessage: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['update:modelValue']);

// Unique timestamp per captcha lifecycle - exactly 1 request per image
const captchaUrl = ref('/captcha/default?t=' + Date.now());
const isLoading = ref(false);

const refreshCaptcha = () => {
    isLoading.value = true;
    captchaUrl.value = '/captcha/default?t=' + Date.now();
    emit('update:modelValue', '');
};

const handleImageLoaded = () => {
    isLoading.value = false;
};

const handleInput = (event) => {
    emit('update:modelValue', event.target.value);
};

defineExpose({
    refresh: refreshCaptcha,
});
</script>

<template>
    <div class="space-y-2">
        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300">
            Verifikasi Captcha (5 Karakter)
        </label>

        <div class="flex items-center space-x-3">
            <!-- Captcha Image Container -->
            <div
                class="relative flex items-center justify-center overflow-hidden rounded-xl border border-slate-700/80 bg-slate-950/80 p-1 shadow-inner h-[46px] w-[146px] shrink-0 select-none group"
            >
                <img
                    :src="captchaUrl"
                    alt="Captcha Code"
                    class="h-full w-full object-contain rounded-lg transition-opacity duration-200"
                    :class="{ 'opacity-30': isLoading }"
                    @load="handleImageLoaded"
                />

                <!-- Loading Spinner overlay -->
                <div
                    v-if="isLoading"
                    class="absolute inset-0 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs"
                >
                    <svg
                        class="h-4 w-4 animate-spin text-cyan-400"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
                    >
                        <circle
                            class="opacity-25"
                            cx="12"
                            cy="12"
                            r="10"
                            stroke="currentColor"
                            stroke-width="4"
                        ></circle>
                        <path
                            class="opacity-75"
                            fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                        ></path>
                    </svg>
                </div>
            </div>

            <!-- Refresh Button -->
            <button
                type="button"
                @click="refreshCaptcha"
                title="Ganti Kode Captcha Baru"
                class="flex h-[46px] w-[46px] shrink-0 items-center justify-center rounded-xl border border-slate-700 bg-slate-800/80 text-slate-300 hover:border-cyan-500/50 hover:bg-slate-700/80 hover:text-cyan-400 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-cyan-500/40 active:scale-95"
            >
                <svg
                    class="h-5 w-5 transition-transform duration-500"
                    :class="{ 'animate-spin': isLoading }"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                    />
                </svg>
            </button>

            <!-- Captcha Input Field -->
            <div class="flex-1">
                <input
                    type="text"
                    :value="modelValue"
                    @input="handleInput"
                    maxlength="5"
                    placeholder="5 karakter"
                    required
                    autocomplete="off"
                    class="w-full rounded-xl border border-slate-700 bg-slate-900/90 px-3.5 py-2.5 text-center font-mono text-base font-bold tracking-widest text-white placeholder:font-sans placeholder:text-xs placeholder:font-normal placeholder:tracking-normal placeholder:text-slate-500 focus:border-cyan-500 focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-cyan-500/30 transition-all"
                />
            </div>
        </div>

        <p v-if="errorMessage" class="text-xs text-rose-400 font-medium">
            {{ errorMessage }}
        </p>
    </div>
</template>
