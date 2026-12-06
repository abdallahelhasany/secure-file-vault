<?php

namespace Tests\Unit;

use App\Models\ShareLink;
use Tests\TestCase;

/**
 * The status decides the message and the HTTP code an anonymous visitor sees,
 * so the order of the checks matters: revoked beats expired beats used up.
 */
class ShareLinkStatusTest extends TestCase
{
    /** @param array<string, mixed> $attributes */
    private function makeLink(array $attributes = []): ShareLink
    {
        return new ShareLink(array_merge([
            'expires_at' => now()->addHour(),
            'download_count' => 0,
        ], $attributes));
    }

    public function test_a_link_with_time_and_downloads_left_is_active(): void
    {
        $link = $this->makeLink();

        $this->assertSame(ShareLink::ACTIVE, $link->status());
        $this->assertTrue($link->isActive());
    }

    public function test_a_past_expiry_makes_the_link_expired(): void
    {
        $link = $this->makeLink(['expires_at' => now()->subMinute()]);

        $this->assertSame(ShareLink::EXPIRED, $link->status());
        $this->assertFalse($link->isActive());
    }

    public function test_revoked_wins_over_expired_and_used_up(): void
    {
        $link = $this->makeLink([
            'expires_at' => now()->subMinute(),
            'max_downloads' => 1,
            'download_count' => 1,
            'revoked_at' => now()->subMinute(),
        ]);

        $this->assertSame(ShareLink::REVOKED, $link->status());
    }

    public function test_expired_wins_over_used_up(): void
    {
        $link = $this->makeLink([
            'expires_at' => now()->subMinute(),
            'max_downloads' => 1,
            'download_count' => 1,
        ]);

        $this->assertSame(ShareLink::EXPIRED, $link->status());
    }

    public function test_the_link_is_exhausted_once_the_last_slot_is_taken(): void
    {
        $link = $this->makeLink(['max_downloads' => 2, 'download_count' => 1]);
        $this->assertSame(ShareLink::ACTIVE, $link->status());

        $link->download_count = 2;
        $this->assertSame(ShareLink::EXHAUSTED, $link->status());
        $this->assertFalse($link->isActive());
    }

    public function test_a_link_without_a_download_limit_is_never_exhausted(): void
    {
        $link = $this->makeLink(['max_downloads' => null, 'download_count' => 500]);

        $this->assertSame(ShareLink::ACTIVE, $link->status());
    }

    public function test_has_passphrase_follows_the_stored_hash(): void
    {
        $this->assertFalse($this->makeLink()->hasPassphrase());
        $this->assertTrue($this->makeLink(['passphrase_hash' => 'bcrypt-hash'])->hasPassphrase());
    }
}
