<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="relative min-h-screen flex flex-col justify-center items-center bg-slate-950 text-slate-100 selection:bg-cyan-500 selection:text-slate-950 overflow-hidden px-4 py-12">
        <!-- Ambient Glowing Aura Orbs -->
        <div class="pointer-events-none absolute -top-40 -left-40 h-96 w-96 rounded-full bg-cyan-500/15 blur-[120px]"></div>
        <div class="pointer-events-none absolute top-1/2 -right-40 h-96 w-96 -translate-y-1/2 rounded-full bg-purple-600/15 blur-[140px]"></div>
        <div class="pointer-events-none absolute -bottom-40 left-1/3 h-96 w-96 rounded-full bg-rose-500/10 blur-[130px]"></div>

        <!-- Subtle Background Grid Overlay -->
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(#334155_1px,transparent_1px)] [background-size:24px_24px] opacity-25"></div>

        <!-- Main Content Area -->
        <div class="relative z-10 w-full max-w-md space-y-6">
            <!-- Brand Logo & Header -->
            <div class="flex flex-col items-center text-center">
                <Link :href="route('dashboard')" class="group flex flex-col items-center space-y-3 transition-transform duration-300 hover:scale-[1.02]">
                    <!-- Brand Icon -->
                    <div class="relative flex items-center justify-center">
                        <div class="absolute -inset-2 rounded-2xl bg-gradient-to-r from-cyan-500/20 via-purple-500/20 to-pink-500/20 blur-lg opacity-70 group-hover:opacity-100 transition-opacity duration-300"></div>
                        <img
                            src="/assets/images/logo.webp"
                            alt="VOCAB Logo"
                            class="relative h-16 w-16 sm:h-20 sm:w-20 object-contain drop-shadow-2xl"
                        />
                    </div>

                    <!-- Brand Name & Tagline -->
                    <div class="flex flex-col items-center">
                        <span class="font-black text-2xl sm:text-3xl tracking-tight text-transparent bg-clip-text bg-gradient-to-r from-cyan-400 via-purple-300 to-pink-400">
                            VOCAB
                        </span>
                        <span class="text-[10px] sm:text-xs uppercase font-bold tracking-widest text-slate-400 mt-1">
                            Learn • Play • Master
                        </span>
                    </div>
                </Link>
            </div>

            <!-- Glassmorphic Auth Card -->
            <div
                class="w-full rounded-2xl border border-slate-800/90 bg-slate-900/80 p-6 sm:p-8 backdrop-blur-xl shadow-2xl shadow-black/60 ring-1 ring-white/5"
            >
                <slot />
            </div>

            <!-- Footer Tagline -->
            <p class="text-center text-xs text-slate-500">
                Oxford 3000™ & 5000™ Gamified Vocabulary Mastery
            </p>
        </div>
    </div>
</template>
