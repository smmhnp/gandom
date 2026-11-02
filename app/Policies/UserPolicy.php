<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isAdministrator();
    }

    public function view(User $actor, User $user): bool
    {
        return $actor->isAdministrator();
    }

    public function create(User $actor): bool
    {
        return $actor->isAdministrator();
    }

    public function update(User $actor, User $user): bool
    {
        return $actor->isAdministrator() && $actor->isNot($user);
    }

    public function delete(User $actor, User $user): bool
    {
        return $actor->isAdministrator() && $actor->isNot($user);
    }
}
