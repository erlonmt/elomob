<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (! $this->configured()) {
            return $this->failure('O login com Google ainda não está configurado.');
        }

        return Socialite::driver('google')->enablePKCE()->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->configured() || ! is_string($request->query('code')) || blank($request->query('code'))) {
            return $this->failure('Não foi possível entrar com Google. Tente novamente.');
        }

        try {
            $identity = Socialite::driver('google')->enablePKCE()->user();
        } catch (InvalidStateException|GuzzleException) {
            return $this->failure('Não foi possível entrar com Google. Tente novamente.');
        }

        $googleId = $identity->getId();
        $email = Str::lower(trim((string) $identity->getEmail()));

        if (! is_string($googleId) || blank($googleId) || strlen($googleId) > 255
            || strlen($email) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ($identity->getRaw()['email_verified'] ?? null) !== true) {
            return $this->failure('Use uma conta Google com e-mail verificado.');
        }

        $user = User::where('google_id', $googleId)->first();

        if (! $user) {
            if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return $this->emailConflict();
            }

            $user = new User([
                'name' => Str::substr($identity->getName() ?: Str::before($email, '@'), 0, 255),
                'email' => $email,
                'password' => Str::random(64),
            ]);
            $user->google_id = $googleId;
            $user->email_verified_at = now();

            try {
                $user->save();
            } catch (UniqueConstraintViolationException) {
                $user = User::where('google_id', $googleId)->first();
                if (! $user) {
                    return $this->emailConflict();
                }
            }
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function configured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    private function failure(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['google' => $message]);
    }

    private function emailConflict(): RedirectResponse
    {
        return $this->failure('Já existe uma conta com esse e-mail. Entre com sua senha ou recupere o acesso.');
    }
}
