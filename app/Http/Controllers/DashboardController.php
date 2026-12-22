<?php

namespace App\Http\Controllers;

use App\Models\ScanHistory;

class DashboardController extends Controller
{
    public function index()
    {
        $tips = [
            'Never click links in unexpected emails or messages. Type the website address yourself.',
            'Use a long passphrase (4+ random words) instead of a short complex password.',
            'Use a different password for every account. A password manager helps.',
            'Turn on multi-factor authentication (MFA) wherever it is available.',
            'Check the domain name carefully: paypa1.com is not paypal.com.',
        ];

        $stats = [
            'urls' => ScanHistory::where('scan_type', 'url')->count(),
            'files' => ScanHistory::where('scan_type', 'file')->count(),
            'messages' => ScanHistory::where('scan_type', 'message')->count(),
            'qr' => ScanHistory::where('scan_type', 'qr')->count(),
            'flagged' => ScanHistory::whereIn('risk_level', ['medium', 'high'])->count(),
        ];
        $recent = ScanHistory::latest('id')->take(10)->get();

        return view('dashboard', compact('tips', 'stats', 'recent'));
    }
}