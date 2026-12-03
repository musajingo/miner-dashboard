<?php

use App\Rules\StratumUrl;

/**
 * Run the rule on a value and report whether it passed.
 */
function passesStratumUrl(mixed $value): bool
{
    $passed = true;

    (new StratumUrl)->validate('pool_url', $value, function () use (&$passed): void {
        $passed = false;
    });

    return $passed;
}

test('accepts valid pool URLs', function (string $url) {
    expect(passesStratumUrl($url))->toBeTrue();
})->with([
    'plain tcp' => 'stratum+tcp://btc.pool.com:3333',
    'encrypted ssl' => 'stratum+ssl://eu.pool.io:443',
    'IPv4 host' => 'stratum+tcp://10.0.0.5:3333',
    'hyphen and subdomains' => 'stratum+tcp://eu-west.btc.my-pool.com:25',
    'single-label host' => 'stratum+tcp://pool:3333',
    'highest port' => 'stratum+ssl://pool.com:65535',
    'mixed-case host' => 'stratum+tcp://BTC.Pool.com:3333',
]);

test('rejects invalid pool URLs', function (mixed $value) {
    expect(passesStratumUrl($value))->toBeFalse();
})->with([
    'http scheme' => 'http://pool.com:3333',
    'stratum without transport' => 'stratum://pool.com:3333',
    'unknown transport' => 'stratum+udp://pool.com:3333',
    'uppercase scheme' => 'STRATUM+TCP://pool.com:3333',
    'no port' => 'stratum+tcp://pool.com',
    'empty port' => 'stratum+tcp://pool.com:',
    'port 0' => 'stratum+tcp://pool.com:0',
    'port above 65535' => 'stratum+tcp://pool.com:70000',
    'port with leading zero' => 'stratum+tcp://pool.com:03333',
    'path after port' => 'stratum+tcp://pool.com:3333/path',
    'query string' => 'stratum+tcp://pool.com:3333?x=1',
    'user info before host' => 'stratum+tcp://user@pool.com:3333',
    'leading space' => ' stratum+tcp://pool.com:3333',
    'trailing space' => 'stratum+tcp://pool.com:3333 ',
    'new line' => "stratum+tcp://pool.com:3333\n",
    'impossible IPv4' => 'stratum+tcp://999.1.1.1:3333',
    'host starting with hyphen' => 'stratum+tcp://-pool.com:3333',
    'empty host' => 'stratum+tcp://:3333',
    'javascript' => 'javascript:alert(1)',
    'over 255 characters' => 'stratum+tcp://'.str_repeat('a', 63).'.'.str_repeat('b', 63).'.'.str_repeat('c', 63).'.'.str_repeat('d', 63).'.com:3333',
    'empty string' => '',
    'not a string' => 12345,
    'null' => null,
]);
