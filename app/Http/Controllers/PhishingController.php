<?php

namespace App\Http\Controllers;

use App\Models\ScanHistory;
use App\Services\PhishingAnalyzer;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PhishingController extends Controller
{
    private const INVALID_URL = 'Enter a valid URL starting with http:// or https://.';

    public function index(): View
    {
        return view('phishing.index', ['result' => null]);
    }

    public function check(Request $request, PhishingAnalyzer $analyzer): View
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048', 'url:http,https'],
        ], [
            'url.required' => 'Please enter a URL.',
            'url.url' => self::INVALID_URL,
        ]);

        $result = $analyzer->analyze($validated['url']);

        if ($result === null) {
            throw ValidationException::withMessages(['url' => self::INVALID_URL]);
        }

        ScanHistory::record(
            'url',
            $result['url'],
            ScanHistory::levelFromTone($result['class']),
            min(100, $result['score'] * 10),
            ['reasons' => count($result['reasons'])]
        );

        return view('phishing.index', ['result' => $result]);
    }
}
