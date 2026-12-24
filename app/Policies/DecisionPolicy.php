<?php

namespace App\Policies;

use App\Models\Decision;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DecisionPolicy
{
    /**
     * Decisions, with their pros and cons, are shared by every member of the
     * household.
     */
    public function view(User $user, Decision $decision): Response
    {
        return $decision->household_id === $user->householdId()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Decision $decision): Response
    {
        return $this->view($user, $decision);
    }

    public function delete(User $user, Decision $decision): Response
    {
        return $this->view($user, $decision);
    }
}
