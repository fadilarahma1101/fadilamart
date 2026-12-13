<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

/**
 * Kebijakan otorisasi CRUD barang (hapus hanya untuk Admin).
 */
class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive() && ($user->isAdmin() || $user->isStaf());
    }

    public function view(User $user, Product $product): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->isActive() && $user->isAdmin();
    }

    public function update(User $user, Product $product): bool
    {
        return $user->isActive() && $user->isAdmin();
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->isActive() && $user->isAdmin();
    }
}
