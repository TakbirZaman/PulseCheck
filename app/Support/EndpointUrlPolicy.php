<?php

namespace App\Support;

use RuntimeException;
use Throwable;

class EndpointUrlPolicy
{
    /**
     * Resolve a monitor target to one public IP and reject private, reserved,
     * malformed, credential-bearing, and unsupported URLs.
     */
    public static function resolvePublicAddress(string $url): array
    {
        $parts = parse_url($url);
        if (!$parts || !isset($parts['scheme'], $parts['host'])) {
            throw new RuntimeException('Invalid endpoint URL.');
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        if (str_starts_with($host, '[') && str_ends_with($host, ']')) {
            $host = substr($host, 1, -1);
        }
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        if (!in_array($scheme, ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['fragment'])
            || !in_array($port, [80, 443], true)
            || ($scheme === 'https' && $port !== 443)
            || ($scheme === 'http' && $port !== 80)
            || $host === '' || str_contains($host, '%') || str_ends_with($host, '.') || preg_match('/[^\\x20-\\x7e]/', $host)) {
            throw new RuntimeException('Only public HTTP/HTTPS endpoints on standard ports are allowed.');
        }

        $addresses = [];
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $addresses[] = $host;
        } else {
            if (!str_contains($host, '.') || !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
                throw new RuntimeException('Endpoint host must be a public DNS name or IP address.');
            }
            $records = @dns_get_record($host, DNS_A | DNS_AAAA);
            foreach (($records ?: []) as $record) {
                if (!empty($record['ip'])) $addresses[] = $record['ip'];
                if (!empty($record['ipv6'])) $addresses[] = $record['ipv6'];
            }
        }

        $addresses = array_values(array_unique($addresses));
        if (!$addresses) {
            throw new RuntimeException('Endpoint host did not resolve to a public IP address.');
        }
        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new RuntimeException('Private, loopback, link-local, and reserved IP addresses are not allowed.');
            }
        }

        return ['host' => $host, 'port' => $port, 'ip' => $addresses[0]];
    }

    public static function isAllowed(string $url): bool
    {
        try {
            self::resolvePublicAddress($url);
            return true;
        } catch (Throwable $exception) {
            return false;
        }
    }
}
