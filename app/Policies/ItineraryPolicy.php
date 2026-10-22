<?php

namespace App\Policies;

use App\Models\Itinerary;
use App\Models\User;

class ItineraryPolicy
{
    /**
     * Chỉ người tạo mới được sửa lịch trình (super_admin được cho qua bởi Gate::before).
     */
    public function update(User $user, Itinerary $itinerary): bool
    {
        return $itinerary->user_id === $user->id;
    }

    public function delete(User $user, Itinerary $itinerary): bool
    {
        return $itinerary->user_id === $user->id;
    }
}
