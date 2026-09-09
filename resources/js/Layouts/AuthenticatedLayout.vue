<script setup>
import { computed, ref } from 'vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import DonationModal from '@/Components/DonationModal.vue';
import InstallGuideModal from '@/Components/InstallGuideModal.vue';
import { useFullscreen } from '@/composables/useFullscreen';
import { Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
    hideNavigation: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || {});
const isDonationModalOpen = ref(false);
const { isFullscreen, isSupported, showInstallGuide, toggleFullscreen } = useFullscreen();
</script>

<template>
    <div
        class="min-h-[100dvh] bg-slate-950 text-slate-100 selection:bg-indigo-500 selection:text-white flex flex-col"
        :class="{ 'h-[100dvh] max-h-[100dvh] overflow-hidden': hideNavigation }"
    >
        <!-- 1. Top Navigation Bar (Desktop & Mobile Header) -->
        <nav
            v-if="!hideNavigation"
            class="sticky top-0 z-40 border-b border-slate-800/80 bg-slate-900/85 backdrop-blur-md"
        >
            <div class="mx-auto max-w-7xl px-3 sm:px-6 lg:px-8">
                <div class="flex h-14 sm:h-16 justify-between items-center">
                    <!-- Brand Logo Section -->
                    <div class="flex items-center">
                        <Link :href="route('dashboard')" class="flex items-center space-x-2.5 sm:space-x-3 group shrink-0">
                            <!-- Logo Icon (Direct Image without Border) -->
                            <img
                                src="/assets/images/logo.webp"
                                alt="VOCAB Logo"
                                class="w-8 h-8 sm:w-10 sm:h-10 object-contain group-hover:scale-105 transition-transform duration-300 shrink-0 drop-shadow-md"
                            />

                            <!-- Brand Name & Tagline -->
                            <div class="flex flex-col">
                                <span class="font-black text-base sm:text-xl tracking-tight text-transparent bg-clip-text bg-gradient-to-r from-cyan-400 via-purple-300 to-pink-400 leading-none">
                                    VOCAB
                                </span>
                                <span class="text-[8px] sm:text-[10px] uppercase font-bold tracking-wider text-slate-400 mt-0.5">
                                    Learn • Play • Master
                                </span>
                            </div>
                        </Link>

                        <!-- Desktop Main Navigation Menu -->
                        <div class="hidden lg:flex items-center space-x-1 ml-6 pl-6 border-l border-slate-800/80 text-xs font-semibold">
                            <Link
                                :href="route('dashboard')"
                                class="px-2.5 py-1.5 rounded-lg transition-colors"
                                :class="route().current('dashboard') ? 'text-indigo-400 bg-indigo-500/10 font-bold' : 'text-slate-400 hover:text-slate-200'"
                            >
                                Dashboard
                            </Link>
                            <Link
                                :href="route('learn.index')"
                                class="px-2.5 py-1.5 rounded-lg transition-colors"
                                :class="route().current('learn.*') ? 'text-indigo-400 bg-indigo-500/10 font-bold' : 'text-slate-400 hover:text-slate-200'"
                            >
                                Learn
                            </Link>
                            <Link
                                :href="route('games.spell-blaster')"
                                class="px-2.5 py-1.5 rounded-lg transition-colors"
                                :class="route().current('games.*') ? 'text-indigo-400 bg-indigo-500/10 font-bold' : 'text-slate-400 hover:text-slate-200'"
                            >
                                Spell Blaster
                            </Link>
                            <Link
                                :href="route('pokedex')"
                                class="px-2.5 py-1.5 rounded-lg transition-colors"
                                :class="route().current('pokedex') ? 'text-indigo-400 bg-indigo-500/10 font-bold' : 'text-slate-400 hover:text-slate-200'"
                            >
                                Pokédex
                            </Link>
                            <Link
                                :href="route('journals.index')"
                                class="px-2.5 py-1.5 rounded-lg transition-colors flex items-center space-x-1"
                                :class="route().current('journals.*') ? 'text-indigo-400 bg-indigo-500/10 font-bold' : 'text-slate-400 hover:text-slate-200'"
                            >
                                <span>📝</span>
                                <span>Jurnal</span>
                            </Link>
                        </div>
                    </div>

                    <!-- Right Side: Gamification Stats & Actions -->
                    <div class="flex items-center space-x-1.5 sm:space-x-2.5">
                        <!-- Fullscreen Toggle Button (Always visible) -->
                        <button
                            type="button"
                            @click="toggleFullscreen"
                            class="flex items-center justify-center h-7 w-7 sm:h-8 sm:w-8 rounded-full bg-slate-800/80 border border-slate-700/80 text-slate-300 hover:text-white hover:border-slate-500 hover:bg-slate-700 active:scale-95 transition-all text-xs shrink-0 cursor-pointer"
                            :title="isFullscreen ? 'Keluar Layar Penuh' : 'Mode Layar Penuh (Fullscreen)'"
                            aria-label="Toggle Fullscreen"
                        >
                            <svg v-if="!isFullscreen" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3" />
                            </svg>
                            <svg v-else class="w-3.5 h-3.5 text-cyan-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M8 3v3a2 2 0 0 1-2 2H3m18 0h-3a2 2 0 0 1-2-2V3m0 18v-3a2 2 0 0 1 2-2h3M3 16h3a2 2 0 0 1 2 2v3" />
                            </svg>
                        </button>

                        <!-- Support / Traktir Kopi Button -->
                        <button
                            type="button"
                            @click="isDonationModalOpen = true"
                            class="flex items-center space-x-1 sm:space-x-1.5 px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-full bg-gradient-to-r from-pink-500/15 via-rose-500/15 to-purple-500/15 border border-pink-500/30 text-pink-300 hover:text-white hover:border-pink-500/60 hover:shadow-lg hover:shadow-pink-500/20 active:scale-95 transition-all duration-200 text-xs font-semibold shrink-0 cursor-pointer group"
                            title="Traktir Kopi / Dukung VOCAB"
                        >
                            <span class="group-hover:scale-110 transition-transform duration-200">💖</span>
                            <span class="hidden sm:inline">Dukung</span>
                        </button>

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

                        <!-- Super Admin / Admin Button (Desktop & Mobile) -->
                        <Link
                            v-if="user.role === 'super_admin' || user.role === 'admin'"
                            :href="route('admin.users.index')"
                            class="hidden sm:flex items-center space-x-1.5 px-3 py-1 rounded-full text-xs font-bold transition-all shrink-0"
                            :class="route().current('admin.*')
                                ? 'bg-purple-600 text-white shadow-md shadow-purple-600/30 border border-purple-400'
                                : 'bg-purple-500/15 border border-purple-500/30 text-purple-300 hover:bg-purple-500/25 hover:text-white'"
                            title="Panel Manajemen Akun & Pengguna"
                        >
                            <span>👑</span>
                            <span>Kelola Akun</span>
                        </Link>

                        <Link
                            v-if="user.role === 'super_admin' || user.role === 'admin'"
                            :href="route('admin.users.index')"
                            class="flex sm:hidden items-center justify-center h-7 w-7 rounded-full text-xs shrink-0 transition-all"
                            :class="route().current('admin.*')
                                ? 'bg-purple-600 text-white shadow-md border border-purple-400'
                                : 'bg-purple-500/20 border border-purple-500/40 text-purple-300'"
                            title="Kelola Akun"
                        >
                            <span>👑</span>
                        </Link>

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
                                    <div
                                        v-if="user.role === 'super_admin' || user.role === 'admin'"
                                        class="px-4 py-1.5 border-b border-slate-700/60 text-[10px] font-bold uppercase tracking-wider text-purple-400"
                                    >
                                        {{ user.role === 'super_admin' ? '👑 Super Admin' : '🛡️ Admin' }}
                                    </div>
                                    <DropdownLink
                                        v-if="user.role === 'super_admin' || user.role === 'admin'"
                                        :href="route('admin.users.index')"
                                    >
                                        👥 Kelola Pengguna
                                    </DropdownLink>
                                    <DropdownLink :href="route('journals.index')"> 📝 Jurnal Harian </DropdownLink>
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
        <header v-if="!hideNavigation && $slots.header" class="bg-slate-900/40 border-b border-slate-800/40 py-3 sm:py-6">
            <div class="mx-auto max-w-7xl px-3 sm:px-6 lg:px-8">
                <slot name="header" />
            </div>
        </header>

        <!-- Main Page Content -->
        <main
            :class="hideNavigation
                ? 'flex-1 flex flex-col min-h-0 overflow-hidden p-0'
                : 'flex-1 pt-3.5 sm:pt-6 pb-28 md:pb-12'"
        >
            <div
                :class="hideNavigation
                    ? 'h-full w-full flex flex-col min-h-0'
                    : 'mx-auto max-w-7xl px-3.5 sm:px-6 lg:px-8'"
            >
                <slot />
            </div>
        </main>

        <!-- 2. Mobile App Bottom Navigation Bar (Visible on mobile/tablet < md) -->
        <div
            v-if="!hideNavigation"
            class="md:hidden fixed bottom-0 left-0 right-0 z-50 bg-slate-900/95 backdrop-blur-xl border-t border-slate-800/90 px-1 sm:px-2 pt-1.5 pb-[max(0.75rem,env(safe-area-inset-bottom))] grid grid-cols-6 gap-0.5 sm:gap-1 shadow-[0_-8px_25px_rgba(0,0,0,0.5)]"
        >
            <!-- Dashboard Tab -->
            <Link
                :href="route('dashboard')"
                :class="[
                    'flex flex-col items-center justify-center py-1.5 px-0.5 rounded-xl transition-all duration-200 active:scale-95',
                    route().current('dashboard')
                        ? 'bg-indigo-600/20 border border-indigo-500/35 text-indigo-400 font-bold'
                        : 'text-slate-400 hover:text-slate-200 border border-transparent'
                ]"
            >
                <span class="text-base sm:text-lg">📊</span>
                <span class="text-[9px] sm:text-[10px] mt-0.5 font-medium tracking-tight truncate max-w-full text-center">Dash</span>
            </Link>

            <!-- Learn Tab -->
            <Link
                :href="route('learn.index')"
                :class="[
                    'flex flex-col items-center justify-center py-1.5 px-0.5 rounded-xl transition-all duration-200 active:scale-95',
                    route().current('learn.*')
                        ? 'bg-indigo-600/20 border border-indigo-500/35 text-indigo-400 font-bold'
                        : 'text-slate-400 hover:text-slate-200 border border-transparent'
                ]"
            >
                <span class="text-base sm:text-lg">📖</span>
                <span class="text-[9px] sm:text-[10px] mt-0.5 font-medium tracking-tight truncate max-w-full text-center">Learn</span>
            </Link>

            <!-- Spell Blaster Tab -->
            <Link
                :href="route('games.spell-blaster')"
                :class="[
                    'flex flex-col items-center justify-center py-1.5 px-0.5 rounded-xl transition-all duration-200 active:scale-95',
                    route().current('games.*')
                        ? 'bg-indigo-600/20 border border-indigo-500/35 text-indigo-400 font-bold'
                        : 'text-slate-400 hover:text-slate-200 border border-transparent'
                ]"
            >
                <span class="text-base sm:text-lg">⚡</span>
                <span class="text-[9px] sm:text-[10px] mt-0.5 font-medium tracking-tight truncate max-w-full text-center">Spell</span>
            </Link>

            <!-- Pokédex Tab -->
            <Link
                :href="route('pokedex')"
                :class="[
                    'flex flex-col items-center justify-center py-1.5 px-0.5 rounded-xl transition-all duration-200 active:scale-95',
                    route().current('pokedex')
                        ? 'bg-indigo-600/20 border border-indigo-500/35 text-indigo-400 font-bold'
                        : 'text-slate-400 hover:text-slate-200 border border-transparent'
                ]"
            >
                <span class="text-base sm:text-lg">📚</span>
                <span class="text-[9px] sm:text-[10px] mt-0.5 font-medium tracking-tight truncate max-w-full text-center">Pokédex</span>
            </Link>

            <!-- Jurnal Tab -->
            <Link
                :href="route('journals.index')"
                :class="[
                    'flex flex-col items-center justify-center py-1.5 px-0.5 rounded-xl transition-all duration-200 active:scale-95',
                    route().current('journals.*')
                        ? 'bg-indigo-600/20 border border-indigo-500/35 text-indigo-400 font-bold'
                        : 'text-slate-400 hover:text-slate-200 border border-transparent'
                ]"
            >
                <span class="text-base sm:text-lg">📝</span>
                <span class="text-[9px] sm:text-[10px] mt-0.5 font-medium tracking-tight truncate max-w-full text-center">Jurnal</span>
            </Link>

            <!-- Profile Tab -->
            <Link
                :href="route('profile.edit')"
                :class="[
                    'flex flex-col items-center justify-center py-1.5 px-0.5 rounded-xl transition-all duration-200 active:scale-95',
                    route().current('profile.edit')
                        ? 'bg-indigo-600/20 border border-indigo-500/35 text-indigo-400 font-bold'
                        : 'text-slate-400 hover:text-slate-200 border border-transparent'
                ]"
            >
                <span class="text-base sm:text-lg">👤</span>
                <span class="text-[9px] sm:text-[10px] mt-0.5 font-medium tracking-tight truncate max-w-full text-center">Profil</span>
            </Link>
        </div>

        <!-- Donation Modal Component -->
        <DonationModal :show="isDonationModalOpen" @close="isDonationModalOpen = false" />

        <!-- PWA / Fullscreen Install Guide Modal -->
        <InstallGuideModal :show="showInstallGuide" @close="showInstallGuide = false" />
    </div>
</template>

