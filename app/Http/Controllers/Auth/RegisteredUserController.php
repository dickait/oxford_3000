<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register', [
            'captchaSrc' => captcha_src('default').'?t='.microtime(true),
            'securityQuestions' => User::SECURITY_QUESTIONS,
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'security_question' => ['required', 'string', 'in:'.implode(',', User::SECURITY_QUESTIONS)],
            'security_answer' => ['required', 'string', 'min:2', 'max:255'],
        ];

        if (! config('captcha.disable')) {
            $rules['captcha'] = ['required', 'captcha'];
        }

        $request->validate($rules, [
            'security_question.required' => 'Silakan pilih satu pertanyaan keamanan.',
            'security_question.in' => 'Pilihan pertanyaan keamanan tidak valid.',
            'security_answer.required' => 'Jawaban pertanyaan keamanan wajib diisi.',
            'security_answer.min' => 'Jawaban minimal 2 karakter.',
            'captcha.captcha' => 'Kode captcha tidak sesuai atau sudah kedaluwarsa.',
            'captcha.required' => 'Kode captcha wajib diisi.',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'security_question' => $request->security_question,
            'security_answer' => Hash::make(Str::lower(trim($request->security_answer))),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
