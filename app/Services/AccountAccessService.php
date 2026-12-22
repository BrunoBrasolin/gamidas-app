<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Takes back the access other people may have to an account when its
 * password changes. The AuthenticateSession middleware (bootstrap/app.php)
 * already refuses sessions and "remember me" cookies made with the old
 * password; ending the stored sessions also covers those that never made a
 * request with that middleware on.
 */
final class AccountAccessService
{
    /**
     * End the sessions of the user, except the given one.
     */
    public function endSessions(User $user, ?string $exceptSessionId = null): void
    {
        // Other drivers cannot look sessions up by user.
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::connection(config('session.connection'))
            ->table((string) config('session.table'))
            ->where('user_id', $user->id)
            ->when($exceptSessionId !== null, fn ($query) => $query->where('id', '!=', $exceptSessionId))
            ->delete();
    }

    /**
     * Remove every passkey: each one signs in without the password.
     */
    public function removePasskeys(User $user): void
    {
        $user->passkeys()->delete();
    }
}
