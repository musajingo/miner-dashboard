<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * A mining pool address: stratum+tcp:// or stratum+ssl://, then a host and a port.
 * Example: stratum+tcp://btc.pool.com:3333
 */
class StratumUrl implements ValidationRule
{
    private const MAX_LENGTH = 255;

    /**
     * Scheme, host, port. Nothing before the host (no user@) and nothing after the port.
     * The port has no leading zero; its range is checked separately.
     * IPv6 hosts like [::1] are rejected on purpose: pools use hostnames or IPv4.
     */
    private const PATTERN = '#^stratum\+(?:tcp|ssl)://(?<host>[^:/?\#@\s]+):(?<port>[1-9][0-9]{0,4})$#D';

    /**
     * One or more DNS labels: letters, digits and inner hyphens, 1-63 characters each.
     */
    private const HOSTNAME = '/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*$/iD';

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->isValid($value)) {
            $fail('The :attribute must look like stratum+tcp://pool.example.com:3333 (stratum+tcp:// or stratum+ssl://, a host and a port).');
        }
    }

    private function isValid(mixed $value): bool
    {
        if (! is_string($value) || strlen($value) > self::MAX_LENGTH) {
            return false;
        }

        if (! preg_match(self::PATTERN, $value, $parts)) {
            return false;
        }

        return $this->isValidHost($parts['host']) && (int) $parts['port'] <= 65535;
    }

    private function isValidHost(string $host): bool
    {
        // Digits and dots only means it's meant as an IPv4 address, so it must be a real one.
        if (preg_match('/^[0-9.]+$/', $host)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
        }

        return preg_match(self::HOSTNAME, $host) === 1;
    }
}
