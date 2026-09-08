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

        $allTiers = \App\Models\User::getAllTiers();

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
