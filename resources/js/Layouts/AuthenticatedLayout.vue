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
                    <!-- Brand Logo -->
                    <div class="flex items-center space-x-2 sm:space-x-8">
                        <Link :href="route('dashboard')" class="flex items-center space-x-2 sm:space-x-2.5 group">
                            <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-gradient-to-tr from-indigo-600 via-purple-600 to-pink-500 p-0.5 shadow-lg shadow-indigo-500/20 group-hover:scale-105 transition-transform duration-200 shrink-0">
                                <div class="w-full h-full bg-slate-950 rounded-[10px] flex items-center justify-center">
                                    <span class="font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 to-purple-300 text-xs sm:text-base">OX</span>
                                </div>
                            </div>
                            <div class="flex flex-col">
                                <span class="font-bold text-xs sm:text-base tracking-tight text-white group-hover:text-indigo-300 transition-colors leading-tight">
                                    Oxford <span class="text-indigo-400 font-black">3000</span>
                                </span>
                                <span class="text-[8px] sm:text-[10px] uppercase font-semibold tracking-wider text-slate-400 hidden xs:inline">Indo Learner</span>
                            </div>
                        </Link>

                        <!-- Primary Desktop Nav Links -->
                        <div class="hidden sm:flex sm:items-center sm:space-x-2">
                            <NavLink
                                :href="route('dashboard')"
                                :active="route().current('dashboard')"
                                class="px-3.5 py-2 rounded-lg text-sm font-medium transition-colors"
                            >
                                📊 Dashboard
                            </NavLink>
                            <NavLink
                                :href="route('pokedex')"
                                :active="route().current('pokedex')"
                                class="px-3.5 py-2 rounded-lg text-sm font-medium transition-colors"
                            >
                                📚 Pokédex Kata
                            </NavLink>
                        </div>
                    </div>

                    <!-- Right Side: Gamification Stats (Visible on Both Desktop & Mobile Header) -->
                    <div class="flex items-center space-x-1.5 sm:space-x-3">
                        <!-- Streak Flame -->
                        <div class="flex items-center space-x-1 sm:space-x-1.5 px-2 sm:px-3 py-0.5 sm:py-1 rounded-full bg-orange-500/10 border border-orange-500/20 text-orange-400 text-[11px] sm:text-xs font-bold" title="Daily Streak">
                            <span>🔥</span>
                            <span>{{ user.streak_count || 0 }}<span class="hidden sm:inline"> Hari</span></span>
                        </div>

                        <!-- XP Badge -->
                        <div class="flex items-center space-x-1 sm:space-x-1.5 px-2 sm:px-3 py-0.5 sm:py-1 rounded-full bg-amber-500/10 border border-amber-500/20 text-amber-300 text-[11px] sm:text-xs font-semibold" title="Total XP">
                            <span>⭐</span>
                            <span>{{ (user.xp || 0).toLocaleString() }}<span class="hidden sm:inline"> XP</span></span>
                        </div>

                        <!-- Level Badge (Desktop only) -->
                        <div class="hidden md:flex items-center space-x-1.5 px-3 py-1 rounded-full bg-indigo-500/10 border border-indigo-500/20 text-indigo-300 text-xs font-semibold" title="Level Pengguna">
                            <span>🛡️</span>
                            <span>Lv. {{ user.level || 1 }}</span>
                        </div>

                        <!-- Desktop Profile Dropdown -->
                        <div class="hidden sm:block relative ms-2">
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
        <main class="flex-1 pt-3.5 sm:pt-6 pb-36 sm:pb-16">
            <div class="mx-auto max-w-7xl px-3.5 sm:px-6 lg:px-8">
                <slot />
            </div>
        </main>

        <!-- 2. Mobile App Bottom Navigation Bar (With proper safe area & generous vertical padding) -->
        <div class="sm:hidden fixed bottom-0 left-0 right-0 z-50 bg-slate-900/95 backdrop-blur-xl border-t border-slate-800/90 px-4 pt-2 pb-[max(0.85rem,env(safe-area-inset-bottom))] flex items-center justify-around shadow-[0_-8px_25px_rgba(0,0,0,0.5)]">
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
