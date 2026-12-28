<?php

namespace App\Policies;

use App\Models\ReturnRequest;
use App\Models\User;

class ReturnRequestPolicy
{
    public function view(User $user, ReturnRequest $returnRequest): bool
    {
        return $user->isAdmin() || (int) $returnRequest->user_id === (int) $user->id;
    }

    public function update(User $user, ReturnRequest $returnRequest): bool
    {
        return $user->isAdmin();
    }
}
