<?php

test('shows no obvious warning signs for ordinary query text and keyword substrings', function () {
    $this->post(route('phishing.check'), [
        'url' => 'https://example.test/catalog/accounting?contact=help@example.test&section=login',
    ])->assertOk()
        ->assertSeeText('No obvious warning signs')
        ->assertSeeText('Destination hostname:')
        ->assertDontSeeText('user information before the @ sign');
});

test('warns about the relevant URL component and shows its destination hostname', function (string $url, string $hostname, string $warning) {
    $this->post(route('phishing.check'), ['url' => $url])
        ->assertOk()
        ->assertSeeText('Warning signs found')
        ->assertSee('<bdi dir="ltr">'.$hostname.'</bdi>', false)
        ->assertSeeText($warning);
})->with([
    'user information' => ['https://name@example.test/', 'example.test', 'user information before the @ sign'],
    'IPv6 address' => ['https://[2001:db8::1]/', '[2001:db8::1]', 'destination is an IP address'],
    'internationalized hostname' => ['https://bücher.example.test/', 'bücher.example.test', 'internationalized characters'],
    'shortener with trailing dot' => ['https://BIT.LY./sample', 'bit.ly', 'URL shortening service'],
    'encoded keyword in path' => ['https://example.test/%6Cogin', 'example.test', 'used in phishing links: login.'],
    'non-default HTTPS port' => ['https://example.test:80/', 'example.test', 'non-default port (80)'],
]);

test('shows multiple warning signs when several rules match', function () {
    $this->post(route('phishing.check'), ['url' => 'http://192.0.2.1/login'])
        ->assertOk()
        ->assertSeeText('Multiple warning signs')
        ->assertSeeText('HTTP connection would be unencrypted')
        ->assertSeeText('destination is an IP address');
});

test('rejects an invalid or unsupported web URL', function (string $url) {
    $this->from(route('phishing.index'))
        ->post(route('phishing.check'), ['url' => $url])
        ->assertRedirect(route('phishing.index'))
        ->assertSessionHasErrors(['url' => 'Enter a valid URL starting with http:// or https://.']);
})->with(['ftp://example.test', 'https://example.test:65536']);
