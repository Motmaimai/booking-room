<?php

namespace App\Http\Controllers;

use App\Models\Itinerary;
use App\Models\Place;
use App\Models\Hotel;
use Illuminate\Support\Facades\Response;

class SitemapController extends Controller
{
    public function index()
    {
        $content = view('sitemap', [
            'itineraries' => Itinerary::latest()->get(),
            'places'      => Place::latest()->get(),
            'hotels'      => Hotel::latest()->get(),
        ]);

        return Response::make($content, 200, [
            'Content-Type' => 'application/xml'
        ]);
    }
}
