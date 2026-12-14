<?php

namespace App\Http\Controllers;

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

        return view('dashboard', compact('tips'));
    }
}