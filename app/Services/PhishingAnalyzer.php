<?php

namespace App\Services;

class PhishingAnalyzer
{
    private array $keywords = ['login', 'verify', 'update', 'account', 'secure', 'bank', 'password', 'confirm', 'signin', 'wallet'];

    private array $shorteners = ['bit.ly', 'tinyurl.com', 't.co', 'goo.gl', 'ow.ly', 'is.gd', 'buff.ly', 'cutt.ly', 'rb.gy'];

    /**
     * @return array{url: string, host: string, score: int, level: string, class: string, reasons: list<string>, recommendations: list<string>}|null
     */
    public function analyze(string $url): ?array
    {
        $parts = parse_url($url);
        $host = rtrim(strtolower($parts['host'] ?? ''), '.');
        $scheme = strtolower($parts['scheme'] ?? '');

        if ($host === '' || ! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $isIp = filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== false;
        $score = 0;
        $reasons = [];

        if ($scheme === 'http') {
            $score += 2;
            $reasons[] = 'The HTTP connection would be unencrypted.';
        }

        if ($isIp) {
            $score += 3;
            $reasons[] = 'The destination is an IP address rather than a domain name.';
        }

        if (! $isIp && substr_count($host, '.') > 3) {
            $score++;
            $reasons[] = 'The hostname has several dot-separated parts. Verify the full hostname carefully.';
        }

        if (isset($parts['user'])) {
            $score += 3;
            $reasons[] = 'The URL contains user information before the @ sign. Check the destination hostname shown above.';
        }
        if (preg_match('/(?:^|\.)xn--|[^\x00-\x7F]/', $host)) {
            $score += 2;
            $reasons[] = 'The hostname uses internationalized characters, which can resemble characters in other domains.';
        }

        $path = rawurldecode($parts['path'] ?? '');
        $words = preg_split('/[^a-z0-9]+/', strtolower($host.'/'.$path), -1, PREG_SPLIT_NO_EMPTY);
        $found = array_intersect($this->keywords, $words);
        if ($found !== []) {
            $score++;
            $reasons[] = 'The hostname or path contains words often used in phishing links: '.implode(', ', $found).'. Legitimate sites can use them too.';
        }

        if (in_array($host, $this->shorteners, true)) {
            $score += 2;
            $reasons[] = 'Uses a URL shortening service, which hides the final destination.';
        }

        $defaultPort = $scheme === 'https' ? 443 : 80;
        if (isset($parts['port']) && $parts['port'] !== $defaultPort) {
            $score++;
            $reasons[] = 'The URL uses a non-default port ('.$parts['port'].').';
        }

        [$level, $class] = match (true) {
            $score >= 6 => ['Multiple warning signs', 'danger'],
            $score > 0 => ['Warning signs found', 'warning'],
            default => ['No obvious warning signs', 'secondary'],
        };

        return [
            'url' => $url,
            'host' => $host,
            'score' => $score,
            'level' => $level,
            'class' => $class,
            'reasons' => $reasons ?: ['The URL text did not match any of the warning rules.'],
            'recommendations' => [
                'Do not enter passwords or personal data unless you are sure the site is genuine.',
                'Type the website address manually or use your saved bookmark.',
                'Check the sender and context of the message that gave you this link.',
            ],
        ];
    }
}
