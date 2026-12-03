<?php

namespace Tests\Feature;

use App\Models\AccessLog;
use App\Models\ShareLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ShareLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_creates_a_link_and_the_token_is_stored_hashed(): void
    {
        $owner = User::factory()->editor()->create();
        $file = $this->upload($owner);

        $response = $this->actingAs($owner)->post(route('links.store', $file), [
            'ttl_hours' => 2, 'max_downloads' => 3, 'passphrase' => 'correct horse', 'label' => 'Audit',
        ])->assertRedirect();

        $url = session('new_link');
        $this->assertStringContainsString('/s/', $url);
        $token = basename($url);
        $link = ShareLink::firstOrFail();

        $this->assertSame(hash('sha256', $token), $link->token_hash);
        $this->assertNotSame($token, $link->token_hash);
        $this->assertStringNotContainsString($token, json_encode($link->getAttributes()));
        $this->assertNotSame('correct horse', $link->passphrase_hash);
        $this->assertTrue(password_verify('correct horse', $link->passphrase_hash));
        $this->assertSame(3, $link->max_downloads);
        $this->assertEqualsWithDelta(now()->addHours(2)->timestamp, $link->expires_at->timestamp, 5);
        $this->assertArrayNotHasKey('token_hash', $link->toArray());
    }

    public function test_link_validation(): void
    {
        $owner = User::factory()->create();
        $file = $this->upload($owner);

        $this->actingAs($owner)->post(route('links.store', $file), ['ttl_hours' => 0])->assertSessionHasErrors('ttl_hours');
        $this->actingAs($owner)->post(route('links.store', $file), ['ttl_hours' => 99999])->assertSessionHasErrors('ttl_hours');
        $this->actingAs($owner)->post(route('links.store', $file), ['ttl_hours' => 1, 'passphrase' => 'abc'])->assertSessionHasErrors('passphrase');
        $this->actingAs($owner)->post(route('links.store', $file), ['ttl_hours' => 1, 'max_downloads' => 0])->assertSessionHasErrors('max_downloads');
        $this->assertDatabaseCount('share_links', 0);
    }

    public function test_anonymous_visitor_downloads_through_a_valid_link_and_it_is_logged(): void
    {
        $file = $this->upload(User::factory()->create(), 'report.txt', 'body');
        ['link' => $link, 'token' => $token] = $this->link($file);

        $this->get(route('share.show', $token))->assertOk()->assertSee('report.txt');
        $this->get(route('share.download', $token))->assertOk()->assertDownload('report.txt');

        $this->assertSame(1, $link->fresh()->download_count);
        $log = AccessLog::where('action', 'download')->firstOrFail();
        $this->assertSame('allowed', $log->outcome);
        $this->assertSame($link->id, $log->share_link_id);
        $this->assertSame($file->id, $log->vault_file_id);
        $this->assertNull($log->user_id);
        $this->assertNotNull($log->ip);
        $this->assertDatabaseHas('access_logs', ['action' => 'view', 'outcome' => 'allowed', 'share_link_id' => $link->id]);
    }

    public function test_expired_link_is_refused_cleanly_and_logged(): void
    {
        $file = $this->upload(User::factory()->create());
        ['link' => $link, 'token' => $token] = $this->link($file, null, ['expires' => now()->subMinute()]);

        $this->get(route('share.show', $token))->assertStatus(410)->assertSee('This link has expired');
        $this->get(route('share.download', $token))->assertStatus(410)->assertSee('expired');

        $this->assertSame(0, $link->fresh()->download_count);
        $this->assertSame(2, AccessLog::where(['outcome' => 'denied', 'reason' => 'expired', 'share_link_id' => $link->id])->count());
    }

    public function test_link_expires_when_time_passes(): void
    {
        $file = $this->upload(User::factory()->create());
        ['token' => $token] = $this->link($file, null, ['expires' => now()->addHour()]);

        $this->get(route('share.download', $token))->assertOk();
        $this->travel(61)->minutes();
        $this->get(route('share.download', $token))->assertStatus(410);
    }

    public function test_download_limit_is_enforced(): void
    {
        $file = $this->upload(User::factory()->create());
        ['link' => $link, 'token' => $token] = $this->link($file, null, ['max' => 2]);

        $this->get(route('share.download', $token))->assertOk();
        $this->get(route('share.download', $token))->assertOk();
        $this->get(route('share.download', $token))->assertStatus(410)->assertSee('download limit');

        $this->assertSame(2, $link->fresh()->download_count);
        $this->assertSame('exhausted', $link->fresh()->status());
        $this->assertDatabaseHas('access_logs', ['reason' => 'exhausted', 'outcome' => 'denied', 'action' => 'download']);
        $this->assertSame(2, AccessLog::where(['action' => 'download', 'outcome' => 'allowed'])->count());
    }

    public function test_the_last_download_slot_can_only_be_taken_once(): void
    {
        $file = $this->upload(User::factory()->create());
        ['link' => $link] = $this->link($file, null, ['max' => 1]);
        $service = app(\App\Services\ShareLinkService::class);

        // Two requests hold the same stale model, as they would when racing.
        $first = ShareLink::find($link->id);
        $second = ShareLink::find($link->id);

        $this->assertTrue($service->claimDownload($first));
        $this->assertFalse($service->claimDownload($second));
        $this->assertSame(1, $link->fresh()->download_count);
    }

    public function test_revoked_link_is_refused_cleanly_and_logged(): void
    {
        $owner = User::factory()->create();
        $file = $this->upload($owner);
        ['link' => $link, 'token' => $token] = $this->link($file);

        $this->get(route('share.download', $token))->assertOk();
        $this->actingAs($owner)->delete(route('links.destroy', [$file, $link]))->assertRedirect();

        $this->assertNotNull($link->fresh()->revoked_at);
        $this->get(route('share.show', $token))->assertStatus(410)->assertSee('revoked');
        $this->get(route('share.download', $token))->assertStatus(410);
        $this->assertSame(2, AccessLog::where(['reason' => 'revoked', 'outcome' => 'denied'])->count());
        $this->assertSame(1, $link->fresh()->download_count);
    }

    public function test_unknown_token_is_a_404_and_is_logged_without_a_file(): void
    {
        $this->get(route('share.show', 'not-a-real-token'))->assertNotFound()->assertSee('does not exist');
        $this->get(route('share.download', 'not-a-real-token'))->assertNotFound();

        $this->assertSame(2, AccessLog::where(['reason' => 'unknown_link', 'outcome' => 'denied', 'vault_file_id' => null])->count());
    }

    public function test_wrong_passphrase_then_right_one(): void
    {
        $file = $this->upload(User::factory()->create(), 'secret.txt', 'classified');
        ['link' => $link, 'token' => $token] = $this->link($file, null, ['passphrase' => 'open sesame']);

        $this->get(route('share.download', $token))->assertForbidden();
        $this->assertDatabaseHas('access_logs', ['reason' => 'passphrase_required', 'outcome' => 'denied']);

        $this->post(route('share.unlock', $token), ['passphrase' => 'nope nope'])
            ->assertRedirect(route('share.show', $token))->assertSessionHasErrors('passphrase');
        $this->assertDatabaseHas('access_logs', ['action' => 'unlock', 'reason' => 'wrong_passphrase', 'outcome' => 'denied']);
        $this->get(route('share.download', $token))->assertForbidden();
        $this->assertSame(0, $link->fresh()->download_count);

        $this->post(route('share.unlock', $token), ['passphrase' => 'open sesame'])->assertRedirect(route('share.show', $token));
        $this->assertDatabaseHas('access_logs', ['action' => 'unlock', 'outcome' => 'allowed']);
        $this->get(route('share.show', $token))->assertSee('Download');
        $this->get(route('share.download', $token))->assertOk()->assertDownload('secret.txt');
        $this->assertSame(1, $link->fresh()->download_count);
    }

    public function test_unlocking_one_link_does_not_unlock_another(): void
    {
        $file = $this->upload(User::factory()->create());
        ['token' => $a] = $this->link($file, null, ['passphrase' => 'alpha-pass']);
        ['token' => $b] = $this->link($file, null, ['passphrase' => 'beta-pass']);

        $this->post(route('share.unlock', $a), ['passphrase' => 'alpha-pass']);
        $this->get(route('share.download', $a))->assertOk();
        $this->get(route('share.download', $b))->assertForbidden();
    }

    public function test_passphrase_guessing_is_throttled(): void
    {
        $file = $this->upload(User::factory()->create());
        ['token' => $token] = $this->link($file, null, ['passphrase' => 'real-passphrase']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('share.unlock', $token), ['passphrase' => 'guess'.$i]);
        }

        $this->post(route('share.unlock', $token), ['passphrase' => 'real-passphrase'])->assertStatus(429);
        $this->assertDatabaseHas('access_logs', ['action' => 'unlock', 'reason' => 'throttled', 'outcome' => 'denied']);
    }

    public function test_link_without_passphrase_needs_no_unlock(): void
    {
        $file = $this->upload(User::factory()->create());
        ['token' => $token] = $this->link($file);

        $this->get(route('share.show', $token))->assertSee('Download')->assertDontSee('Unlock');
    }

    public function test_only_the_owner_can_revoke_a_link_and_it_must_belong_to_the_file(): void
    {
        $owner = User::factory()->create();
        $file = $this->upload($owner);
        $otherFile = $this->upload($owner, 'other.txt');
        ['link' => $link] = $this->link($file);

        $this->actingAs(User::factory()->create())->delete(route('links.destroy', [$file, $link]))->assertForbidden();
        $this->actingAs($owner)->delete(route('links.destroy', [$otherFile, $link]))->assertNotFound();
        $this->assertNull($link->fresh()->revoked_at);
    }

    public function test_new_link_is_shown_once_on_the_file_page_and_never_again(): void
    {
        $owner = User::factory()->create();
        $file = $this->upload($owner);

        $this->actingAs($owner)->followingRedirects()->post(route('links.store', $file), ['ttl_hours' => 1])
            ->assertSee('Share link created')->assertSee('/s/');
        $this->actingAs($owner)->get(route('files.show', $file))->assertDontSee('Share link created');
    }
}
