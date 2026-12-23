<?php

namespace App\Http\Controllers;

use App\Services\Audit;
use App\Services\Privacy;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return view('profile', ['user' => $request->user()]);
    }

    public function privacy(Privacy $privacy)
    {
        return view('privacy', ['periods' => $privacy->periods()]);
    }

    public function data(Request $request, Privacy $privacy)
    {
        Audit::log('privacy.data_downloaded', $request->user());

        return response()->streamDownload(
            fn () => print (json_encode($privacy->export($request->user()), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)),
            'my-data.json', ['Content-Type' => 'application/json'],
        );
    }
}
