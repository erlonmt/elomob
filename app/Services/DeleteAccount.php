<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteAccount
{
    public function delete(User $user): void
    {
        DB::transaction(function () use ($user) {
            $account = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $account->tripSearches()->delete();
            $account->tokens()->delete();
            $account->delete();
        }, 3);
    }
}
