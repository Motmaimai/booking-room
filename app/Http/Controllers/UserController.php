<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;

class UserController extends Controller
{
    public function dashboard() {
        return view('user.dashboard');
    }

    public function placesCreate() {
        return view('user.places-create');
    }

    public function myBookings() {
        return view('user.my-bookings');
    }

    public function profile($id) {
        $user =  User::findOrFail($id);
        return view('user.profile', compact('user'));
    }

    public function itineraryCreate() {
        return view('user.itinerary-create');
    }

    public function notifications() {
        return view('user.notifications');
    }
}
