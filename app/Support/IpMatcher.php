<?php

namespace App\Support;

class IpMatcher
{
    /**
     * Check if a client IP matches any allowed exact IP or IPv4 CIDR entry.
     *
     * @param  array<int, string>  $allowedList
     */
    public static function matchesAny(?string $clientIp, array $allowedList): bool
    {
        $entries = array_values(array_filter(array_map('trim', $allowedList), fn (string $v): bool => $v !== ''));

        if ($entries === []) {
            return true;
        }

        if (! $clientIp) {
            return false;
        }

        foreach ($entries as $rule) {
            if ($rule === '*' || $rule === $clientIp) {
                return true;
            }

            if (str_contains($rule, '/') && self::ipInIpv4Cidr($clientIp, $rule)) {
                return true;
            }
        }

        return false;
    }

    public static function isValidRule(string $rule): bool
    {
        $rule = trim($rule);
        if ($rule === '') {
            return false;
        }

        if (filter_var($rule, FILTER_VALIDATE_IP) !== false) {
            return true;
        }

        if (str_contains($rule, '/')) {
            [$subnet, $prefix] = explode('/', $rule, 2);
            if (filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
                return false;
            }
            if (! ctype_digit($prefix)) {
                return false;
            }
            $prefixInt = (int) $prefix;

            return $prefixInt >= 0 && $prefixInt <= 32;
        }

        return false;
    }

    private static function ipInIpv4Cidr(string $ip, string $cidr): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            return false;
        }

        [$subnet, $prefix] = explode('/', $cidr, 2);
        if (filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false || ! ctype_digit($prefix)) {
            return false;
        }

        $prefixInt = (int) $prefix;
        if ($prefixInt < 0 || $prefixInt > 32) {
            return false;
        }

        $ipLong = ip2long($ip);
        $subnetLong = ip2long($subnet);
        if ($ipLong === false || $subnetLong === false) {
            return false;
        }

        if ($prefixInt === 0) {
            return true;
        }

        $mask = (-1 << (32 - $prefixInt)) & 0xFFFFFFFF;

        return (($ipLong & $mask) === ($subnetLong & $mask));
    }
}
