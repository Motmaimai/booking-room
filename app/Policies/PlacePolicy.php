<?php

namespace App\Policies;

use App\Models\Place;
use App\Models\User;

class PlacePolicy
{
    /**
     * Chỉ người đăng mới được sửa địa điểm (super_admin được cho qua bởi Gate::before).
     */
    public function update(User $user, Place $place): bool
    {
        return $place->user_id === $user->id;
    }

    public function delete(User $user, Place $place): bool
    {
        return $place->user_id === $user->id;
    }
}
