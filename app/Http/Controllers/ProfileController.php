<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        // Level & XP Formula: Level 1-100 (50 * (L-1)^2 + 15 * (L-1)^2.2)
        $currentLevel = $user->level ?? 1;
        $currentXp = $user->xp ?? 0;
        $xpForCurrentLevel = \App\Models\User::getRequiredXpForLevel($currentLevel);
        $xpForNextLevel = \App\Models\User::getRequiredXpForLevel($currentLevel + 1);

        $xpInLevel = max(0, $currentXp - $xpForCurrentLevel);
        $xpLevelDiff = max(1, $xpForNextLevel - $xpForCurrentLevel);
        $levelProgressPercentage = min(100, max(0, (int) round(($xpInLevel / $xpLevelDiff) * 100)));

        $masteredCount = \App\Models\UserWordProgress::where('user_id', $user->id)
            ->mastered()
            ->count();

        $learningCount = \App\Models\UserWordProgress::where('user_id', $user->id)
            ->learning()
            ->count();

        $rankDetails = $user->rank_details;

        $allTiers = [
            [
                'tier' => 'bronze',
                'name' => 'Novice Explorer',
                'badge' => '🥉',
                'level_range' => 'Level 1 – 15',
                'min_level' => 1,
                'max_level' => 15,
                'min_xp' => \App\Models\User::getRequiredXpForLevel(1),
                'cefr_focus' => 'A1 Beginner (Dasar)',
                'desc' => 'Membangun fondasi 1.000 kata dasar pertama.',
                'gradient' => 'from-amber-900/40 via-amber-800/20 to-slate-900',
                'border' => 'border-amber-700/50',
                'text_color' => 'text-amber-400',
            ],
            [
                'tier' => 'silver',
                'name' => 'Apprentice Blaster',
                'badge' => '🥈',
                'level_range' => 'Level 16 – 30',
                'min_level' => 16,
                'max_level' => 30,
                'min_xp' => \App\Models\User::getRequiredXpForLevel(16),
                'cefr_focus' => 'A2 Elementary (Menengah Bawah)',
                'desc' => 'Mengembangkan kosakata percakapan dan situasi sehari-hari.',
                'gradient' => 'from-slate-800/60 via-slate-700/20 to-slate-900',
                'border' => 'border-slate-500/50',
                'text_color' => 'text-slate-300',
            ],
            [
                'tier' => 'gold',
                'name' => 'Master Scholar',
                'badge' => '🥇',
                'level_range' => 'Level 31 – 50',
                'min_level' => 31,
                'max_level' => 50,
                'min_xp' => \App\Models\User::getRequiredXpForLevel(31),
                'cefr_focus' => 'B1 Intermediate (Menengah)',
                'desc' => 'Kemampuan memahami opini, narasi, dan konteks profesional.',
                'gradient' => 'from-amber-500/20 via-yellow-500/10 to-slate-900',
                'border' => 'border-amber-500/50',
                'text_color' => 'text-yellow-300',
            ],
            [
                'tier' => 'platinum',
                'name' => 'Grandmaster Polyglot',
                'badge' => '💎',
                'level_range' => 'Level 51 – 75',
                'min_level' => 51,
                'max_level' => 75,
                'min_xp' => \App\Models\User::getRequiredXpForLevel(51),
                'cefr_focus' => 'B2 Upper-Intermediate (Menengah Atas)',
                'desc' => 'Penguasaan kosakata akademik, literatur, dan diskusi teknis.',
                'gradient' => 'from-cyan-500/20 via-blue-500/10 to-slate-900',
                'border' => 'border-cyan-400/50',
                'text_color' => 'text-cyan-300',
            ],
            [
                'tier' => 'amethyst',
                'name' => 'Supreme Linguist',
                'badge' => '🔮',
                'level_range' => 'Level 76 – 99',
                'min_level' => 76,
                'max_level' => 99,
                'min_xp' => \App\Models\User::getRequiredXpForLevel(76),
                'cefr_focus' => 'C1 Advanced (Mahir Oxford)',
                'desc' => 'Pemahaman nuansa bahasa tingkat lanjut dan ekspresi kompleks.',
                'gradient' => 'from-purple-500/20 via-pink-500/10 to-slate-900',
                'border' => 'border-purple-400/50',
                'text_color' => 'text-purple-300',
            ],
            [
                'tier' => 'radiant',
                'name' => 'Oxford Legend',
                'badge' => '👑',
                'level_range' => 'Level 100 (Max)',
                'min_level' => 100,
                'max_level' => 100,
                'min_xp' => \App\Models\User::getRequiredXpForLevel(100),
                'cefr_focus' => '100% Oxford 3000 & 5000 Mastery',
                'desc' => 'Puncak penguasaan bahasa Inggris Oxford tingkat tertinggi.',
                'gradient' => 'from-amber-400/30 via-pink-500/20 to-purple-600/30',
                'border' => 'border-amber-400/80',
                'text_color' => 'text-amber-300',
            ],
        ];

        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'stats' => [
                'level' => $currentLevel,
                'rankTitle' => $rankDetails['title'] . ' ' . $rankDetails['badge'],
                'rankDetails' => $rankDetails,
                'xp' => $currentXp,
                'xpForNextLevel' => $xpForNextLevel,
                'xpForCurrentLevel' => $xpForCurrentLevel,
                'xpNeededForNext' => max(0, $xpForNextLevel - $currentXp),
                'levelProgressPercentage' => $levelProgressPercentage,
                'streakCount' => $user->streak_count ?? 0,
                'bestStreak' => $user->best_streak ?? 0,
                'freezeCount' => $user->streak_freeze_count ?? 0,
                'masteredCount' => $masteredCount,
                'learningCount' => $learningCount,
                'memberSince' => $user->created_at ? $user->created_at->format('d M Y') : 'Baru Bergabung',
            ],
            'allTiers' => $allTiers,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
