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

        // Level & XP Formula: Level = 100 * (level ^ 1.5)
        $currentLevel = $user->level ?? 1;
        $currentXp = $user->xp ?? 0;
        $xpForNextLevel = (int) (100 * pow($currentLevel + 1, 1.5));
        $xpForCurrentLevel = (int) (100 * pow($currentLevel, 1.5));
        $levelProgressPercentage = min(100, max(0, (int) ((($currentXp - $xpForCurrentLevel) / max(1, $xpForNextLevel - $xpForCurrentLevel)) * 100)));

        $masteredCount = \App\Models\UserWordProgress::where('user_id', $user->id)
            ->mastered()
            ->count();

        $learningCount = \App\Models\UserWordProgress::where('user_id', $user->id)
            ->learning()
            ->count();

        $rankTitle = match (true) {
            $currentLevel >= 50 => 'Oxford Grandmaster 👑',
            $currentLevel >= 35 => 'Linguistic Master 🧙‍♂️',
            $currentLevel >= 20 => 'Oxford Scholar 🎓',
            $currentLevel >= 10 => 'Vocab Adventurer 🏹',
            $currentLevel >= 5 => 'Word Explorer 🚀',
            default => 'Vocab Novice 🌱',
        };

        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'stats' => [
                'level' => $currentLevel,
                'rankTitle' => $rankTitle,
                'xp' => $currentXp,
                'xpForNextLevel' => $xpForNextLevel,
                'levelProgressPercentage' => $levelProgressPercentage,
                'streakCount' => $user->streak_count ?? 0,
                'bestStreak' => $user->best_streak ?? 0,
                'freezeCount' => $user->streak_freeze_count ?? 0,
                'masteredCount' => $masteredCount,
                'learningCount' => $learningCount,
                'memberSince' => $user->created_at ? $user->created_at->format('d M Y') : 'Baru Bergabung',
            ],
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
