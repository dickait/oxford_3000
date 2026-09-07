<script setup>
import { computed } from 'vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = computed(() => page.props.auth?.user || {});
</script>

<template>
    <div class="min-h-screen bg-slate-950 text-slate-100 selection:bg-indigo-500 selection:text-white flex flex-col">
        <!-- 1. Top Navigation Bar (Desktop & Mobile Header) -->
        <nav class="sticky top-0 z-40 border-b border-slate-800/80 bg-slate-900/85 backdrop-blur-md">
            <div class="mx-auto max-w-7xl px-3 sm:px-6 lg:px-8">
                <div class="flex h-14 sm:h-16 justify-between items-center">
                    <!-- Brand Logo Section (Sandingkan Logo 1 & Logo 2 untuk Komparasi Visual) -->
                    <div class="flex items-center space-x-2 sm:space-x-4 md:space-x-6">
                        <Link :href="route('dashboard')" class="flex items-center space-x-2 sm:space-x-3 group shrink-0">
                            <!-- Opsi Logo 1 -->
                            <div class="flex items-center space-x-1 sm:space-x-1.5 p-1 sm:p-1.5 rounded-xl bg-slate-900/90 border border-slate-700/60 hover:border-cyan-500/50 hover:bg-slate-800 transition-all duration-200 group-hover:scale-105 shadow-md shadow-cyan-950/20" title="Logo Opsi 1 (logo.webp)">
                                <img
                                    src="/assets/images/logo.webp"
                                    alt="VOCAB Logo 1"
                                    class="w-6 h-6 sm:w-8 sm:h-8 object-contain rounded-lg drop-shadow-md"
                                />
                                <span class="text-[8px] sm:text-[9px] font-bold px-1.5 py-0.5 rounded bg-cyan-500/15 text-cyan-300 border border-cyan-500/30 hidden xs:inline">
                                    Logo 1
                                </span>
                            </div>

                            <!-- Pemisah / Divider Komparasi -->
                            <span class="text-slate-600 font-semibold text-xs hidden sm:inline">|</span>

                            <!-- Opsi Logo 2 -->
                            <div class="flex items-center space-x-1 sm:space-x-1.5 p-1 sm:p-1.5 rounded-xl bg-slate-900/90 border border-slate-700/60 hover:border-purple-500/50 hover:bg-slate-800 transition-all duration-200 group-hover:scale-105 shadow-md shadow-purple-950/20" title="Logo Opsi 2 (logo_2.webp)">
                                <img
                                    src="/assets/images/logo_2.webp"
                                    alt="VOCAB Logo 2"
                                    class="w-6 h-6 sm:w-8 sm:h-8 object-contain rounded-lg drop-shadow-md"
                                />
                                <span class="text-[8px] sm:text-[9px] font-bold px-1.5 py-0.5 rounded bg-purple-500/15 text-purple-300 border border-purple-500/30 hidden xs:inline">
                                    Logo 2
                                </span>
                            </div>

                            <!-- Brand Name & Tagline -->
                            <div class="flex flex-col ml-0.5 sm:ml-1.5">
                                <span class="font-black text-xs sm:text-base tracking-wider text-white group-hover:text-transparent group-hover:bg-clip-text group-hover:bg-gradient-to-r group-hover:from-cyan-400 group-hover:via-purple-300 group-hover:to-pink-300 transition-all leading-tight">
                                    VOCAB
                                </span>
                                <span class="text-[7px] sm:text-[9px] uppercase font-bold tracking-widest text-slate-400 hidden sm:inline">
                                    Learn • Play • Master
                                </span>
                            </div>
                        </Link>

                        <!-- Primary Desktop Nav Links (Visible on Tablet Landscape and Desktop) -->
                        <div class="hidden md:flex items-center space-x-2">
                            <NavLink
                                :href="route('dashboard')"
                                :active="route().current('dashboard')"
                            >
                                <span class="mr-1.5">📊</span>
                                <span>Dashboard</span>
                            </NavLink>
                            <NavLink
                                :href="route('pokedex')"
                                :active="route().current('pokedex')"
                            >
                                <span class="mr-1.5">📚</span>
                                <span>Pokédex Kata</span>
                            </NavLink>
                        </div>
                    </div>

                    <!-- Right Side: Gamification Stats (Visible on Both Desktop & Mobile Header) -->
                    <div class="flex items-center space-x-1.5 sm:space-x-2.5">
                        <!-- Streak Flame -->
                        <div class="flex items-center space-x-1 sm:space-x-1.5 px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-full bg-orange-500/10 border border-orange-500/20 text-orange-400 text-[11px] sm:text-xs font-bold shrink-0" title="Daily Streak">
                            <span>🔥</span>
                            <span>{{ user.streak_count || 0 }}<span class="hidden sm:inline"> Hari</span></span>
                        </div>

                        <!-- XP Badge -->
                        <div class="flex items-center space-x-1 sm:space-x-1.5 px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-full bg-amber-500/10 border border-amber-500/20 text-amber-300 text-[11px] sm:text-xs font-semibold shrink-0" title="Total XP">
                            <span>⭐</span>
                            <span>{{ (user.xp || 0).toLocaleString() }}<span class="hidden sm:inline"> XP</span></span>
                        </div>

                        <!-- Level Badge (Desktop only) -->
                        <div class="hidden lg:flex items-center space-x-1.5 px-3 py-1 rounded-full bg-indigo-500/10 border border-indigo-500/20 text-indigo-300 text-xs font-semibold shrink-0" title="Level Pengguna">
                            <span>🛡️</span>
                            <span>Lv. {{ user.level || 1 }}</span>
                        </div>

                        <!-- Desktop Profile Dropdown -->
                        <div class="hidden md:block relative ms-1.5">
                            <Dropdown align="right" width="48">
                                <template #trigger>
                                    <button
                                        type="button"
                                        class="inline-flex items-center rounded-lg border border-slate-700/60 bg-slate-800/80 px-3 py-1.5 text-xs font-medium text-slate-300 transition-colors hover:bg-slate-700 hover:text-white focus:outline-none"
                                    >
                                        {{ user.name || 'Pengguna' }}
                                        <svg class="-me-0.5 ms-1.5 h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </template>

                                <template #content>
                                    <DropdownLink :href="route('profile.edit')"> Profil Saya </DropdownLink>
                                    <DropdownLink :href="route('logout')" method="post" as="button"> Keluar </DropdownLink>
                                </template>
                            </Dropdown>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Page Heading if provided -->
        <header v-if="$slots.header" class="bg-slate-900/40 border-b border-slate-800/40 py-3 sm:py-6">
            <div class="mx-auto max-w-7xl px-3 sm:px-6 lg:px-8">
                <slot name="header" />
            </div>
        </header>

        <!-- Main Page Content with ample bottom padding to clear the bottom navigation bar comfortably -->
        <main class="flex-1 pt-3.5 sm:pt-6 pb-28 md:pb-12">
            <div class="mx-auto max-w-7xl px-3.5 sm:px-6 lg:px-8">
                <slot />
            </div>
        </main>

        <!-- 2. Mobile App Bottom Navigation Bar (Visible on mobile/tablet < md) -->
        <div class="md:hidden fixed bottom-0 left-0 right-0 z-50 bg-slate-900/95 backdrop-blur-xl border-t border-slate-800/90 px-4 pt-2 pb-[max(0.85rem,env(safe-area-inset-bottom))] flex items-center justify-around shadow-[0_-8px_25px_rgba(0,0,0,0.5)]">
            <!-- Dashboard Tab -->
            <Link
                :href="route('dashboard')"
                :class="[
                    'flex flex-col items-center justify-center py-1.5 px-4 rounded-2xl transition-all duration-200 active:scale-95',
                    route().current('dashboard')
                        ? 'bg-indigo-600/20 border border-indigo-500/35 text-indigo-400 font-bold'
                        : 'text-slate-400 hover:text-slate-200 border border-transparent'
                ]"
            >
                <span class="text-lg">📊</span>
                <span class="text-[10px] mt-0.5 font-medium tracking-tight">Dashboard</span>
            </Link>

            <!-- Pokédex Tab -->
            <Link
                :href="route('pokedex')"
                :class="[
                    'flex flex-col items-center justify-center py-1.5 px-4 rounded-2xl transition-all duration-200 active:scale-95',
                    route().current('pokedex')
                        ? 'bg-indigo-600/20 border border-indigo-500/35 text-indigo-400 font-bold'
                        : 'text-slate-400 hover:text-slate-200 border border-transparent'
                ]"
            >
                <span class="text-lg">📚</span>
                <span class="text-[10px] mt-0.5 font-medium tracking-tight">Pokédex</span>
            </Link>

            <!-- Profile Tab -->
            <Link
                :href="route('profile.edit')"
                :class="[
                    'flex flex-col items-center justify-center py-1.5 px-4 rounded-2xl transition-all duration-200 active:scale-95',
                    route().current('profile.edit')
                        ? 'bg-indigo-600/20 border border-indigo-500/35 text-indigo-400 font-bold'
                        : 'text-slate-400 hover:text-slate-200 border border-transparent'
                ]"
            >
                <span class="text-lg">👤</span>
                <span class="text-[10px] mt-0.5 font-medium tracking-tight">Profil</span>
            </Link>
        </div>
    </div>
</template>
