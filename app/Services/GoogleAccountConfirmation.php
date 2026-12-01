<?php

namespace App\Services;

use Illuminate\Http\Request;

class GoogleAccountConfirmation
{
    public const SESSION_KEY = 'auth.google_confirmed';

    public static function valid(Request $request): bool
    {
        $confirmation = $request->session()->get(self::SESSION_KEY, []);

        return $request->user()?->google_id !== null
            && ($confirmation['user_id'] ?? null) === $request->user()->id
            && ($confirmation['expires_at'] ?? 0) > now()->timestamp;
    }
}
