<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Tampilkan daftar seluruh pengguna dengan filter dan statistik.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $roleFilter = $request->input('role', '');
        $statusFilter = $request->input('status', '');

        $query = User::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%");
            });
        }

        if (in_array($roleFilter, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN, User::ROLE_USER], true)) {
            $query->where('role', $roleFilter);
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $users = $query->orderByRaw("
            CASE 
                WHEN role = 'super_admin' THEN 1 
                WHEN role = 'admin' THEN 2 
                ELSE 3 
            END ASC
        ")
            ->orderBy('id', 'asc')
            ->paginate(15)
            ->withQueryString()
            ->through(function (User $user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'is_active' => (bool) $user->is_active,
                    'xp' => (int) $user->xp,
                    'level' => (int) $user->level,
                    'streak_count' => (int) $user->streak_count,
                    'is_master' => $user->isMasterSuperAdmin(),
                    'last_login_at' => $user->last_login_at ? $user->last_login_at->format('d M Y H:i') : null,
                    'created_at' => $user->created_at ? $user->created_at->format('d M Y') : null,
                ];
            });

        $stats = [
            'total_users' => User::count(),
            'total_super_admins' => User::where('role', User::ROLE_SUPER_ADMIN)->count(),
            'total_admins' => User::where('role', User::ROLE_ADMIN)->count(),
            'total_active' => User::where('is_active', true)->count(),
            'total_inactive' => User::where('is_active', false)->count(),
        ];

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'role' => $roleFilter,
                'status' => $statusFilter,
            ],
            'stats' => $stats,
            'availableRoles' => [
                ['value' => User::ROLE_USER, 'label' => 'User (Pengguna Biasa)'],
                ['value' => User::ROLE_ADMIN, 'label' => 'Admin (Pengelola Konten)'],
                ['value' => User::ROLE_SUPER_ADMIN, 'label' => 'Super Admin (Akses Penuh)'],
            ],
        ]);
    }

    /**
     * Simpan pengguna baru yang ditambahkan oleh admin.
     */
    public function store(Request $request): RedirectResponse
    {
        $currentUser = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::defaults()],
            'role' => ['required', Rule::in([User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN, User::ROLE_USER])],
            'is_active' => ['boolean'],
        ]);

        // Hanya super admin yang boleh membuat user dengan role super_admin
        if ($validated['role'] === User::ROLE_SUPER_ADMIN && ! $currentUser->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat menunjuk Super Admin baru.');
        }

        User::create([
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return redirect()->back()->with('success', "Pengguna {$validated['name']} berhasil ditambahkan.");
    }

    /**
     * Perbarui data pengguna (nama, email, role, status aktif).
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $currentUser = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'role' => ['required', Rule::in([User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN, User::ROLE_USER])],
            'is_active' => ['boolean'],
        ]);

        // Proteksi: Akun master super admin tidak boleh diubah rolenya atau dinonaktifkan
        if ($user->isMasterSuperAdmin()) {
            if ($validated['role'] !== User::ROLE_SUPER_ADMIN) {
                return redirect()->back()->withErrors([
                    'role' => 'Role akun Master Super Admin tidak dapat diubah.',
                ]);
            }
            if (isset($validated['is_active']) && ! $validated['is_active']) {
                return redirect()->back()->withErrors([
                    'is_active' => 'Akun Master Super Admin tidak dapat dinonaktifkan.',
                ]);
            }
        }

        // Proteksi: Pengguna tidak dapat menonaktifkan dirinya sendiri
        if ($user->id === $currentUser->id && isset($validated['is_active']) && ! $validated['is_active']) {
            return redirect()->back()->withErrors([
                'is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            ]);
        }

        // Proteksi: Admin biasa tidak boleh mengubah role user menjadi super_admin atau mengubah data super_admin
        if (! $currentUser->isSuperAdmin()) {
            if ($user->isSuperAdmin()) {
                abort(403, 'Anda tidak memiliki hak akses untuk mengubah data Super Admin.');
            }
            if ($validated['role'] === User::ROLE_SUPER_ADMIN) {
                abort(403, 'Hanya Super Admin yang dapat menetapkan role Super Admin.');
            }
        }

        $user->update([
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'role' => $validated['role'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return redirect()->back()->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    /**
     * Beralih status aktif / non-aktif pengguna.
     */
    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $currentUser = $request->user();

        if ($user->isMasterSuperAdmin()) {
            return redirect()->back()->withErrors([
                'error' => 'Akun Master Super Admin tidak dapat dinonaktifkan.',
            ]);
        }

        if ($user->id === $currentUser->id) {
            return redirect()->back()->withErrors([
                'error' => 'Anda tidak dapat mengubah status akun Anda sendiri.',
            ]);
        }

        if (! $currentUser->isSuperAdmin() && $user->isSuperAdmin()) {
            abort(403, 'Anda tidak dapat mengubah status akun Super Admin.');
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        $statusText = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->back()->with('success', "Akun {$user->name} berhasil {$statusText}.");
    }

    /**
     * Reset kata sandi pengguna secara langsung oleh administrator.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $currentUser = $request->user();

        if (! $currentUser->isSuperAdmin() && $user->isSuperAdmin()) {
            abort(403, 'Anda tidak dapat mereset password akun Super Admin.');
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        return redirect()->back()->with('success', "Kata sandi untuk {$user->name} berhasil direset.");
    }

    /**
     * Hapus akun pengguna.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $currentUser = $request->user();

        if ($user->isMasterSuperAdmin()) {
            return redirect()->back()->withErrors([
                'error' => 'Akun Master Super Admin tidak dapat dihapus.',
            ]);
        }

        if ($user->id === $currentUser->id) {
            return redirect()->back()->withErrors([
                'error' => 'Anda tidak dapat menghapus akun Anda sendiri.',
            ]);
        }

        if (! $currentUser->isSuperAdmin() && $user->isSuperAdmin()) {
            abort(403, 'Anda tidak dapat menghapus akun Super Admin.');
        }

        $userName = $user->name;
        $user->delete();

        return redirect()->back()->with('success', "Akun pengguna {$userName} berhasil dihapus.");
    }
}
