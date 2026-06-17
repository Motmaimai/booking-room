<?php

namespace App\Traits;

trait HasTravelRank
{
    public function getRankTitle(float $progressPercentage): string
    {
        if ($progressPercentage == 100) {
            return __('38d4babe-bb09-4b8b-b5a3-a70c5821f4e3') . ' 👑';
        } elseif ($progressPercentage >= 70) {
            return __('b27a0c3e-ef57-4620-b966-e612c14c1f15') . ' 🌟';
        } elseif ($progressPercentage >= 40) {
            return __('19708d19-4b7a-4d1a-8526-0a1c2b8679f6') . ' 🧭';
        } elseif ($progressPercentage >= 15) {
            return __('5ac34373-cb1f-4bca-a2ea-e8ee8e57ad40') . ' 🏃‍♂️';
        } elseif ($progressPercentage > 0) {
            return __('d649c16f-bdaf-4596-b9fe-be33136141ba') . ' 🎒';
        }

        return __('47ea0418-757c-4e23-8daf-30c45bd91a18') . ' 📍';
    }

    public function getLevelData(int $count): array
    {
        if ($count >= 150) {
            return ['level' => floor($count / 10) + 5, 'title' => 'Mythic 🌟'];
        } elseif ($count >= 80) {
            return ['level' => 15, 'title' => 'Legend ⚔️'];
        } elseif ($count >= 50) {
            return ['level' => 12, 'title' => 'Explorer 🧭'];
        } elseif ($count >= 30) {
            return ['level' => 8, 'title' => 'Adventurer 🗺️'];
        } elseif ($count >= 10) {
            return ['level' => 4, 'title' => 'Roamer 👟'];
        } elseif ($count > 0) {
            return ['level' => 2, 'title' => 'Beginner 🪵'];
        }

        return ['level' => 1, 'title' => 'Newbie 🥚'];
    }
}
