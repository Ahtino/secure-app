<?php

namespace App\Services;

/**
 * Rule-based suspicious message analyzer (no paid AI services).
 * It gives basic indicators only and cannot identify every scam.
 */
class MessageAnalyzer
{
    public function __construct(private readonly PhishingAnalyzer $urls)
    {
    }

    /** Each rule counts once, however many phrases match. */
    private function rules(): array
    {
        return [
            'urgency' => [
                'label'  => 'Urgent or pressuring language',
                'weight' => 15,
                'patterns' => [
                    '/\burgent(ly)?\b/i', '/\bimmediately\b/i', '/\bact now\b/i', '/\bright away\b/i',
                    '/\bwithin \d+ (hours?|minutes?|days?)\b/i', '/\blast (chance|warning|notice)\b/i',
                    '/\bexpires? (today|soon|tonight)\b/i', '/\basap\b/i',
                ],
            ],
            'threat' => [
                'label'  => 'Threats or fear',
                'weight' => 20,
                'patterns' => [
                    '/\baccount (has been |will be |is )?(suspended|locked|closed|blocked|disabled|terminated|limited)\b/i',
                    '/\blegal action\b/i', '/\bwill be (deleted|closed|suspended|reported)\b/i',
                    '/\bunauthori[sz]ed (login|access|activity|transaction)\b/i',
                    '/\bsuspicious (activity|login)\b/i', '/\b(police|arrest|lawsuit)\b/i',
                ],
            ],
            'credentials' => [
                'label'  => 'Asks for passwords, codes or card details',
                'weight' => 35,
                'patterns' => [
                    '/\b(send|share|give|enter|confirm|provide|reply with|tell me|type)\b.{0,40}\b(password|passcode|pin|otp|verification code|one[- ]time (code|password)|security code|2fa code|cvv|card number)\b/i',
                    '/\b(password|verification code|otp|pin)\b.{0,30}\b(send|share|reply)\b/i',
                    '/\bverify your (account|identity|password|details)\b/i',
                    '/\blog ?in to (verify|confirm|restore|unlock|keep)\b/i',
                ],
            ],
            'reward' => [
                'label'  => 'Fake reward or prize',
                'weight' => 20,
                'patterns' => [
                    '/\byou(\'ve| have)? (won|been selected)\b/i', '/\bcongratulations\b/i',
                    '/\bfree (gift|iphone|prize|money|crypto|vouchers?)\b/i',
                    '/\bclaim your (prize|reward|gift|bonus)\b/i', '/\b(lottery|giveaway)\b/i',
                ],
            ],
            'impersonation' => [
                'label'  => 'Possible impersonation',
                'weight' => 15,
                'patterns' => [
                    '/\bthis is (the |your )?(bank|support|security team|admin(istrator)?|it (department|support|help ?desk)|help ?desk|ceo|manager|boss)\b/i',
                    '/\b(bank|paypal|microsoft|apple|amazon|google|facebook|telegram|netflix) (support|security|team|department)\b/i',
                    '/\bdear (customer|user|account holder|valued (customer|member))\b/i',
                    '/\bnew (phone )?number\b/i', '/\bit\'?s me\b.{0,20}\b(your|new)\b/i',
                    '/\bon behalf of\b/i',
                ],
            ],
            'money' => [
                'label'  => 'Unusual request for money or personal information',
                'weight' => 30,
                'patterns' => [
                    '/\b(transfer|wire|send)\b.{0,20}\b(money|funds|payment|cash)\b/i',
                    '/\bgift cards?\b/i', '/\b(bitcoin|crypto|usdt|western union)\b/i',
                    '/\b(processing|release|clearance) fee\b/i', '/\bpay (a |the )?(fee|fine)\b/i',
                    '/\bbank (account|details)\b/i', '/\bsocial security\b/i',
                ],
            ],
            'attachment' => [
                'label'  => 'Pushes you to open or install something',
                'weight' => 15,
                'patterns' => [
                    '/\b(open|download|install|run|click)\b.{0,15}\b(the )?(attached|attachment|file|apk|app|update)\b/i',
                    '/\.(exe|apk|scr|zip|rar)\b/i',
                ],
            ],
            'secrecy' => [
                'label'  => 'Asks you to keep it secret',
                'weight' => 15,
                'patterns' => [
                    "/\\bdon'?t tell (anyone|anybody)\\b/i", '/\bkeep (this|it) (secret|confidential|between us)\b/i',
                    '/\bdo not share this (message|email)\b/i',
                ],
            ],
        ];
    }

    public function analyze(string $message): array
    {
        $score   = 0;
        $reasons = [];
        $found   = [];

        foreach ($this->rules() as $rule) {
            $phrases = [];
            foreach ($rule['patterns'] as $pattern) {
                if (preg_match_all($pattern, $message, $m)) {
                    foreach ($m[0] as $hit) {
                        $phrases[] = trim($hit);
                    }
                }
            }
            $phrases = array_slice(array_values(array_unique($phrases)), 0, 5);

            if ($phrases) {
                $score += $rule['weight'];
                $reasons[] = $rule['label'] . '.';
                $found[] = ['label' => $rule['label'], 'phrases' => $phrases];
            }
        }

        // Links inside the message (each one is analyzed as text only, never opened)
        $links = [];
        preg_match_all('~\bhttps?://[^\s<>"\']+|\bwww\.[^\s<>"\']+~i', $message, $m);
        foreach (array_slice(array_unique($m[0]), 0, 5) as $raw) {
            $link   = rtrim($raw, '.,;:!?)');
            $target = str_starts_with(strtolower($link), 'http') ? $link : 'http://' . $link;
            $r      = $this->urls->analyze($target);
            if ($r === null) {
                continue;
            }
            $links[] = ['url' => $link, 'label' => $r['level'], 'tone' => $r['class']];
        }
        if ($links) {
            $score += 10;
            $reasons[] = 'Contains ' . count($links) . ' link(s). Never click links you did not expect.';
            $tones = array_column($links, 'tone');
            if (in_array('danger', $tones, true)) {
                $score += 30;
                $reasons[] = 'At least one link shows multiple warning signs.';
            } elseif (in_array('warning', $tones, true)) {
                $score += 15;
                $reasons[] = 'At least one link shows warning signs.';
            }
        }

        $score = min(100, $score);
        $level = $score >= 60 ? 'High' : ($score >= 30 ? 'Medium' : 'Low');

        if (! $reasons) {
            $reasons[] = 'No common scam indicators were found. This does not prove the message is genuine.';
        }

        return [
            'score'   => $score,
            'level'   => $level,
            'class'   => ['High' => 'danger', 'Medium' => 'warning', 'Low' => 'success'][$level],
            'found'   => $found,
            'links'   => $links,
            'reasons' => $reasons,
            'recommendations' => [
                'Do not reply, click links or open attachments until you have verified the sender.',
                'Contact the person or company using a phone number or website you already trust.',
                'Never share passwords or verification codes. Real companies do not ask for them.',
                'Report the message to the platform (Telegram, email provider, etc.) and block the sender.',
                'This analyzer only checks basic indicators and cannot identify every scam.',
            ],
        ];
    }
}
