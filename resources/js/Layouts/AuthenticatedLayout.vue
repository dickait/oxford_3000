<script setup>
import { computed, ref, onMounted, watch } from 'vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import DonationModal from '@/Components/DonationModal.vue';
import InstallGuideModal from '@/Components/InstallGuideModal.vue';
import { useFullscreen } from '@/composables/useFullscreen';
import { Link, usePage, router } from '@inertiajs/vue3';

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

// Sidebar State (Desktop Collapsible)
const isSidebarCollapsed = ref(false);
// Mobile Slide-Over Drawer State (< md)
const isMobileDrawerOpen = ref(false);

onMounted(() => {
    try {
        const saved = localStorage.getItem('vocab_sidebar_collapsed');
        if (saved !== null) {
            isSidebarCollapsed.value = saved === 'true';
        }
    } catch (e) {
        // Safe fallback jika localStorage diblokir browser
    }
});

const toggleSidebar = () => {
    isSidebarCollapsed.value = !isSidebarCollapsed.value;
    try {
        localStorage.setItem('vocab_sidebar_collapsed', isSidebarCollapsed.value ? 'true' : 'false');
    } catch (e) {}
};

// Menutup drawer mobile secara otomatis saat berpindah halaman
router.on('finish', () => {
    isMobileDrawerOpen.value = false;
});

// Submenu accordion state (e.g. TOEFL ITP Level 1 -> Level 2 -> Level 3)
const openSubmenus = ref(new Set(['TOEFL ITP', 'Theory Codex', 'Latihan Soal']));

const toggleSubmenu = (name) => {
    if (openSubmenus.value.has(name)) {
        openSubmenus.value.delete(name);
    } else {
        openSubmenus.value.add(name);
    }
};

const currentUrl = computed(() => page.url || '');

const isUrlActive = (routeName, pathPrefix = null) => {
    const url = currentUrl.value;
    if (pathPrefix && (url === pathPrefix || url.startsWith(pathPrefix + '?') || url.startsWith(pathPrefix + '/'))) {
        return true;
    }
    try {
        return route().current(routeName);
    } catch (e) {
        return false;
    }
};

const isLevelActive = (item) => {
    if (!item) return false;
    if (item.active) return true;
    if (item.children && Array.isArray(item.children)) {
        return item.children.some(child => isLevelActive(child));
    }
    return false;
};

watch(
    () => currentUrl.value,
    (url) => {
        if (url.startsWith('/toefl/theory')) {
            openSubmenus.value.add('TOEFL ITP');
            openSubmenus.value.add('Theory Codex');
        } else if (url.startsWith('/toefl/practice')) {
            openSubmenus.value.add('TOEFL ITP');
            openSubmenus.value.add('Latihan Soal');
        }
    },
    { immediate: true }
);

// Daftar Menu Navigasi Berdasarkan Tiga Pilar Brand VOCAB
const navGroups = computed(() => [
    {
        id: 'main',
        label: 'Utama',
        items: [
            {
                name: 'Dashboard',
                route: 'dashboard',
                active: route().current('dashboard'),
                icon: '📊',
                description: 'Ringkasan belajar & streak',
            },
        ],
    },
    {
        id: 'learn',
        label: 'Pilar Learn',
        items: [
            {
                name: 'Fondasi Bahasa Inggris',
                route: 'foundations.index',
                active: route().current('foundations.*'),
                icon: '🌱',
                description: '18 Bab pola dasar bahasa Inggris',
                badge: 'Baru',
                badgeColor: 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40',
            },
            {
                name: 'Belajar Kosakata',
                route: 'learn.index',
                active: route().current('learn.*'),
                icon: '📖',
                description: 'Flashcard 3D & SRS Leitner',
            },
            {
                name: 'Pokédex',
                route: 'pokedex',
                active: route().current('pokedex'),
                icon: '📚',
                description: 'Koleksi penguasaan kata',
            },
            {
                name: 'Jurnal Praktik',
                route: 'journals.index',
                active: route().current('journals.*'),
                icon: '📝',
                description: 'Catatan kalimat harian',
            },
        ],
    },
    {
        id: 'play',
        label: 'Pilar Play',
        items: [
            {
                name: 'Spell Blaster',
                route: 'games.spell-blaster',
                active: route().current('games.*'),
                icon: '⚡',
                description: 'Arcade tebak huruf cepat',
                badge: 'Arcade',
                badgeColor: 'bg-amber-500/20 text-amber-300 border-amber-500/40',
            },
        ],
    },
    {
        id: 'master',
        label: 'Pilar Master',
        items: [
            {
                name: 'TOEFL ITP',
                icon: '🎓',
                badge: 'ITP',
                badgeColor: 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40',
                children: [
                    {
                        name: 'Theory Codex',
                        icon: '🏛️',
                        children: [
                            {
                                name: 'Listening',
                                route: null,
                                active: false,
                                icon: '🎧',
                                badge: 'Segera',
                                badgeColor: 'bg-slate-800 text-slate-400 border-slate-700',
                            },
                            {
                                name: 'Structure & Written',
                                route: 'toefl.theory.structure',
                                active: isUrlActive('toefl.theory.*', '/toefl/theory/structure'),
                                icon: '✍️',
                                badge: 'Section 2',
                                badgeColor: 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40',
                            },
                            {
                                name: 'Reading',
                                route: null,
                                active: false,
                                icon: '📖',
                                badge: 'Segera',
                                badgeColor: 'bg-slate-800 text-slate-400 border-slate-700',
                            },
                        ],
                    },
                    {
                        name: 'Latihan Soal',
                        icon: '🎯',
                        children: [
                            {
                                name: 'Listening',
                                route: null,
                                active: false,
                                icon: '🎧',
                                badge: 'Segera',
                                badgeColor: 'bg-slate-800 text-slate-400 border-slate-700',
                            },
                            {
                                name: 'Structure & Written',
                                route: 'toefl.practice.structure',
                                active: isUrlActive('toefl.practice.*', '/toefl/practice/structure'),
                                icon: '✍️',
                                badge: 'Drill',
                                badgeColor: 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40',
                            },
                            {
                                name: 'Reading',
                                route: null,
                                active: false,
                                icon: '📖',
                                badge: 'Segera',
                                badgeColor: 'bg-slate-800 text-slate-400 border-slate-700',
                            },
                        ],
                    },
                ],
            },
            {
                name: 'IELTS Preparation',
                route: null,
                active: false,
                icon: '🌐',
                description: 'Academic & General Training',
                badge: 'Segera',
                badgeColor: 'bg-slate-800 text-slate-400 border-slate-700',
            },
        ],
    },
    ...(user.value.role === 'super_admin' || user.value.role === 'admin' ? [
        {
            id: 'admin',
            label: 'Manajemen',
            items: [
                {
                    name: 'Kelola Pengguna',
                    route: 'admin.users.index',
                    active: route().current('admin.*'),
                    icon: '👥',
                    description: 'Access control & akun',
                    badge: user.value.role === 'super_admin' ? 'Super' : 'Admin',
                    badgeColor: 'bg-purple-500/20 text-purple-300 border-purple-500/40',
                },
            ],
        }
    ] : []),
]);
</script>

<template>
    <div
        class="min-h-[100dvh] bg-slate-950 text-slate-100 selection:bg-indigo-500 selection:text-white flex flex-col"
        :class="{ 'h-[100dvh] max-h-[100dvh] overflow-hidden': hideNavigation }"
    >
        <!-- ================================================================= -->
        <!-- 1. DESKTOP COLLAPSIBLE SIDEBAR (Tampil di layar >= md)            -->
        <!-- ================================================================= -->
        <aside
            v-if="!hideNavigation"
            class="hidden md:flex fixed inset-y-0 left-0 z-40 flex-col bg-slate-900/95 border-r border-slate-800/80 backdrop-blur-xl transition-all duration-300 ease-in-out shadow-2xl shadow-black/40 select-none"
            :class="isSidebarCollapsed ? 'w-20' : 'w-64'"
        >
            <!-- Sidebar Header: Brand Logo & Toggle Button -->
            <div class="h-16 flex items-center px-4 border-b border-slate-800/80 justify-between shrink-0">
                <Link
                    :href="route('dashboard')"
                    class="flex items-center space-x-3 group overflow-hidden focus:outline-none"
                    :title="isSidebarCollapsed ? 'VOCAB — Learn • Play • Master' : ''"
                >
                    <img
                        src="/assets/images/logo.webp"
                        alt="VOCAB Logo"
                        class="w-9 h-9 object-contain shrink-0 group-hover:scale-105 transition-transform duration-300 drop-shadow-md"
                    />

                    <!-- Brand Text (Otomatis tersembunyi saat collapsed) -->
                    <div
                        v-show="!isSidebarCollapsed"
                        class="flex flex-col whitespace-nowrap transition-opacity duration-200"
                    >
                        <span class="font-black text-lg tracking-tight text-transparent bg-clip-text bg-gradient-to-r from-cyan-400 via-purple-300 to-pink-400 leading-none">
                            VOCAB
                        </span>
                        <span class="text-[9px] uppercase font-bold tracking-wider text-slate-400 mt-0.5">
                            Learn • Play • Master
                        </span>
                    </div>
                </Link>

                <!-- Tombol Collapse di Header (Saat Expanded) -->
                <button
                    v-if="!isSidebarCollapsed"
                    type="button"
                    @click="toggleSidebar"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800/80 transition-colors focus:outline-none cursor-pointer"
                    title="Kecilkan Menu Sidebar"
                    aria-label="Collapse Sidebar"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                    </svg>
                </button>
            </div>

            <!-- Sidebar Navigation Body (Scrollable, scrollbar disembunyikan) -->
            <div class="flex-1 overflow-y-auto overflow-x-hidden p-3 space-y-5 no-scrollbar">
                <div v-for="group in navGroups" :key="group.id" class="space-y-1">
                    <!-- Group Header Label -->
                    <div
                        v-if="!isSidebarCollapsed"
                        class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 px-3 pt-1 pb-0.5"
                    >
                        {{ group.label }}
                    </div>
                    <!-- Garis pembatas halus saat collapsed -->
                    <div v-else class="h-px bg-slate-800/60 my-2 mx-2" />

                    <!-- Group Menu Items -->
                    <div class="space-y-1">
                        <template v-for="item in group.items" :key="item.name">
                            <!-- Menu dengan Submenu (Level 1 Parent -> Level 2 Children) -->
                            <div v-if="item.children" class="space-y-1">
                                <!-- Trigger Parent (Collapsible) -->
                                <button
                                    type="button"
                                    @click="isSidebarCollapsed ? (isSidebarCollapsed = false, openSubmenus.add(item.name)) : toggleSubmenu(item.name)"
                                    class="w-full flex items-center rounded-xl transition-all duration-200 group relative text-left"
                                    :class="[
                                        isSidebarCollapsed ? 'justify-center p-2.5' : 'px-3 py-2 space-x-3',
                                        isLevelActive(item)
                                            ? 'bg-gradient-to-r from-cyan-600/20 via-indigo-600/15 to-transparent border-l-2 border-cyan-400 text-cyan-300 font-bold shadow-sm shadow-cyan-500/10'
                                            : 'text-slate-400 hover:text-slate-100 hover:bg-slate-800/60 border-l-2 border-transparent font-medium'
                                    ]"
                                    :title="isSidebarCollapsed ? `${item.name} (${item.children.length} menu)` : ''"
                                >
                                    <span class="text-lg shrink-0 group-hover:scale-110 transition-transform duration-200">
                                        {{ item.icon }}
                                    </span>

                                    <div v-show="!isSidebarCollapsed" class="flex-1 min-w-0 flex items-center justify-between">
                                        <span class="text-xs truncate">{{ item.name }}</span>
                                        <div class="flex items-center gap-1.5">
                                            <span
                                                v-if="item.badge"
                                                class="text-[9px] px-1.5 py-0.2 rounded-full border font-bold uppercase tracking-wider"
                                                :class="item.badgeColor || 'bg-slate-800 text-slate-300 border-slate-700'"
                                            >
                                                {{ item.badge }}
                                            </span>
                                            <svg
                                                class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200"
                                                :class="{ 'rotate-90 text-cyan-300': openSubmenus.has(item.name) }"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </div>
                                    </div>
                                </button>

                                <!-- Level 2 Children (Indented with Guide Line) -->
                                <div
                                    v-if="!isSidebarCollapsed && openSubmenus.has(item.name)"
                                    class="ml-4 pl-2 border-l border-slate-800/80 space-y-1 my-1"
                                >
                                    <template v-for="child in item.children" :key="child.name">
                                        <!-- Level 2 dengan Submenu (Level 3) -->
                                        <div v-if="child.children" class="space-y-0.5">
                                            <button
                                                type="button"
                                                @click="toggleSubmenu(child.name)"
                                                class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs transition-all duration-200 group text-left"
                                                :class="isLevelActive(child)
                                                    ? 'bg-cyan-500/15 text-cyan-300 font-bold border-l-2 border-cyan-400/80 shadow-sm'
                                                    : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40 border-l-2 border-transparent font-medium'"
                                            >
                                                <div class="flex items-center space-x-2 truncate">
                                                    <span class="text-sm shrink-0">{{ child.icon }}</span>
                                                    <span class="truncate text-xs">{{ child.name }}</span>
                                                </div>
                                                <svg
                                                    class="w-3 h-3 text-slate-500 transition-transform duration-200 shrink-0"
                                                    :class="{ 'rotate-90 text-cyan-300': openSubmenus.has(child.name) }"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    viewBox="0 0 24 24"
                                                >
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                                </svg>
                                            </button>

                                            <!-- Level 3 Children Container -->
                                            <div
                                                v-if="openSubmenus.has(child.name)"
                                                class="ml-3 pl-2 border-l border-slate-800/60 space-y-0.5 my-0.5"
                                            >
                                                <template v-for="sub in child.children" :key="sub.name">
                                                    <Link
                                                        v-if="sub.route"
                                                        :href="route(sub.route)"
                                                        class="flex items-center justify-between px-2.5 py-1.5 rounded-md text-[11px] transition-all duration-200 group"
                                                        :class="sub.active
                                                            ? 'bg-gradient-to-r from-cyan-500/30 via-cyan-600/20 to-transparent border-l-2 border-cyan-400 text-white font-black shadow-md shadow-cyan-500/20'
                                                            : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50 border-l-2 border-transparent font-medium'"
                                                    >
                                                        <div class="flex items-center space-x-1.5 truncate">
                                                            <span class="text-xs shrink-0">{{ sub.icon }}</span>
                                                            <span class="truncate">{{ sub.name }}</span>
                                                        </div>
                                                        <div class="flex items-center gap-1.5 shrink-0">
                                                            <span v-if="sub.active" class="w-1.5 h-1.5 rounded-full bg-cyan-400 shadow-sm shadow-cyan-400 animate-pulse"></span>
                                                            <span
                                                                v-if="sub.badge"
                                                                class="text-[8px] px-1 py-0.2 rounded-full border font-bold uppercase tracking-wider shrink-0"
                                                                :class="sub.badgeColor || 'bg-slate-800 text-slate-300 border-slate-700'"
                                                            >
                                                                {{ sub.badge }}
                                                            </span>
                                                        </div>
                                                    </Link>

                                                    <div
                                                        v-else
                                                        class="flex items-center justify-between px-2.5 py-1.5 rounded-md text-[11px] text-slate-500 opacity-60 cursor-not-allowed select-none"
                                                        :title="`${sub.name} (Segera)`"
                                                    >
                                                        <div class="flex items-center space-x-1.5 truncate">
                                                            <span class="text-xs shrink-0">{{ sub.icon }}</span>
                                                            <span class="truncate">{{ sub.name }}</span>
                                                        </div>
                                                        <span
                                                            v-if="sub.badge"
                                                            class="text-[8px] px-1 py-0.2 rounded-full border font-bold uppercase tracking-wider shrink-0"
                                                            :class="sub.badgeColor || 'bg-slate-800 text-slate-400 border-slate-700'"
                                                        >
                                                            {{ sub.badge }}
                                                        </span>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>

                                        <!-- Level 2 Direct Link (jika tidak ada children) -->
                                        <Link
                                            v-else-if="child.route"
                                            :href="route(child.route)"
                                            class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs transition-all duration-200 group"
                                            :class="child.active
                                                ? 'bg-gradient-to-r from-cyan-500/20 to-transparent border-l-2 border-cyan-400 text-cyan-200 font-bold'
                                                : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50 border-l-2 border-transparent font-medium'"
                                        >
                                            <div class="flex items-center space-x-2 truncate">
                                                <span class="text-sm shrink-0">{{ child.icon }}</span>
                                                <span class="truncate text-[11px]">{{ child.name }}</span>
                                            </div>
                                            <span
                                                v-if="child.badge"
                                                class="text-[8px] px-1.5 py-0.2 rounded-full border font-bold uppercase tracking-wider shrink-0"
                                                :class="child.badgeColor || 'bg-slate-800 text-slate-300 border-slate-700'"
                                            >
                                                {{ child.badge }}
                                            </span>
                                        </Link>
                                    </template>
                                </div>
                            </div>

                            <!-- Link Aktif / Navigable (Level 1 Standalone) -->
                            <Link
                                v-else-if="item.route"
                                :href="route(item.route)"
                                class="flex items-center rounded-xl transition-all duration-200 group relative"
                                :class="[
                                    isSidebarCollapsed ? 'justify-center p-2.5' : 'px-3 py-2 space-x-3',
                                    item.active
                                        ? 'bg-gradient-to-r from-indigo-600/25 via-purple-600/20 to-transparent border-l-2 border-indigo-400 text-white font-bold shadow-sm shadow-indigo-500/10'
                                        : 'text-slate-400 hover:text-slate-100 hover:bg-slate-800/60 border-l-2 border-transparent font-medium'
                                ]"
                                :title="isSidebarCollapsed ? `${item.name} — ${item.description || ''}` : ''"
                            >
                                <span class="text-lg shrink-0 group-hover:scale-110 transition-transform duration-200">
                                    {{ item.icon }}
                                </span>

                                <div v-show="!isSidebarCollapsed" class="flex-1 min-w-0 flex items-center justify-between">
                                    <span class="text-xs truncate">{{ item.name }}</span>
                                    <span
                                        v-if="item.badge"
                                        class="text-[9px] px-1.5 py-0.2 rounded-full border font-bold uppercase tracking-wider"
                                        :class="item.badgeColor || 'bg-slate-800 text-slate-300 border-slate-700'"
                                    >
                                        {{ item.badge }}
                                    </span>
                                </div>
                            </Link>

                            <!-- Item Non-Aktif / Segera Datang -->
                            <div
                                v-else
                                class="flex items-center rounded-xl opacity-60 cursor-not-allowed group relative"
                                :class="isSidebarCollapsed ? 'justify-center p-2.5' : 'px-3 py-2 space-x-3 text-slate-500'"
                                :title="`${item.name} (${item.badge || 'Segera Datang'})`"
                            >
                                <span class="text-lg shrink-0">{{ item.icon }}</span>
                                <div v-show="!isSidebarCollapsed" class="flex-1 min-w-0 flex items-center justify-between">
                                    <span class="text-xs truncate text-slate-400">{{ item.name }}</span>
                                    <span
                                        v-if="item.badge"
                                        class="text-[9px] px-1.5 py-0.2 rounded-full border font-bold uppercase tracking-wider"
                                        :class="item.badgeColor || 'bg-slate-800 text-slate-400 border-slate-700'"
                                    >
                                        {{ item.badge }}
                                    </span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Sidebar Footer: Profile Snippet & Expand/Collapse Trigger -->
            <div class="p-3 border-t border-slate-800/80 shrink-0 bg-slate-900/60">
                <!-- Mode Expanded: Info Profil & Tombol Collapse -->
                <div v-if="!isSidebarCollapsed" class="flex items-center justify-between">
                    <Link
                        :href="route('profile.edit')"
                        class="flex items-center space-x-2.5 min-w-0 flex-1 hover:bg-slate-800/60 p-1.5 rounded-xl transition-colors group"
                        title="Lihat & Ubah Profil"
                    >
                        <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-cyan-500 via-purple-500 to-pink-500 p-0.5 shrink-0 shadow-sm">
                            <div class="w-full h-full bg-slate-900 rounded-full flex items-center justify-center text-xs font-bold text-white">
                                {{ (user.name || 'U').charAt(0).toUpperCase() }}
                            </div>
                        </div>
                        <div class="flex flex-col min-w-0">
                            <span class="text-xs font-semibold text-white truncate group-hover:text-cyan-300 transition-colors">
                                {{ user.name || 'Pengguna' }}
                            </span>
                            <span class="text-[10px] text-slate-400 truncate">
                                Lv. {{ user.level || 1 }} • {{ (user.xp || 0).toLocaleString() }} XP
                            </span>
                        </div>
                    </Link>

                    <button
                        type="button"
                        @click="toggleSidebar"
                        class="p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-colors cursor-pointer shrink-0 ms-1"
                        title="Kecilkan Menu Sidebar"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                </div>

                <!-- Mode Collapsed: Tombol Expand Cepat & Profil Icon -->
                <div v-else class="flex flex-col items-center space-y-2">
                    <Link
                        :href="route('profile.edit')"
                        class="w-8 h-8 rounded-full bg-gradient-to-tr from-cyan-500 via-purple-500 to-pink-500 p-0.5 hover:scale-105 transition-transform"
                        title="Profil Saya"
                    >
                        <div class="w-full h-full bg-slate-900 rounded-full flex items-center justify-center text-xs font-bold text-white">
                            {{ (user.name || 'U').charAt(0).toUpperCase() }}
                        </div>
                    </Link>

                    <button
                        type="button"
                        @click="toggleSidebar"
                        class="p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-colors cursor-pointer"
                        title="Lebarkan Menu Sidebar"
                    >
                        <svg class="w-4 h-4 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>
            </div>
        </aside>

        <!-- ================================================================= -->
        <!-- 2. TOPBAR HEADER (Menyesuaikan margin dengan Desktop Sidebar)     -->
        <!-- ================================================================= -->
        <nav
            v-if="!hideNavigation"
            class="sticky top-0 z-30 border-b border-slate-800/80 bg-slate-900/85 backdrop-blur-md transition-all duration-300 ease-in-out"
            :class="isSidebarCollapsed ? 'md:pl-20' : 'md:pl-64'"
        >
            <div class="mx-auto max-w-7xl px-3 sm:px-6 lg:px-8">
                <div class="flex h-14 sm:h-16 justify-between items-center">
                    <!-- Left Side: Mobile Hamburger & Desktop Toggle Indicator -->
                    <div class="flex items-center space-x-2 sm:space-x-3">
                        <!-- Mobile Hamburger Button (< md) -->
                        <button
                            type="button"
                            @click="isMobileDrawerOpen = true"
                            class="md:hidden flex items-center justify-center h-9 w-9 rounded-xl bg-slate-800/80 border border-slate-700/80 text-slate-300 hover:text-white hover:bg-slate-700 active:scale-95 transition-all cursor-pointer"
                            aria-label="Buka Menu Samping"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>

                        <!-- Mobile Brand Logo (Hanya di layar sempit < md) -->
                        <Link :href="route('dashboard')" class="md:hidden flex items-center space-x-2">
                            <img src="/assets/images/logo.webp" alt="VOCAB Logo" class="w-7 h-7 object-contain drop-shadow" />
                            <span class="font-black text-base tracking-tight text-transparent bg-clip-text bg-gradient-to-r from-cyan-400 via-purple-300 to-pink-400">
                                VOCAB
                            </span>
                        </Link>

                        <!-- Desktop Collapse Toggle Trigger Button (Hanya jika sedang collapsed) -->
                        <button
                            v-if="isSidebarCollapsed"
                            type="button"
                            @click="toggleSidebar"
                            class="hidden md:flex items-center space-x-2 px-2.5 py-1.5 rounded-lg bg-slate-800/60 border border-slate-700/60 text-slate-300 hover:text-white hover:bg-slate-700 text-xs font-medium transition-all cursor-pointer"
                            title="Lebarkan Sidebar Navigasi"
                        >
                            <svg class="w-4 h-4 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                            <span>Buka Menu</span>
                        </button>
                    </div>

                    <!-- Right Side: Gamification Badges & Actions -->
                    <div class="flex items-center space-x-1.5 sm:space-x-2.5">
                        <!-- Fullscreen Toggle Button -->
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

                        <!-- Level Badge -->
                        <div class="hidden sm:flex items-center space-x-1.5 px-2.5 py-1 rounded-full bg-indigo-500/10 border border-indigo-500/20 text-indigo-300 text-xs font-semibold shrink-0" title="Level Pengguna">
                            <span>🛡️</span>
                            <span>Lv. {{ user.level || 1 }}</span>
                        </div>

                        <!-- Profile Dropdown (Desktop) -->
                        <div class="hidden md:block relative ms-1">
                            <Dropdown align="right" width="48">
                                <template #trigger>
                                    <button
                                        type="button"
                                        class="inline-flex items-center rounded-lg border border-slate-700/60 bg-slate-800/80 px-2.5 py-1.5 text-xs font-medium text-slate-300 transition-colors hover:bg-slate-700 hover:text-white focus:outline-none cursor-pointer"
                                    >
                                        <span class="max-w-[100px] truncate">{{ user.name || 'Pengguna' }}</span>
                                        <svg class="-me-0.5 ms-1.5 h-3.5 w-3.5 text-slate-400" viewBox="0 0 20 20" fill="currentColor">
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
                                    <DropdownLink :href="route('profile.edit')">
                                        👤 Profil Saya
                                    </DropdownLink>
                                    <DropdownLink :href="route('journals.index')">
                                        📝 Jurnal Harian
                                    </DropdownLink>
                                    <DropdownLink
                                        v-if="user.role === 'super_admin' || user.role === 'admin'"
                                        :href="route('admin.users.index')"
                                    >
                                        👥 Kelola Pengguna
                                    </DropdownLink>
                                    <div class="border-t border-slate-700/60 my-1"></div>
                                    <DropdownLink :href="route('logout')" method="post" as="button" class="text-rose-400 hover:text-rose-300">
                                        🚪 Keluar
                                    </DropdownLink>
                                </template>
                            </Dropdown>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Optional Page Header Slot -->
        <header
            v-if="!hideNavigation && $slots.header"
            class="bg-slate-900/40 border-b border-slate-800/40 py-3 sm:py-5 transition-all duration-300 ease-in-out"
            :class="isSidebarCollapsed ? 'md:pl-20' : 'md:pl-64'"
        >
            <div class="mx-auto max-w-7xl px-3 sm:px-6 lg:px-8">
                <slot name="header" />
            </div>
        </header>

        <!-- ================================================================= -->
        <!-- 3. MAIN PAGE CONTENT AREA                                         -->
        <!-- ================================================================= -->
        <main
            class="transition-all duration-300 ease-in-out"
            :class="[
                hideNavigation
                    ? 'flex-1 flex flex-col min-h-0 overflow-hidden p-0'
                    : [
                        'flex-1 pt-3.5 sm:pt-6 pb-28 md:pb-12',
                        isSidebarCollapsed ? 'md:pl-20' : 'md:pl-64'
                    ]
            ]"
        >
            <div
                :class="hideNavigation
                    ? 'h-full w-full flex flex-col min-h-0'
                    : 'mx-auto max-w-7xl px-3.5 sm:px-6 lg:px-8'"
            >
                <slot />
            </div>
        </main>

        <!-- ================================================================= -->
        <!-- 4. MOBILE SLIDE-OVER DRAWER (< md)                                -->
        <!-- ================================================================= -->
        <Teleport to="body">
            <!-- Backdrop Overlay -->
            <transition
                enter-active-class="transition-opacity ease-out duration-300"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition-opacity ease-in duration-200"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="!hideNavigation && isMobileDrawerOpen"
                    class="md:hidden fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm"
                    @click="isMobileDrawerOpen = false"
                />
            </transition>

            <!-- Drawer Container -->
            <transition
                enter-active-class="transition-transform ease-out duration-300"
                enter-from-class="-translate-x-full"
                enter-to-class="translate-x-0"
                leave-active-class="transition-transform ease-in duration-200"
                leave-from-class="translate-x-0"
                leave-to-class="-translate-x-full"
            >
                <aside
                    v-if="!hideNavigation && isMobileDrawerOpen"
                    class="md:hidden fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] bg-slate-900 border-r border-slate-800/90 flex flex-col shadow-2xl"
                >
                    <!-- Drawer Header -->
                    <div class="h-16 flex items-center justify-between px-4 border-b border-slate-800 shrink-0">
                        <Link :href="route('dashboard')" class="flex items-center space-x-2.5" @click="isMobileDrawerOpen = false">
                            <img src="/assets/images/logo.webp" alt="VOCAB Logo" class="w-8 h-8 object-contain drop-shadow" />
                            <div class="flex flex-col">
                                <span class="font-black text-base tracking-tight text-transparent bg-clip-text bg-gradient-to-r from-cyan-400 via-purple-300 to-pink-400">
                                    VOCAB
                                </span>
                                <span class="text-[9px] uppercase font-bold tracking-wider text-slate-400">
                                    Learn • Play • Master
                                </span>
                            </div>
                        </Link>

                        <button
                            type="button"
                            @click="isMobileDrawerOpen = false"
                            class="p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-colors"
                            aria-label="Tutup Menu"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Drawer Nav Items (Scrollable, scrollbar disembunyikan) -->
                    <div class="flex-1 overflow-y-auto p-3 space-y-4 no-scrollbar">
                        <div v-for="group in navGroups" :key="group.id" class="space-y-1">
                            <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 px-3 pt-1">
                                {{ group.label }}
                            </div>

                            <div class="space-y-1">
                                <template v-for="item in group.items" :key="item.name">
                                    <!-- Submenu Accordion in Mobile Drawer -->
                                    <div v-if="item.children" class="space-y-1">
                                        <button
                                            type="button"
                                            @click="toggleSubmenu(item.name)"
                                            class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-xs transition-all"
                                            :class="isLevelActive(item)
                                                ? 'bg-gradient-to-r from-cyan-600/20 via-indigo-600/15 to-transparent border-l-2 border-cyan-400 text-cyan-300 font-bold'
                                                : 'text-slate-300 hover:text-white hover:bg-slate-800/60 border-l-2 border-transparent font-medium'"
                                        >
                                            <div class="flex items-center space-x-3">
                                                <span class="text-lg">{{ item.icon }}</span>
                                                <span>{{ item.name }}</span>
                                            </div>
                                            <div class="flex items-center gap-1.5">
                                                <span
                                                    v-if="item.badge"
                                                    class="text-[9px] px-1.5 py-0.5 rounded-full border font-bold uppercase"
                                                    :class="item.badgeColor || 'bg-slate-800 text-slate-300 border-slate-700'"
                                                >
                                                    {{ item.badge }}
                                                </span>
                                                <svg
                                                    class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200"
                                                    :class="{ 'rotate-90 text-cyan-300': openSubmenus.has(item.name) }"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    viewBox="0 0 24 24"
                                                >
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                                </svg>
                                            </div>
                                        </button>

                                        <!-- Submenu Children (Mobile) -->
                                        <div
                                            v-if="openSubmenus.has(item.name)"
                                            class="ml-5 pl-3 border-l border-slate-800 space-y-1 my-1"
                                        >
                                            <template v-for="child in item.children" :key="child.name">
                                                <!-- Level 2 with Children (Mobile) -->
                                                <div v-if="child.children" class="space-y-1">
                                                    <button
                                                        type="button"
                                                        @click="toggleSubmenu(child.name)"
                                                        class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all text-left"
                                                        :class="isLevelActive(child)
                                                            ? 'bg-cyan-500/15 text-cyan-300 font-bold border-l-2 border-cyan-400/80'
                                                            : 'text-slate-300 hover:text-white hover:bg-slate-800/50 border-l-2 border-transparent font-medium'"
                                                    >
                                                        <div class="flex items-center space-x-2">
                                                            <span class="text-base">{{ child.icon }}</span>
                                                            <span>{{ child.name }}</span>
                                                        </div>
                                                        <svg
                                                            class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200"
                                                            :class="{ 'rotate-90 text-cyan-300': openSubmenus.has(child.name) }"
                                                            fill="none"
                                                            stroke="currentColor"
                                                            viewBox="0 0 24 24"
                                                        >
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                                        </svg>
                                                    </button>

                                                    <!-- Level 3 Children (Mobile) -->
                                                    <div
                                                        v-if="openSubmenus.has(child.name)"
                                                        class="ml-4 pl-2.5 border-l border-slate-800/60 space-y-1 my-1"
                                                    >
                                                        <template v-for="sub in child.children" :key="sub.name">
                                                            <Link
                                                                v-if="sub.route"
                                                                :href="route(sub.route)"
                                                                @click="isMobileDrawerOpen = false"
                                                                class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs transition-all"
                                                                :class="sub.active
                                                                    ? 'bg-gradient-to-r from-cyan-500/30 via-cyan-600/20 to-transparent border-l-2 border-cyan-400 text-white font-black shadow-sm'
                                                                    : 'text-slate-300 hover:text-white hover:bg-slate-800/40 border-l-2 border-transparent font-medium'"
                                                            >
                                                                <div class="flex items-center space-x-2">
                                                                    <span class="text-sm">{{ sub.icon }}</span>
                                                                    <span>{{ sub.name }}</span>
                                                                </div>
                                                                <div class="flex items-center gap-1.5 shrink-0">
                                                                    <span v-if="sub.active" class="w-1.5 h-1.5 rounded-full bg-cyan-400 shadow-sm shadow-cyan-400 animate-pulse"></span>
                                                                    <span
                                                                        v-if="sub.badge"
                                                                        class="text-[8px] px-1.5 py-0.5 rounded-full border font-bold uppercase"
                                                                        :class="sub.badgeColor || 'bg-slate-800 text-slate-300 border-slate-700'"
                                                                    >
                                                                        {{ sub.badge }}
                                                                    </span>
                                                                </div>
                                                            </Link>

                                                            <div
                                                                v-else
                                                                class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs text-slate-500 opacity-60 cursor-not-allowed"
                                                            >
                                                                <div class="flex items-center space-x-2">
                                                                    <span class="text-sm">{{ sub.icon }}</span>
                                                                    <span>{{ sub.name }}</span>
                                                                </div>
                                                                <span
                                                                    v-if="sub.badge"
                                                                    class="text-[8px] px-1.5 py-0.5 rounded-full border font-bold uppercase"
                                                                    :class="sub.badgeColor || 'bg-slate-800 text-slate-400 border-slate-700'"
                                                                >
                                                                    {{ sub.badge }}
                                                                </span>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>

                                                <!-- Level 2 Direct Link (Mobile) -->
                                                <Link
                                                    v-else-if="child.route"
                                                    :href="route(child.route)"
                                                    @click="isMobileDrawerOpen = false"
                                                    class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all"
                                                    :class="child.active
                                                        ? 'bg-gradient-to-r from-cyan-500/20 to-transparent border-l-2 border-cyan-400 text-cyan-200 font-bold'
                                                        : 'text-slate-300 hover:text-white hover:bg-slate-800/50 border-l-2 border-transparent font-medium'"
                                                >
                                                    <div class="flex items-center space-x-2">
                                                        <span class="text-base">{{ child.icon }}</span>
                                                        <span>{{ child.name }}</span>
                                                    </div>
                                                    <span
                                                        v-if="child.badge"
                                                        class="text-[9px] px-1.5 py-0.5 rounded-full border font-bold uppercase"
                                                        :class="child.badgeColor || 'bg-slate-800 text-slate-300 border-slate-700'"
                                                    >
                                                        {{ child.badge }}
                                                    </span>
                                                </Link>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- Link Aktif / Navigable (Mobile Standalone) -->
                                    <Link
                                        v-else-if="item.route"
                                        :href="route(item.route)"
                                        @click="isMobileDrawerOpen = false"
                                        class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs transition-all"
                                        :class="item.active
                                            ? 'bg-gradient-to-r from-indigo-600/25 via-purple-600/20 to-transparent border-l-2 border-indigo-400 text-white font-bold'
                                            : 'text-slate-300 hover:text-white hover:bg-slate-800/60 border-l-2 border-transparent font-medium'"
                                    >
                                        <div class="flex items-center space-x-3">
                                            <span class="text-lg">{{ item.icon }}</span>
                                            <span>{{ item.name }}</span>
                                        </div>
                                        <span
                                            v-if="item.badge"
                                            class="text-[9px] px-1.5 py-0.5 rounded-full border font-bold uppercase"
                                            :class="item.badgeColor || 'bg-slate-800 text-slate-300 border-slate-700'"
                                        >
                                            {{ item.badge }}
                                        </span>
                                    </Link>

                                    <!-- Non-Active Item (Mobile) -->
                                    <div
                                        v-else
                                        class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs text-slate-500 opacity-60 cursor-not-allowed"
                                    >
                                        <div class="flex items-center space-x-3">
                                            <span class="text-lg">{{ item.icon }}</span>
                                            <span>{{ item.name }}</span>
                                        </div>
                                        <span
                                            v-if="item.badge"
                                            class="text-[9px] px-1.5 py-0.5 rounded-full border font-bold uppercase"
                                            :class="item.badgeColor || 'bg-slate-800 text-slate-400 border-slate-700'"
                                        >
                                            {{ item.badge }}
                                        </span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Drawer Footer (User Info & Logout) -->
                    <div class="p-4 border-t border-slate-800 shrink-0 bg-slate-900/80 space-y-3">
                        <Link
                            :href="route('profile.edit')"
                            @click="isMobileDrawerOpen = false"
                            class="flex items-center space-x-3 p-2 rounded-xl bg-slate-800/60 border border-slate-700/60"
                        >
                            <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-cyan-500 to-pink-500 p-0.5 shrink-0">
                                <div class="w-full h-full bg-slate-900 rounded-full flex items-center justify-center text-xs font-bold text-white">
                                    {{ (user.name || 'U').charAt(0).toUpperCase() }}
                                </div>
                            </div>
                            <div class="flex flex-col min-w-0 flex-1">
                                <span class="text-xs font-bold text-white truncate">{{ user.name || 'Pengguna' }}</span>
                                <span class="text-[10px] text-slate-400">Lv. {{ user.level || 1 }} • {{ (user.xp || 0).toLocaleString() }} XP</span>
                            </div>
                        </Link>

                        <div class="flex items-center justify-between pt-1">
                            <button
                                type="button"
                                @click="isDonationModalOpen = true; isMobileDrawerOpen = false"
                                class="text-xs text-pink-400 hover:text-pink-300 font-semibold flex items-center space-x-1"
                            >
                                <span>💖</span>
                                <span>Dukung VOCAB</span>
                            </button>

                            <Link
                                :href="route('logout')"
                                method="post"
                                as="button"
                                class="text-xs text-rose-400 hover:text-rose-300 font-semibold"
                            >
                                🚪 Keluar
                            </Link>
                        </div>
                    </div>
                </aside>
            </transition>
        </Teleport>

        <!-- ================================================================= -->
        <!-- 5. MOBILE CLEAN 5-TAB BOTTOM BAR (< md)                           -->
        <!-- ================================================================= -->
        <div
            v-if="!hideNavigation"
            class="md:hidden fixed bottom-0 left-0 right-0 z-40 bg-slate-900/95 backdrop-blur-xl border-t border-slate-800/90 px-2 pt-1.5 pb-[max(0.75rem,env(safe-area-inset-bottom))] grid grid-cols-5 gap-1 shadow-[0_-8px_25px_rgba(0,0,0,0.5)]"
        >
            <!-- 1. Dashboard Tab -->
            <Link
                :href="route('dashboard')"
                :class="[
                    'flex flex-col items-center justify-center py-1 px-1 rounded-xl transition-all duration-200 active:scale-95',
                    route().current('dashboard')
                        ? 'bg-indigo-600/20 border border-indigo-500/35 text-indigo-400 font-bold'
                        : 'text-slate-400 hover:text-slate-200 border border-transparent'
                ]"
            >
                <span class="text-lg">📊</span>
                <span class="text-[10px] mt-0.5 font-medium tracking-tight truncate max-w-full text-center">Dash</span>
            </Link>

            <!-- 2. Learn Tab -->
            <Link
                :href="route('learn.index')"
                :class="[
                    'flex flex-col items-center justify-center py-1 px-1 rounded-xl transition-all duration-200 active:scale-95',
                    route().current('learn.*')
                        ? 'bg-indigo-600/20 border border-indigo-500/35 text-indigo-400 font-bold'
                        : 'text-slate-400 hover:text-slate-200 border border-transparent'
                ]"
            >
                <span class="text-lg">📖</span>
                <span class="text-[10px] mt-0.5 font-medium tracking-tight truncate max-w-full text-center">Learn</span>
            </Link>

            <!-- 3. Spell Blaster Tab -->
            <Link
                :href="route('games.spell-blaster')"
                :class="[
                    'flex flex-col items-center justify-center py-1 px-1 rounded-xl transition-all duration-200 active:scale-95',
                    route().current('games.*')
                        ? 'bg-indigo-600/20 border border-indigo-500/35 text-indigo-400 font-bold'
                        : 'text-slate-400 hover:text-slate-200 border border-transparent'
                ]"
            >
                <span class="text-lg">⚡</span>
                <span class="text-[10px] mt-0.5 font-medium tracking-tight truncate max-w-full text-center">Spell</span>
            </Link>

            <!-- 4. Pokédex Tab -->
            <Link
                :href="route('pokedex')"
                :class="[
                    'flex flex-col items-center justify-center py-1 px-1 rounded-xl transition-all duration-200 active:scale-95',
                    route().current('pokedex')
                        ? 'bg-indigo-600/20 border border-indigo-500/35 text-indigo-400 font-bold'
                        : 'text-slate-400 hover:text-slate-200 border border-transparent'
                ]"
            >
                <span class="text-lg">📚</span>
                <span class="text-[10px] mt-0.5 font-medium tracking-tight truncate max-w-full text-center">Pokédex</span>
            </Link>

            <!-- 5. Menu / More Drawer Tab -->
            <button
                type="button"
                @click="isMobileDrawerOpen = true"
                class="flex flex-col items-center justify-center py-1 px-1 rounded-xl text-slate-400 hover:text-slate-200 border border-transparent active:scale-95 transition-all cursor-pointer"
            >
                <span class="text-lg">☰</span>
                <span class="text-[10px] mt-0.5 font-medium tracking-tight truncate max-w-full text-center">Menu</span>
            </button>
        </div>

        <!-- Donation Modal Component -->
        <DonationModal :show="isDonationModalOpen" @close="isDonationModalOpen = false" />

        <!-- PWA / Fullscreen Install Guide Modal -->
        <InstallGuideModal :show="showInstallGuide" @close="showInstallGuide = false" />
    </div>
</template>
