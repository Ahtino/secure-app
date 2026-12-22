<?php

namespace App\Http\Controllers;

use App\Models\ScanHistory;
use App\Services\MessageAnalyzer;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(): View
    {
        return view('messages.index', ['result' => null]);
    }

    public function analyze(Request $request, MessageAnalyzer $analyzer): View
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:5', 'max:5000'],
        ], [
            'message.required' => 'Please paste a message to analyze.',
            'message.min'      => 'The message is too short to analyze.',
            'message.max'      => 'The message is too long (limit 5000 characters).',
        ]);

        $result = $analyzer->analyze($validated['message']);

        // The message text itself is NOT stored, only its length and the outcome.
        ScanHistory::record(
            'message',
            'Message (' . mb_strlen($validated['message']) . ' characters)',
            $result['level'],
            $result['score'],
            ['indicators' => count($result['found']), 'links' => count($result['links'])]
        );

        return view('messages.index', ['result' => $result]);
    }
}
