<?php

namespace Tests\Feature;

use App\Models\AccessLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_page_lists_who_when_ip_and_link(): void
    {
        $owner = User::factory()->editor()->create();
        $reader = User::factory()->create(['name' => 'Reema Reader']);
        $file = $this->upload($owner);
        ['token' => $token] = $this->link($file, null, ['label' => 'Auditors']);

        $this->actingAs($reader)->get(route('files.show', $file))->assertForbidden();
        $this->get(route('share.download', $token), ['REMOTE_ADDR' => '203.0.113.5'])->assertOk();
        auth()->logout();

        $this->actingAs($owner)->get(route('files.activity', $file))
            ->assertOk()
            ->assertSee('Reema Reader')
            ->assertSee('Anonymous (link)')
            ->assertSee('Auditors')
            ->assertSee('denied')
            ->assertSee('allowed')
            ->assertSee('127.0.0.1');
    }

    public function test_activity_can_be_filtered_to_denied_events(): void
    {
        $owner = User::factory()->create();
        $file = $this->upload($owner);
        $stranger = User::factory()->create(['name' => 'Sam Stranger']);
        $this->actingAs($stranger)->get(route('files.show', $file));
        $this->actingAs($owner)->get(route('files.download', $file));

        $denied = $this->actingAs($owner)->get(route('files.activity', [$file, 'outcome' => 'denied']));
        $denied->assertSee('Sam Stranger');
        $this->assertCount(1, $denied->viewData('logs'));

        $allowed = $this->actingAs($owner)->get(route('files.activity', [$file, 'outcome' => 'allowed']));
        $this->assertCount(1, $allowed->viewData('logs'));
    }

    public function test_activity_totals_count_downloads_and_denials(): void
    {
        $owner = User::factory()->create();
        $file = $this->upload($owner);
        $this->actingAs($owner)->get(route('files.download', $file));
        $this->actingAs($owner)->get(route('files.download', $file));
        $this->actingAs(User::factory()->create())->get(route('files.download', $file));

        $totals = $this->actingAs($owner)->get(route('files.activity', $file))->viewData('totals');
        $this->assertSame(['allowed' => 2, 'denied' => 1, 'downloads' => 2], $totals);
    }

    public function test_activity_page_is_forbidden_to_non_owners_and_paginates(): void
    {
        $owner = User::factory()->create();
        $file = $this->upload($owner);
        for ($i = 0; $i < 30; $i++) {
            AccessLog::create(['vault_file_id' => $file->id, 'action' => 'view', 'outcome' => 'allowed', 'created_at' => now()->subMinutes($i)]);
        }

        $this->actingAs(User::factory()->create())->get(route('files.activity', $file))->assertForbidden();
        $page = $this->actingAs($owner)->get(route('files.activity', $file));
        $this->assertCount(25, $page->viewData('logs'));
        $this->assertSame(30, $page->viewData('logs')->total());
    }

    public function test_every_access_path_writes_exactly_one_row(): void
    {
        $owner = User::factory()->create();
        $file = $this->upload($owner);

        $this->actingAs($owner)->get(route('files.show', $file));
        $this->assertDatabaseCount('access_logs', 1);
        $this->actingAs($owner)->get(route('files.download', $file));
        $this->assertDatabaseCount('access_logs', 2);
    }
}
