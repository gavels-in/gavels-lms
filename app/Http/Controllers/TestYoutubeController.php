<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class TestYoutubeController extends Controller
{
    public function test(Request $request)
    {
        $videoId = 'rSh0Y0fgJ8Y';
        $apiKey = config('services.youtube.key');

        $response = Http::get('https://www.googleapis.com/youtube/v3/videos', [
            'part' => 'contentDetails',
            'id' => $videoId,
            'key' => $apiKey,
        ]);

        dd($response->json());
    }
}
