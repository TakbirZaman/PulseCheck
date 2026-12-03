<?php

namespace Tests\Unit;

use App\Support\EndpointUrlPolicy;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class EndpointUrlPolicyTest extends TestCase
{
    public function test_loopback_addresses_are_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        EndpointUrlPolicy::resolvePublicAddress('http://127.0.0.1');
    }

    public function test_link_local_metadata_addresses_are_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        EndpointUrlPolicy::resolvePublicAddress('http://169.254.169.254');
    }

    public function test_ipv6_loopback_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        EndpointUrlPolicy::resolvePublicAddress('http://[::1]');
    }

    public function test_non_standard_ports_are_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        EndpointUrlPolicy::resolvePublicAddress('https://8.8.8.8:8443');
    }

    public function test_credentials_in_urls_are_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        EndpointUrlPolicy::resolvePublicAddress('https://user:pass@example.com');
    }

    public function test_public_ipv4_literal_is_accepted(): void
    {
        $target = EndpointUrlPolicy::resolvePublicAddress('https://8.8.8.8');
        $this->assertSame('8.8.8.8', $target['ip']);
        $this->assertSame(443, $target['port']);
    }
}
