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
    public function index()
    {
        return view('site.index');
    }

    public function roomDetail($id)
    {
        return view('site.room-detail');
    }
}
