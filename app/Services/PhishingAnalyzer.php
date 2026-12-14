<?php

namespace App\Services;

class PhishingAnalyzer
{
    // ---- Detection rules (easy to edit) ----
    private array $keywords = ['login', 'verify', 'update', 'account', 'secure', 'bank', 'password', 'confirm', 'signin', 'wallet'];

    private array $shorteners = ['bit.ly', 'tinyurl.com', 't.co', 'goo.gl', 'ow.ly', 'is.gd', 'buff.ly', 'cutt.ly', 'rb.gy'];

    // Score thresholds
    private int $suspiciousFrom = 3;
    private int $highRiskFrom   = 6;

    public function analyze(string $url): array
    {
        $parts  = parse_url($url);
        $host   = strtolower($parts['host'] ?? '');
        $scheme = strtolower($parts['scheme'] ?? '');
        $score  = 0;
        $reasons = [];

        // 1. HTTP instead of HTTPS
        if ($scheme !== 'https') {
            $score += 2;
            $reasons[] = 'Uses HTTP instead of HTTPS (connection is not encrypted).';
        }

        // 2. IP address instead of domain name
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $score += 3;
            $reasons[] = 'Uses an IP address instead of a normal domain name.';
        }

        // 3. Excessive subdomains (e.g. a.b.c.example.com)
        $labels = explode('.', $host);
        if (!filter_var($host, FILTER_VALIDATE_IP) && count($labels) > 4) {
            $score += 2;
            $reasons[] = 'Has too many subdomains (' . (count($labels) - 2) . '), which can hide the real domain.';
        }

        // 4. Misleading structure
        if (str_contains($url, '@')) {
            $score += 3;
            $reasons[] = 'Contains an "@" symbol, which can hide the real destination.';
        }
        if (substr_count($host, '-') >= 2) {
            $score += 1;
            $reasons[] = 'Domain contains several hyphens, common in fake lookalike domains.';
        }
        if (str_contains($host, 'xn--')) {
            $score += 2;
            $reasons[] = 'Uses punycode (xn--), which can disguise lookalike characters.';
        }

        // 5. Suspicious keywords (max +3 points)
        $found = array_filter($this->keywords, fn ($k) => str_contains(strtolower($url), $k));
        if ($found) {
            $score += min(count($found), 3);
            $reasons[] = 'Contains suspicious keywords: ' . implode(', ', $found) . '.';
        }

        // 6. URL shortener
        if (in_array($host, $this->shorteners, true)) {
            $score += 2;
            $reasons[] = 'Uses a URL shortening service, which hides the final destination.';
        }

        // 7. Unusual patterns
        if (strlen($url) > 75) {
            $score += 1;
            $reasons[] = 'URL is unusually long.';
        }
        if (isset($parts['port']) && !in_array($parts['port'], [80, 443])) {
            $score += 1;
            $reasons[] = 'Uses an unusual port number (' . $parts['port'] . ').';
        }

        // Classification
        if ($score >= $this->highRiskFrom) {
            $level = 'High Risk';  $class = 'danger';
        } elseif ($score >= $this->suspiciousFrom) {
            $level = 'Suspicious'; $class = 'warning';
        } else {
            $level = 'Low Risk';   $class = 'success';
        }

        if (empty($reasons)) {
            $reasons[] = 'No suspicious characteristics were found by the basic rules.';
        }

        return [
            'url'             => $url,
            'host'            => $host,
            'score'           => $score,
            'level'           => $level,
            'class'           => $class,
            'reasons'         => $reasons,
            'recommendations' => [
                'Do not enter passwords or personal data unless you are sure the site is genuine.',
                'Type the website address manually or use your saved bookmark.',
                'Check the sender and context of the message that gave you this link.',
                'Low Risk does NOT mean safe. This is a basic rule-based tool only.',
            ],
        ];
    }
}