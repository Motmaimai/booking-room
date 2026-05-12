<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\YachtType;
use App\Models\Yacht;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Booking;
use App\Models\Room;
use App\Models\Contact;
use App\Models\Review;
use App\Models\Question;
use App\Models\Answer;

class SiteController extends Controller
{
    public function home()
    {
        return view('site.home');
    }

    public function hotels()
    {
        return view('site.hotels');
    }

    public function places()
    {
        return view('site.places');
    }

    public function placeDetail($slug)
    {
        return view('site.place-detail', compact('slug'));
    }

    public function roomDetail($id)
    {
        return view('site.room-detail');
    }
}
