<?php

namespace App\Http\Controllers;

use App\Models\ScanHistory;
use App\Services\PhishingAnalyzer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QrController extends Controller
{
    public function index(): View
    {
        return view('qr.index');
    }

    /**
     * Receives the text decoded from a QR code by the browser (the image itself
     * is never uploaded) and runs it through the link checker.
     * The destination is never opened.
     */
    public function analyze(Request $request, PhishingAnalyzer $analyzer): JsonResponse
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2048'],
        ]);

        $content = trim($validated['content']);
        $result  = preg_match('~^https?://~i', $content) ? $analyzer->analyze($content) : null;

        if ($result === null) {
            return response()->json([
                'is_url'  => false,
                'content' => $content,
                'message' => 'This QR code does not contain a normal web link. It may hold plain text, a phone number, Wi-Fi details or another action. Be careful before acting on it.',
            ]);
        }

        ScanHistory::record(
            'qr',
            $content,
            ScanHistory::levelFromTone($result['class']),
            min(100, ($result['score'] ?? 0) * 10),
            ['reasons' => count($result['reasons'])]
        );

        return response()->json([
            'is_url'          => true,
            'url'             => $result['url'],
            'host'            => $result['host'],
            'level'           => $result['level'],
            'tone'            => $result['class'],
            'reasons'         => $result['reasons'],
            'recommendations' => array_merge([
                'Do not open the destination until you have checked who placed the QR code.',
                'Prefer typing the official address yourself instead of scanning unknown QR codes.',
            ], $result['recommendations']),
        ]);
    }
}
