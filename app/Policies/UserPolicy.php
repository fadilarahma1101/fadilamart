<?php

namespace App\Policies;

use App\Models\User;

/**
 * Kebijakan otorisasi manajemen pengguna (khusus Admin).
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive() && $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isActive() && $user->isAdmin();
    }

    public function update(User $user, User $target): bool
    {
        return $user->isActive() && $user->isAdmin() && $user->id !== $target->id;
    }
}
