<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Place;
use App\Models\Itinerary;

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
        // Tìm địa điểm theo slug, nếu không thấy sẽ trả về 404
        $place = Place::with(['user', 'images', 'likes', 'comments.user', 'province.translations', 'category.translations'])->where('slug', $slug)->firstOrFail();

        // Tăng lượt xem lên 1 đơn vị
        $place->increment('views');

        // Trả về view kèm theo dữ liệu của địa điểm
        return view('site.place-detail', compact('place'));
    }

    public function itineraries()
    {
        return view('site.itineraries');
    }

    public function favorites()
    {
        return view('site.favorites');
    }

    public function itineraryDetail($slug)
    {
        // Tìm lịch trình theo slug, kèm theo các mối quan hệ cần thiết
        $itinerary = Itinerary::where('slug', $slug)
            ->with(['user', 'days'])
            ->firstOrFail();

        // Tăng lượt xem lên 1 đơn vị
        $itinerary->increment('views');

        return view('site.itinerary-detail', compact('itinerary'));
    }

    public function terms()
    {
        return view('site.terms');
    }

    public function privacy()
    {
        return view('site.privacy');
    }

    public function cookies()
    {
        return view('site.cookies');
    }
}
