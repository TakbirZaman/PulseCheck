<?php

namespace App\Support;

use InvalidArgumentException;

class PublicUrlValidator
{
    /**
     * Accept only public HTTP(S) destinations. Resolve every returned address
     * and reject the URL if any address is private, reserved, or malformed.
     */
    public static function assertSafe(string $url): void
    {
        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new InvalidArgumentException('Enter a valid public HTTP or HTTPS URL.');
        }

        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Only HTTP and HTTPS URLs are allowed.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidArgumentException('URLs containing credentials are not allowed.');
        }

        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        if (!in_array($port, [80, 443], true)) {
            throw new InvalidArgumentException('Only standard HTTP and HTTPS ports are allowed.');
        }

        $host = strtolower(trim($parts['host'], '[]'));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new InvalidArgumentException('Private and local network destinations are not allowed.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            self::assertPublicIp($host);
            return;
        }

        if (filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
            throw new InvalidArgumentException('Enter a valid public hostname.');
        }

        $addresses = [];
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                if (!empty($record['ip'])) $addresses[] = $record['ip'];
                if (!empty($record['ipv6'])) $addresses[] = $record['ipv6'];
            }
        }
        if (!$addresses) {
            $ipv4 = @gethostbynamel($host);
            if (is_array($ipv4)) $addresses = array_merge($addresses, $ipv4);
        }
        $addresses = array_values(array_unique($addresses));

        if (!$addresses) {
            throw new InvalidArgumentException('The hostname could not be resolved to a public address.');
        }

        foreach ($addresses as $address) {
            self::assertPublicIp($address);
        }
    }

    private static function assertPublicIp(string $ip): void
    {
        $valid = filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );
        if ($valid === false) {
            throw new InvalidArgumentException('Private, reserved, and loopback IP addresses are not allowed.');
        }
    }
}
