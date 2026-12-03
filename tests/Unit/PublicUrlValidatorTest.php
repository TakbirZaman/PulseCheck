<?php

namespace Tests\Unit;

use App\Support\PublicUrlValidator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PublicUrlValidatorTest extends TestCase
{
    public function test_rejects_loopback_and_private_ip_addresses(): void
    {
        foreach (['http://127.0.0.1', 'http://10.0.0.1', 'http://192.168.1.10', 'http://169.254.169.254'] as $url) {
            try {
                PublicUrlValidator::assertSafe($url);
                $this->fail("Expected {$url} to be rejected.");
            } catch (InvalidArgumentException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }
    }

    public function test_rejects_non_http_schemes_and_credentials(): void
    {
        foreach (['file:///etc/passwd', 'ftp://example.com', 'http://user:pass@example.com'] as $url) {
            try {
                PublicUrlValidator::assertSafe($url);
                $this->fail("Expected {$url} to be rejected.");
            } catch (InvalidArgumentException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }
    }

    public function test_rejects_non_standard_ports(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PublicUrlValidator::assertSafe('http://example.com:8080');
    }
}
