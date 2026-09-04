<script setup>
import { ref } from 'vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const showingNavigationDropdown = ref(false);
</script>

<template>
    <div class="min-h-screen bg-slate-950 text-slate-100 selection:bg-indigo-500 selection:text-white">
        <!-- Top Navigation Bar with Glassmorphism -->
        <nav class="sticky top-0 z-40 border-b border-slate-800/80 bg-slate-900/75 backdrop-blur-md">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex h-16 justify-between items-center">
                    <div class="flex items-center space-x-4 sm:space-x-8">
                        <!-- App Brand Logo -->
                        <Link :href="route('dashboard')" class="flex items-center space-x-2.5 group">
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-600 via-purple-600 to-pink-500 p-0.5 shadow-lg shadow-indigo-500/20 group-hover:scale-105 transition-transform duration-200">
                                <div class="w-full h-full bg-slate-950 rounded-[10px] flex items-center justify-center">
                                    <span class="font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 to-purple-300 text-base">OX</span>
                                </div>
                            </div>
                            <div class="flex flex-col">
                                <span class="font-bold text-base tracking-tight text-white group-hover:text-indigo-300 transition-colors">
                                    Oxford <span class="text-indigo-400 font-black">3000</span>
                                </span>
                                <span class="text-[10px] uppercase font-semibold tracking-wider text-slate-400">Indo Learner</span>
                            </div>
                        </Link>

                        <!-- Primary Nav Links -->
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

                    <!-- Gamification Quick Stats & User Menu -->
                    <div class="hidden sm:flex sm:items-center sm:space-x-3">
                        <!-- Level Badge -->
                        <div class="flex items-center space-x-1.5 px-3 py-1 rounded-full bg-indigo-500/10 border border-indigo-500/20 text-indigo-300 text-xs font-semibold" title="Level Pengguna">
                            <span>🛡️</span>
                            <span>Lv. {{ page.props.auth.user.level || 1 }}</span>
                        </div>

                        <!-- XP Badge -->
                        <div class="flex items-center space-x-1.5 px-3 py-1 rounded-full bg-amber-500/10 border border-amber-500/20 text-amber-300 text-xs font-semibold" title="Total XP">
                            <span>⭐</span>
                            <span>{{ (page.props.auth.user.xp || 0).toLocaleString() }} XP</span>
                        </div>

                        <!-- Streak Flame -->
                        <div class="flex items-center space-x-1.5 px-3 py-1 rounded-full bg-orange-500/10 border border-orange-500/20 text-orange-400 text-xs font-bold" title="Daily Streak">
                            <span>🔥</span>
                            <span>{{ page.props.auth.user.streak_count || 0 }} Hari</span>
                        </div>

                        <!-- User Profile Dropdown -->
                        <div class="relative ms-2">
                            <Dropdown align="right" width="48">
                                <template #trigger>
                                    <button
                                        type="button"
                                        class="inline-flex items-center rounded-lg border border-slate-700/60 bg-slate-800/80 px-3 py-1.5 text-xs font-medium text-slate-300 transition-colors hover:bg-slate-700 hover:text-white focus:outline-none"
                                    >
                                        {{ page.props.auth.user.name }}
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

                    <!-- Mobile Hamburger -->
                    <div class="-me-2 flex items-center sm:hidden">
                        <button
                            @click="showingNavigationDropdown = !showingNavigationDropdown"
                            class="inline-flex items-center justify-center p-2 rounded-md text-slate-400 hover:text-white hover:bg-slate-800 focus:outline-none"
                        >
                            <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path :class="{ hidden: showingNavigationDropdown, 'inline-flex': !showingNavigationDropdown }" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                                <path :class="{ hidden: !showingNavigationDropdown, 'inline-flex': showingNavigationDropdown }" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Responsive Navigation Menu -->
            <div :class="{ block: showingNavigationDropdown, hidden: !showingNavigationDropdown }" class="sm:hidden border-b border-slate-800 bg-slate-900 px-4 pt-2 pb-4 space-y-2">
                <ResponsiveNavLink :href="route('dashboard')" :active="route().current('dashboard')">
                    📊 Dashboard
                </ResponsiveNavLink>
                <ResponsiveNavLink :href="route('pokedex')" :active="route().current('pokedex')">
                    📚 Pokédex Kata
                </ResponsiveNavLink>

                <!-- Mobile Stats Bar -->
                <div class="flex items-center justify-between pt-3 border-t border-slate-800 text-xs">
                    <span class="text-indigo-300 font-medium">🛡️ Lv. {{ page.props.auth.user.level || 1 }}</span>
                    <span class="text-amber-300 font-medium">⭐ {{ page.props.auth.user.xp || 0 }} XP</span>
                    <span class="text-orange-400 font-bold">🔥 {{ page.props.auth.user.streak_count || 0 }} Hari</span>
                </div>

                <div class="pt-3 border-t border-slate-800">
                    <ResponsiveNavLink :href="route('profile.edit')"> Profil </ResponsiveNavLink>
                    <ResponsiveNavLink :href="route('logout')" method="post" as="button"> Keluar </ResponsiveNavLink>
                </div>
            </div>
        </nav>

        <!-- Page Heading if provided -->
        <header v-if="$slots.header" class="bg-slate-900/40 border-b border-slate-800/40 py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <slot name="header" />
            </div>
        </header>

        <!-- Main Page Content -->
        <main class="py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <slot />
            </div>
        </main>
    </div>
</template>
