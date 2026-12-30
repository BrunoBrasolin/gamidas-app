<?php

namespace App\Policies;

use App\Models\HouseholdSettlement;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class HouseholdSettlementPolicy
{
    /**
     * As with a single payment, only who registered it can undo it.
     */
    public function delete(User $user, HouseholdSettlement $settlement): Response
    {
        if ($settlement->household_id !== $user->householdId()) {
            return Response::denyAsNotFound();
        }

        return $settlement->payer_user_id === $user->id
            ? Response::allow()
            : Response::deny('Somente quem registrou o acerto pode desfazê-lo.');
    }
}
