<?php

use PHPUnit\Framework\TestCase;

final class MembershipsUtilsTest extends TestCase {
    public function test_parse_stripe_signature_header_extracts_parts(): void {
        $parts = Blue_Bird_Media_Member_Market_Utils::parse_stripe_signature_header('t=1700000000,v1=abc123,v0=legacy');

        $this->assertSame('1700000000', $parts['t']);
        $this->assertSame('abc123', $parts['v1']);
        $this->assertSame('legacy', $parts['v0']);
    }

    public function test_normalize_webhook_log_entry_returns_defaults_for_non_array(): void {
        $entry = Blue_Bird_Media_Member_Market_Utils::normalize_webhook_log_entry('nope');

        $this->assertSame('', $entry['received_at']);
        $this->assertSame('', $entry['provider']);
        $this->assertSame('', $entry['event_type']);
        $this->assertSame('', $entry['status']);
        $this->assertSame('', $entry['error_code']);
    }
}
