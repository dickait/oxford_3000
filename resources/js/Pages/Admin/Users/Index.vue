<script setup>
import { computed, ref, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import Checkbox from '@/Components/Checkbox.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';

const props = defineProps({
    users: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            role: '',
            status: '',
        }),
    },
    stats: {
        type: Object,
        default: () => ({
            total_users: 0,
            total_super_admins: 0,
            total_admins: 0,
            total_active: 0,
            total_inactive: 0,
        }),
    },
    availableRoles: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const currentUser = computed(() => page.props.auth?.user || {});
const flash = computed(() => page.props.flash || {});

// State Search & Filter
const search = ref(props.filters.search || '');
const roleFilter = ref(props.filters.role || '');
const statusFilter = ref(props.filters.status || '');

// Debounced filter handler
let searchTimeout = null;
const applyFilters = () => {
    router.get(
        route('admin.users.index'),
        {
            search: search.value || undefined,
            role: roleFilter.value || undefined,
            status: statusFilter.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 350);
});

watch([roleFilter, statusFilter], () => {
    applyFilters();
});

const resetFilters = () => {
    search.value = '';
    roleFilter.value = '';
    statusFilter.value = '';
    applyFilters();
};

const hasActiveFilters = computed(() => {
    return Boolean(search.value || roleFilter.value || statusFilter.value);
});

// Modal State: Create User
const isCreateModalOpen = ref(false);
const createForm = useForm({
    name: '',
    email: '',
    password: '',
    role: 'user',
    is_active: true,
});

const openCreateModal = () => {
    createForm.reset();
    createForm.clearErrors();
    isCreateModalOpen.value = true;
};

const submitCreateUser = () => {
    createForm.post(route('admin.users.store'), {
        preserveScroll: true,
        onSuccess: () => {
            isCreateModalOpen.value = false;
            createForm.reset();
        },
    });
};

// Modal State: Edit User
const isEditModalOpen = ref(false);
const editingUser = ref(null);
const editForm = useForm({
    id: null,
    name: '',
    email: '',
    role: 'user',
    is_active: true,
});

const openEditModal = (user) => {
    editingUser.value = user;
    editForm.reset();
    editForm.clearErrors();
    editForm.id = user.id;
    editForm.name = user.name;
    editForm.email = user.email;
    editForm.role = user.role;
    editForm.is_active = user.is_active;
    isEditModalOpen.value = true;
};

const submitEditUser = () => {
    if (!editingUser.value) return;
    editForm.put(route('admin.users.update', editingUser.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            isEditModalOpen.value = false;
            editingUser.value = null;
        },
    });
};

// Modal State: Reset Password
const isResetPasswordModalOpen = ref(false);
const resetTargetUser = ref(null);
const resetForm = useForm({
    password: '',
    password_confirmation: '',
});

const openResetPasswordModal = (user) => {
    resetTargetUser.value = user;
    resetForm.reset();
    resetForm.clearErrors();
    isResetPasswordModalOpen.value = true;
};

const submitResetPassword = () => {
    if (!resetTargetUser.value) return;
    resetForm.post(route('admin.users.reset-password', resetTargetUser.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            isResetPasswordModalOpen.value = false;
            resetTargetUser.value = null;
            resetForm.reset();
        },
    });
};

// Modal State: Delete User
const isDeleteModalOpen = ref(false);
const userToDelete = ref(null);
const deleteForm = useForm({});

const openDeleteModal = (user) => {
    userToDelete.value = user;
    isDeleteModalOpen.value = true;
};

const submitDeleteUser = () => {
    if (!userToDelete.value) return;
    deleteForm.delete(route('admin.users.destroy', userToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            isDeleteModalOpen.value = false;
            userToDelete.value = null;
        },
    });
};

// Toggle Status Direct Action
const toggleUserStatus = (user) => {
    if (user.is_master || user.id === currentUser.value.id) return;
    router.patch(route('admin.users.status', user.id), {}, {
        preserveScroll: true,
    });
};

// User Initial / Avatar Colors
const getAvatarBg = (name) => {
    const colors = [
        'bg-indigo-600',
        'bg-purple-600',
        'bg-pink-600',
        'bg-blue-600',
        'bg-cyan-600',
        'bg-emerald-600',
        'bg-amber-600',
    ];
    let hash = 0;
    for (let i = 0; i < (name || '').length; i++) {
        hash = name.charCodeAt(i) + ((hash << 5) - hash);
    }
    return colors[Math.abs(hash) % colors.length];
};

const getInitials = (name) => {
    if (!name) return 'U';
    return name
        .split(' ')
        .map((n) => n[0])
        .slice(0, 2)
        .join('')
        .toUpperCase();
};
</script>

<template>
    <Head title="Manajemen Pengguna & Hak Akses" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center space-x-2.5">
                        <span class="text-2xl">👥</span>
                        <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">
                            Manajemen Pengguna & Akun
                        </h1>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-purple-500/15 border border-purple-500/30 text-purple-300">
                            Super Admin
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-400 mt-1">
                        Kelola akun pengguna, hak akses peran (Role & Permissions), dan status aktif akun VOCAB.
                    </p>
                </div>

                <!-- Action Button: Add User -->
                <button
                    type="button"
                    @click="openCreateModal"
                    class="inline-flex items-center justify-center space-x-2 px-4 py-2 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white font-semibold text-xs sm:text-sm shadow-lg shadow-indigo-600/25 active:scale-95 transition-all cursor-pointer border border-indigo-400/30 shrink-0"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Pengguna</span>
                </button>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Flash Message Toast -->
            <div
                v-if="flash.success"
                class="flex items-center justify-between p-3.5 sm:p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs sm:text-sm"
            >
                <div class="flex items-center space-x-2.5">
                    <span class="text-base">✓</span>
                    <span>{{ flash.success }}</span>
                </div>
            </div>

            <div
                v-if="flash.error"
                class="flex items-center justify-between p-3.5 sm:p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs sm:text-sm"
            >
                <div class="flex items-center space-x-2.5">
                    <span class="text-base">⚠️</span>
                    <span>{{ flash.error }}</span>
                </div>
            </div>

            <!-- 1. Stats Overview Cards -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                <!-- Total Users -->
                <div class="p-3.5 sm:p-4 rounded-2xl bg-slate-900/80 border border-slate-800/90 backdrop-blur-md">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-slate-400 font-medium">Total Akun</span>
                        <span class="text-lg">👥</span>
                    </div>
                    <div class="mt-2 text-xl sm:text-2xl font-black text-white">
                        {{ stats.total_users.toLocaleString() }}
                    </div>
                    <div class="text-[10px] sm:text-xs text-slate-500 mt-0.5">Seluruh pengguna terdaftar</div>
                </div>

                <!-- Total Super Admin & Admin -->
                <div class="p-3.5 sm:p-4 rounded-2xl bg-slate-900/80 border border-purple-500/20 backdrop-blur-md">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-purple-400 font-medium">Pengelola (Admin)</span>
                        <span class="text-lg">👑</span>
                    </div>
                    <div class="mt-2 text-xl sm:text-2xl font-black text-purple-300">
                        {{ (stats.total_super_admins + stats.total_admins).toLocaleString() }}
                    </div>
                    <div class="text-[10px] sm:text-xs text-slate-500 mt-0.5">
                        {{ stats.total_super_admins }} Super, {{ stats.total_admins }} Admin
                    </div>
                </div>

                <!-- Total Active Users -->
                <div class="p-3.5 sm:p-4 rounded-2xl bg-slate-900/80 border border-emerald-500/20 backdrop-blur-md">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-emerald-400 font-medium">Akun Aktif</span>
                        <span class="text-lg">🟢</span>
                    </div>
                    <div class="mt-2 text-xl sm:text-2xl font-black text-emerald-300">
                        {{ stats.total_active.toLocaleString() }}
                    </div>
                    <div class="text-[10px] sm:text-xs text-slate-500 mt-0.5">Dapat login & belajar</div>
                </div>

                <!-- Total Inactive Users -->
                <div class="p-3.5 sm:p-4 rounded-2xl bg-slate-900/80 border border-rose-500/20 backdrop-blur-md">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-rose-400 font-medium">Non-Aktif / Suspend</span>
                        <span class="text-lg">🔴</span>
                    </div>
                    <div class="mt-2 text-xl sm:text-2xl font-black text-rose-300">
                        {{ stats.total_inactive.toLocaleString() }}
                    </div>
                    <div class="text-[10px] sm:text-xs text-slate-500 mt-0.5">Akses masuk diblokir</div>
                </div>
            </div>

            <!-- 2. Search, Filter & Control Toolbar -->
            <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between">
                <!-- Search Input -->
                <div class="relative flex-1">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-500">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input
                        type="text"
                        v-model="search"
                        placeholder="Cari berdasarkan nama atau email..."
                        class="w-full pl-9 pr-4 py-2 bg-slate-950/70 border border-slate-800 rounded-xl text-xs sm:text-sm text-slate-200 placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all"
                    />
                </div>

                <!-- Filter Dropdowns -->
                <div class="flex items-center space-x-2">
                    <!-- Role Filter -->
                    <select
                        v-model="roleFilter"
                        class="bg-slate-950/70 border border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-slate-200 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all cursor-pointer"
                    >
                        <option value="">Semua Peran (Role)</option>
                        <option value="super_admin">Super Admin</option>
                        <option value="admin">Admin</option>
                        <option value="user">User Biasa</option>
                    </select>

                    <!-- Status Filter -->
                    <select
                        v-model="statusFilter"
                        class="bg-slate-950/70 border border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-slate-200 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all cursor-pointer"
                    >
                        <option value="">Semua Status</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Non-Aktif</option>
                    </select>

                    <!-- Reset Filter Button -->
                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        @click="resetFilters"
                        class="px-2.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition-colors cursor-pointer"
                        title="Reset Filter"
                    >
                        Reset
                    </button>
                </div>
            </div>

            <!-- 3. Users Data Table -->
            <div class="rounded-2xl bg-slate-900/80 border border-slate-800/80 overflow-hidden shadow-xl backdrop-blur-md">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm text-slate-300">
                        <thead class="bg-slate-950/60 border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400 font-semibold">
                            <tr>
                                <th class="py-3.5 px-4">Pengguna</th>
                                <th class="py-3.5 px-4">Peran (Role)</th>
                                <th class="py-3.5 px-4">Status Akun</th>
                                <th class="py-3.5 px-4 hidden md:table-cell">Progres Belajar</th>
                                <th class="py-3.5 px-4 hidden lg:table-cell">Login Terakhir</th>
                                <th class="py-3.5 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            <tr
                                v-for="u in users.data"
                                :key="u.id"
                                class="hover:bg-slate-800/30 transition-colors"
                            >
                                <!-- Pengguna Info -->
                                <td class="py-3 px-4">
                                    <div class="flex items-center space-x-3">
                                        <!-- Avatar -->
                                        <div
                                            :class="[
                                                'w-8 h-8 sm:w-9 sm:h-9 rounded-full flex items-center justify-center font-bold text-white text-xs shrink-0 shadow-sm',
                                                getAvatarBg(u.name)
                                            ]"
                                        >
                                            {{ getInitials(u.name) }}
                                        </div>

                                        <!-- Name & Email -->
                                        <div class="min-w-0">
                                            <div class="flex items-center space-x-2">
                                                <span class="font-bold text-slate-100 truncate text-xs sm:text-sm">
                                                    {{ u.name }}
                                                </span>
                                                <span
                                                    v-if="u.id === currentUser.id"
                                                    class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30"
                                                >
                                                    Kamu
                                                </span>
                                                <span
                                                    v-if="u.is_master"
                                                    class="px-1.5 py-0.2 rounded text-[9px] font-black bg-amber-500/20 text-amber-300 border border-amber-500/40"
                                                    title="Master Super Admin Utama"
                                                >
                                                    👑 Master
                                                </span>
                                            </div>
                                            <div class="text-[11px] text-slate-400 truncate">
                                                {{ u.email }}
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Role Badge -->
                                <td class="py-3 px-4">
                                    <span
                                        v-if="u.role === 'super_admin'"
                                        class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[11px] font-black bg-gradient-to-r from-amber-500/20 to-purple-500/20 border border-amber-500/40 text-amber-300"
                                    >
                                        <span>👑</span>
                                        <span>Super Admin</span>
                                    </span>
                                    <span
                                        v-else-if="u.role === 'admin'"
                                        class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-500/20 border border-indigo-500/35 text-indigo-300"
                                    >
                                        <span>🛡️</span>
                                        <span>Admin</span>
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[11px] font-medium bg-slate-800 border border-slate-700 text-slate-300"
                                    >
                                        <span>👤</span>
                                        <span>User</span>
                                    </span>
                                </td>

                                <!-- Status Toggle -->
                                <td class="py-3 px-4">
                                    <button
                                        type="button"
                                        @click="toggleUserStatus(u)"
                                        :disabled="u.is_master || u.id === currentUser.id"
                                        :class="[
                                            'inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold transition-all',
                                            u.is_active
                                                ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 hover:bg-emerald-500/25'
                                                : 'bg-rose-500/15 text-rose-300 border border-rose-500/30 hover:bg-rose-500/25',
                                            (u.is_master || u.id === currentUser.id) ? 'opacity-70 cursor-not-allowed' : 'cursor-pointer'
                                        ]"
                                        :title="u.is_master ? 'Akun Master tidak dapat dinonaktifkan' : (u.id === currentUser.id ? 'Tidak dapat menonaktifkan akun sendiri' : 'Klik untuk beralih status')"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full" :class="u.is_active ? 'bg-emerald-400' : 'bg-rose-400'" />
                                        <span>{{ u.is_active ? 'Aktif' : 'Non-Aktif' }}</span>
                                    </button>
                                </td>

                                <!-- Progres Belajar -->
                                <td class="py-3 px-4 hidden md:table-cell">
                                    <div class="text-xs">
                                        <span class="font-bold text-slate-200">Lv. {{ u.level || 1 }}</span>
                                        <span class="text-slate-500 mx-1">•</span>
                                        <span class="text-amber-400 font-semibold">{{ (u.xp || 0).toLocaleString() }} XP</span>
                                    </div>
                                    <div class="text-[10px] text-slate-500 mt-0.5">
                                        🔥 Streak: {{ u.streak_count || 0 }} Hari
                                    </div>
                                </td>

                                <!-- Login Terakhir -->
                                <td class="py-3 px-4 hidden lg:table-cell text-xs text-slate-400">
                                    <div>{{ u.last_login_at || 'Belum pernah' }}</div>
                                    <div class="text-[10px] text-slate-500 mt-0.5">Gabung: {{ u.created_at }}</div>
                                </td>

                                <!-- Aksi Dropdown / Buttons -->
                                <td class="py-3 px-4 text-right">
                                    <div class="flex items-center justify-end space-x-1 sm:space-x-1.5">
                                        <!-- Edit User Button -->
                                        <button
                                            type="button"
                                            @click="openEditModal(u)"
                                            class="p-1.5 rounded-lg bg-slate-800/80 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700/60 transition-colors cursor-pointer text-xs"
                                            title="Edit Profil & Role"
                                        >
                                            ✏️
                                        </button>

                                        <!-- Reset Password Button -->
                                        <button
                                            type="button"
                                            @click="openResetPasswordModal(u)"
                                            class="p-1.5 rounded-lg bg-slate-800/80 hover:bg-slate-700 text-amber-300 hover:text-amber-200 border border-slate-700/60 transition-colors cursor-pointer text-xs"
                                            title="Reset Kata Sandi"
                                        >
                                            🔑
                                        </button>

                                        <!-- Delete User Button -->
                                        <button
                                            type="button"
                                            @click="openDeleteModal(u)"
                                            :disabled="u.is_master || u.id === currentUser.id"
                                            :class="[
                                                'p-1.5 rounded-lg border transition-colors text-xs',
                                                (u.is_master || u.id === currentUser.id)
                                                    ? 'bg-slate-800/40 text-slate-600 border-slate-800 cursor-not-allowed'
                                                    : 'bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border-rose-500/30 cursor-pointer'
                                            ]"
                                            :title="u.is_master ? 'Akun Master tidak dapat dihapus' : (u.id === currentUser.id ? 'Tidak dapat menghapus diri sendiri' : 'Hapus Pengguna')"
                                        >
                                            🗑️
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <!-- Empty State -->
                            <tr v-if="users.data.length === 0">
                                <td colspan="6" class="py-12 text-center text-slate-500 text-sm">
                                    Tidak ada pengguna yang cocok dengan kriteria pencarian atau filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Links -->
                <div
                    v-if="users.links && users.links.length > 3"
                    class="p-4 bg-slate-950/40 border-t border-slate-800/80 flex items-center justify-between flex-wrap gap-2 text-xs"
                >
                    <div class="text-slate-400">
                        Menampilkan {{ users.from || 0 }} - {{ users.to || 0 }} dari {{ users.total }} pengguna
                    </div>

                    <div class="flex items-center space-x-1">
                        <Link
                            v-for="(link, idx) in users.links"
                            :key="idx"
                            :href="link.url || '#'"
                            :class="[
                                'px-3 py-1.5 rounded-lg border transition-all',
                                link.active
                                    ? 'bg-indigo-600 text-white font-bold border-indigo-500 shadow-sm'
                                    : (link.url ? 'bg-slate-800/80 text-slate-300 border-slate-700/60 hover:bg-slate-700' : 'bg-slate-900/40 text-slate-600 border-transparent cursor-not-allowed')
                            ]"
                            v-html="link.label"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL: Tambah Pengguna Baru -->
        <Modal :show="isCreateModalOpen" @close="isCreateModalOpen = false" max-width="lg">
            <div class="p-6 bg-slate-900 text-slate-100 rounded-2xl border border-slate-800">
                <div class="flex items-center justify-between pb-4 border-b border-slate-800">
                    <div class="flex items-center space-x-2.5">
                        <span class="text-xl">➕</span>
                        <h2 class="text-lg font-bold text-white">Tambah Pengguna Baru</h2>
                    </div>
                    <button
                        type="button"
                        @click="isCreateModalOpen = false"
                        class="text-slate-400 hover:text-white text-lg font-bold"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="submitCreateUser" class="mt-4 space-y-4">
                    <div>
                        <InputLabel for="create_name" value="Nama Lengkap" class="text-slate-300 text-xs" />
                        <TextInput
                            id="create_name"
                            v-model="createForm.name"
                            type="text"
                            class="mt-1 block w-full bg-slate-950 border-slate-800 text-slate-100 focus:border-indigo-500 focus:ring-indigo-500"
                            placeholder="Contoh: John Doe"
                            required
                        />
                        <InputError :message="createForm.errors.name" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel for="create_email" value="Alamat Email" class="text-slate-300 text-xs" />
                        <TextInput
                            id="create_email"
                            v-model="createForm.email"
                            type="email"
                            class="mt-1 block w-full bg-slate-950 border-slate-800 text-slate-100 focus:border-indigo-500 focus:ring-indigo-500"
                            placeholder="nama@email.com"
                            required
                        />
                        <InputError :message="createForm.errors.email" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel for="create_password" value="Kata Sandi (Password)" class="text-slate-300 text-xs" />
                        <TextInput
                            id="create_password"
                            v-model="createForm.password"
                            type="password"
                            class="mt-1 block w-full bg-slate-950 border-slate-800 text-slate-100 focus:border-indigo-500 focus:ring-indigo-500"
                            placeholder="Minimal 8 karakter"
                            required
                        />
                        <InputError :message="createForm.errors.password" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel for="create_role" value="Peran (Role Akses)" class="text-slate-300 text-xs" />
                        <select
                            id="create_role"
                            v-model="createForm.role"
                            class="mt-1 block w-full bg-slate-950 border-slate-800 rounded-xl px-3 py-2 text-sm text-slate-200 focus:border-indigo-500 focus:ring-indigo-500"
                            required
                        >
                            <option
                                v-for="r in availableRoles"
                                :key="r.value"
                                :value="r.value"
                            >
                                {{ r.label }}
                            </option>
                        </select>
                        <InputError :message="createForm.errors.role" class="mt-1" />
                    </div>

                    <div class="flex items-center space-x-2 pt-2">
                        <Checkbox
                            id="create_is_active"
                            v-model:checked="createForm.is_active"
                            class="border-slate-700 bg-slate-950 text-indigo-600 focus:ring-indigo-500"
                        />
                        <label for="create_is_active" class="text-xs text-slate-300 cursor-pointer">
                            Akun langsung aktif dan dapat login
                        </label>
                    </div>

                    <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-800">
                        <SecondaryButton
                            type="button"
                            @click="isCreateModalOpen = false"
                            class="border-slate-700 text-slate-300 hover:bg-slate-800"
                        >
                            Batal
                        </SecondaryButton>
                        <PrimaryButton
                            type="submit"
                            :disabled="createForm.processing"
                            class="bg-indigo-600 hover:bg-indigo-500"
                        >
                            {{ createForm.processing ? 'Menyimpan...' : 'Simpan Pengguna' }}
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- MODAL: Edit Pengguna & Peran -->
        <Modal :show="isEditModalOpen" @close="isEditModalOpen = false" max-width="lg">
            <div class="p-6 bg-slate-900 text-slate-100 rounded-2xl border border-slate-800">
                <div class="flex items-center justify-between pb-4 border-b border-slate-800">
                    <div class="flex items-center space-x-2.5">
                        <span class="text-xl">✏️</span>
                        <h2 class="text-lg font-bold text-white">Edit Pengguna</h2>
                    </div>
                    <button
                        type="button"
                        @click="isEditModalOpen = false"
                        class="text-slate-400 hover:text-white text-lg font-bold"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="submitEditUser" class="mt-4 space-y-4">
                    <div>
                        <InputLabel for="edit_name" value="Nama Lengkap" class="text-slate-300 text-xs" />
                        <TextInput
                            id="edit_name"
                            v-model="editForm.name"
                            type="text"
                            class="mt-1 block w-full bg-slate-950 border-slate-800 text-slate-100 focus:border-indigo-500 focus:ring-indigo-500"
                            required
                        />
                        <InputError :message="editForm.errors.name" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel for="edit_email" value="Alamat Email" class="text-slate-300 text-xs" />
                        <TextInput
                            id="edit_email"
                            v-model="editForm.email"
                            type="email"
                            class="mt-1 block w-full bg-slate-950 border-slate-800 text-slate-100 focus:border-indigo-500 focus:ring-indigo-500"
                            required
                        />
                        <InputError :message="editForm.errors.email" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel for="edit_role" value="Peran (Role Akses)" class="text-slate-300 text-xs" />
                        <select
                            id="edit_role"
                            v-model="editForm.role"
                            :disabled="editingUser?.is_master"
                            class="mt-1 block w-full bg-slate-950 border-slate-800 rounded-xl px-3 py-2 text-sm text-slate-200 focus:border-indigo-500 focus:ring-indigo-500 disabled:opacity-60 disabled:cursor-not-allowed"
                            required
                        >
                            <option
                                v-for="r in availableRoles"
                                :key="r.value"
                                :value="r.value"
                            >
                                {{ r.label }}
                            </option>
                        </select>
                        <p v-if="editingUser?.is_master" class="text-[11px] text-amber-400 mt-1">
                            ⚠️ Peran akun Master Super Admin tidak dapat diubah.
                        </p>
                        <InputError :message="editForm.errors.role" class="mt-1" />
                    </div>

                    <div class="flex items-center space-x-2 pt-2">
                        <Checkbox
                            id="edit_is_active"
                            v-model:checked="editForm.is_active"
                            :disabled="editingUser?.is_master || editingUser?.id === currentUser.id"
                            class="border-slate-700 bg-slate-950 text-indigo-600 focus:ring-indigo-500 disabled:opacity-50"
                        />
                        <label
                            for="edit_is_active"
                            :class="[
                                'text-xs cursor-pointer',
                                (editingUser?.is_master || editingUser?.id === currentUser.id) ? 'text-slate-500 cursor-not-allowed' : 'text-slate-300'
                            ]"
                        >
                            Akun aktif (dapat login ke sistem)
                        </label>
                    </div>

                    <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-800">
                        <SecondaryButton
                            type="button"
                            @click="isEditModalOpen = false"
                            class="border-slate-700 text-slate-300 hover:bg-slate-800"
                        >
                            Batal
                        </SecondaryButton>
                        <PrimaryButton
                            type="submit"
                            :disabled="editForm.processing"
                            class="bg-indigo-600 hover:bg-indigo-500"
                        >
                            {{ editForm.processing ? 'Menyimpan...' : 'Perbarui Data' }}
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- MODAL: Reset Password Pengguna -->
        <Modal :show="isResetPasswordModalOpen" @close="isResetPasswordModalOpen = false" max-width="md">
            <div class="p-6 bg-slate-900 text-slate-100 rounded-2xl border border-slate-800">
                <div class="flex items-center justify-between pb-4 border-b border-slate-800">
                    <div class="flex items-center space-x-2.5">
                        <span class="text-xl">🔑</span>
                        <h2 class="text-lg font-bold text-white">Reset Kata Sandi</h2>
                    </div>
                    <button
                        type="button"
                        @click="isResetPasswordModalOpen = false"
                        class="text-slate-400 hover:text-white text-lg font-bold"
                    >
                        ✕
                    </button>
                </div>

                <div class="mt-3 p-3 rounded-xl bg-slate-950/60 border border-slate-800 text-xs text-slate-300">
                    Mereset kata sandi untuk pengguna:
                    <span class="font-bold text-white">{{ resetTargetUser?.name }}</span>
                    <span class="text-slate-400"> ({{ resetTargetUser?.email }})</span>
                </div>

                <form @submit.prevent="submitResetPassword" class="mt-4 space-y-4">
                    <div>
                        <InputLabel for="reset_password" value="Kata Sandi Baru" class="text-slate-300 text-xs" />
                        <TextInput
                            id="reset_password"
                            v-model="resetForm.password"
                            type="password"
                            class="mt-1 block w-full bg-slate-950 border-slate-800 text-slate-100 focus:border-indigo-500 focus:ring-indigo-500"
                            placeholder="Minimal 8 karakter"
                            required
                        />
                        <InputError :message="resetForm.errors.password" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel for="reset_password_confirmation" value="Konfirmasi Kata Sandi Baru" class="text-slate-300 text-xs" />
                        <TextInput
                            id="reset_password_confirmation"
                            v-model="resetForm.password_confirmation"
                            type="password"
                            class="mt-1 block w-full bg-slate-950 border-slate-800 text-slate-100 focus:border-indigo-500 focus:ring-indigo-500"
                            placeholder="Ketik ulang kata sandi baru"
                            required
                        />
                        <InputError :message="resetForm.errors.password_confirmation" class="mt-1" />
                    </div>

                    <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-800">
                        <SecondaryButton
                            type="button"
                            @click="isResetPasswordModalOpen = false"
                            class="border-slate-700 text-slate-300 hover:bg-slate-800"
                        >
                            Batal
                        </SecondaryButton>
                        <PrimaryButton
                            type="submit"
                            :disabled="resetForm.processing"
                            class="bg-amber-600 hover:bg-amber-500"
                        >
                            {{ resetForm.processing ? 'Menyimpan...' : 'Simpan Kata Sandi Baru' }}
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- MODAL: Konfirmasi Hapus Pengguna -->
        <Modal :show="isDeleteModalOpen" @close="isDeleteModalOpen = false" max-width="md">
            <div class="p-6 bg-slate-900 text-slate-100 rounded-2xl border border-rose-500/30">
                <div class="flex items-center space-x-3 text-rose-400">
                    <span class="text-2xl">⚠️</span>
                    <h2 class="text-lg font-bold text-white">Hapus Pengguna</h2>
                </div>

                <p class="mt-3 text-xs sm:text-sm text-slate-300">
                    Apakah Anda yakin ingin menghapus akun
                    <strong class="text-white">{{ userToDelete?.name }}</strong>
                    (<span class="text-slate-400">{{ userToDelete?.email }}</span>)?
                </p>

                <p class="mt-2 text-xs text-rose-400 bg-rose-500/10 p-2.5 rounded-xl border border-rose-500/20">
                    Peringatan: Seluruh data riwayat belajar, progres kosakata, dan pencapaian pengguna ini akan ikut terhapus secara permanen.
                </p>

                <div class="flex items-center justify-end space-x-3 mt-6">
                    <SecondaryButton
                        type="button"
                        @click="isDeleteModalOpen = false"
                        class="border-slate-700 text-slate-300 hover:bg-slate-800"
                    >
                        Batal
                    </SecondaryButton>
                    <DangerButton
                        type="button"
                        @click="submitDeleteUser"
                        :disabled="deleteForm.processing"
                    >
                        {{ deleteForm.processing ? 'Menghapus...' : 'Ya, Hapus Pengguna' }}
                    </DangerButton>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
