<?php

namespace App\Http\Controllers;

use App\Services\PhishingAnalyzer;
use Illuminate\Http\Request;

class PhishingController extends Controller
{
    public function index()
    {
        return view('phishing.index', ['result' => null]);
    }

    public function check(Request $request, PhishingAnalyzer $analyzer)
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048', 'url:http,https'],
        ], [
            'url.required' => 'Please enter a URL.',
            'url.url'      => 'Enter a full URL starting with http:// or https://',
        ]);

        // The URL is only analysed as text. It is never visited or sent anywhere.
        $result = $analyzer->analyze($validated['url']);

        return view('phishing.index', ['result' => $result]);
    }
}