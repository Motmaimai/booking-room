<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class UserController extends Controller
{
    public function dashboard() {
        return view('user.dashboard');
    }

    public function placesCreate() {
        return view('user.places-create');
    }

    public function placesList() {
        return view('user.places');
    }

    public function myBookings() {
        return view('user.my-bookings');
    }
}
