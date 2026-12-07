<?php

namespace App\Policies;

use App\Models\Credential;
use App\Models\User;

class CredentialPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'editor'], true);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function manage(User $user, Credential $credential): bool
    {
        return $this->viewAny($user) && ($credential->is_personal
            ? $credential->isOwnedBy($user)
            : $user->role === 'admin');
    }
}
