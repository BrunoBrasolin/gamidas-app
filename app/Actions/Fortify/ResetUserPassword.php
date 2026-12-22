<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Models\User;
use App\Services\AccountAccessService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    public function __construct(private readonly AccountAccessService $access)
    {
        //
    }

    /**
     * Validate and reset the user's forgotten password. This is how an
     * account is recovered, so every session and passkey goes with it.
     *
     * @param  array<string, string>  $input
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        DB::transaction(function () use ($user, $input) {
            $user->forceFill([
                'password' => $input['password'],
            ])->save();

            $this->access->removePasskeys($user);
            $this->access->endSessions($user);
        });
    }
}
