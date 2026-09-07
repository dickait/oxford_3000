<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetQuestionController extends Controller
{
    /**
     * Tampilkan form pemulihan kata sandi.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword', [
            'captchaSrc' => captcha_src('default').'?t='.microtime(true),
            'status' => session('status'),
        ]);
    }

    /**
     * Langkah 1: Cari akun berdasarkan email dan validasi captcha.
     * Mengembalikan pertanyaan keamanan milik user.
     *
     * @throws ValidationException
     */
    public function findAccount(Request $request): JsonResponse
    {
        $rules = [
            'email' => ['required', 'string', 'email'],
        ];

        if (! config('captcha.disable')) {
            $rules['captcha'] = ['required', 'captcha'];
        }

        $request->validate($rules, [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'captcha.required' => 'Kode captcha wajib diisi.',
            'captcha.captcha' => 'Kode captcha tidak sesuai atau sudah kedaluwarsa.',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || empty($user->security_question) || empty($user->security_answer)) {
            throw ValidationException::withMessages([
                'email' => 'Akun dengan alamat email ini tidak ditemukan atau belum mengatur pertanyaan keamanan.',
            ]);
        }

        session([
            'pwd_reset_email' => $user->email,
        ]);

        return response()->json([
            'success' => true,
            'question' => $user->security_question,
        ]);
    }

    /**
     * Langkah 2: Verifikasi jawaban pertanyaan keamanan.
     *
     * @throws ValidationException
     */
    public function verifyAnswer(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'security_answer' => ['required', 'string'],
        ], [
            'security_answer.required' => 'Jawaban pertanyaan keamanan wajib diisi.',
        ]);

        $throttleKey = 'pwd_reset_verify|'.Str::lower($request->email).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'security_answer' => "Terlalu banyak percobaan yang salah. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $user = User::where('email', $request->email)->first();

        if (! $user || empty($user->security_answer)) {
            RateLimiter::hit($throttleKey, 900);
            throw ValidationException::withMessages([
                'security_answer' => 'Jawaban pertanyaan keamanan tidak sesuai. Silakan periksa kembali.',
            ]);
        }

        $normalizedInput = Str::lower(trim($request->security_answer));

        if (! Hash::check($normalizedInput, $user->security_answer)) {
            RateLimiter::hit($throttleKey, 900);
            throw ValidationException::withMessages([
                'security_answer' => 'Jawaban pertanyaan keamanan tidak sesuai. Silakan periksa kembali.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $resetToken = Str::random(64);
        session([
            'pwd_reset_user_id' => $user->id,
            'pwd_reset_token' => $resetToken,
            'pwd_reset_expires_at' => now()->addMinutes(15),
        ]);

        return response()->json([
            'success' => true,
            'token' => $resetToken,
        ]);
    }

    /**
     * Langkah 3: Simpan kata sandi baru.
     *
     * @throws ValidationException
     */
    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $sessionUserId = session('pwd_reset_user_id');
        $sessionToken = session('pwd_reset_token');
        $expiresAt = session('pwd_reset_expires_at');

        if (! $sessionUserId || ! $sessionToken || $sessionToken !== $request->token || ($expiresAt && now()->greaterThan($expiresAt))) {
            throw ValidationException::withMessages([
                'password' => 'Sesi pemulihan kata sandi telah kedaluwarsa. Silakan ulangi langkah pemulihan dari awal.',
            ]);
        }

        $user = User::findOrFail($sessionUserId);
        $user->forceFill([
            'password' => Hash::make($request->password),
            'remember_token' => Str::random(60),
        ])->save();

        session()->forget([
            'pwd_reset_email',
            'pwd_reset_user_id',
            'pwd_reset_token',
            'pwd_reset_expires_at',
        ]);

        return redirect()->route('login')->with('status', 'Kata sandi berhasil diperbarui! Silakan masuk dengan kata sandi baru Anda.');
    }
}
