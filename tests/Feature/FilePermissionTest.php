<?php

namespace Tests\Feature;

use App\Actions\SyncFilePermissions;
use App\Models\AccessLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_and_download(): void
    {
        $owner = User::factory()->editor()->create();
        $file = $this->upload($owner);

        $this->actingAs($owner)->get(route('files.show', $file))->assertOk()->assertSee('report.txt');
        $this->actingAs($owner)->get(route('files.download', $file))->assertOk()->assertDownload('report.txt');
    }

    public function test_stranger_is_denied_and_the_denial_is_logged(): void
    {
        $file = $this->upload(User::factory()->editor()->create());
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->get(route('files.show', $file))->assertForbidden();
        $this->actingAs($stranger)->get(route('files.download', $file))->assertForbidden();

        $logs = AccessLog::where('user_id', $stranger->id)->orderBy('id')->get();
        $this->assertCount(2, $logs);
        $this->assertSame(['view', 'download'], $logs->pluck('action')->all());
        $this->assertTrue($logs->every(fn ($l) => $l->outcome === 'denied' && $l->reason === 'policy' && $l->vault_file_id === $file->id));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $file = $this->upload(User::factory()->create());

        $this->get(route('files.show', $file))->assertRedirect(route('login'));
        $this->get(route('files.download', $file))->assertRedirect(route('login'));
    }

    public function test_user_grant_with_view_level_cannot_download(): void
    {
        $file = $this->upload(User::factory()->editor()->create());
        $reader = User::factory()->create();
        app(SyncFilePermissions::class)($file, [['user_id' => $reader->id, 'level' => 'view']]);

        $this->actingAs($reader)->get(route('files.show', $file))->assertOk()->assertDontSee('Save permissions');
        $this->actingAs($reader)->get(route('files.download', $file))->assertForbidden();
        $this->assertDatabaseHas('access_logs', ['user_id' => $reader->id, 'action' => 'download', 'outcome' => 'denied']);
    }

    public function test_user_grant_with_download_level_can_download(): void
    {
        $file = $this->upload(User::factory()->editor()->create());
        $reader = User::factory()->create();
        app(SyncFilePermissions::class)($file, [['user_id' => $reader->id, 'level' => 'download']]);

        $this->actingAs($reader)->get(route('files.download', $file))->assertOk()->assertDownload('report.txt');
        $this->assertDatabaseHas('access_logs', ['user_id' => $reader->id, 'action' => 'download', 'outcome' => 'allowed']);
    }

    public function test_role_grant_applies_to_everyone_with_that_role_only(): void
    {
        $file = $this->upload(User::factory()->editor()->create());
        app(SyncFilePermissions::class)($file, [['role' => 'viewer', 'level' => 'download']]);

        $viewer = User::factory()->create(['role' => 'viewer']);
        $editor = User::factory()->editor()->create();

        $this->actingAs($viewer)->get(route('files.download', $file))->assertOk();
        $this->actingAs($editor)->get(route('files.download', $file))->assertForbidden();
    }

    public function test_highest_level_wins_between_user_and_role_grants(): void
    {
        $file = $this->upload(User::factory()->editor()->create());
        $user = User::factory()->create(['role' => 'viewer']);
        app(SyncFilePermissions::class)($file, [['role' => 'viewer', 'level' => 'view'], ['user_id' => $user->id, 'level' => 'download']]);

        $this->actingAs($user)->get(route('files.download', $file))->assertOk();
    }

    public function test_admin_can_open_any_file_but_a_grantee_cannot_manage(): void
    {
        $file = $this->upload(User::factory()->editor()->create());
        $admin = User::factory()->admin()->create();
        $grantee = User::factory()->create();
        app(SyncFilePermissions::class)($file, [['user_id' => $grantee->id, 'level' => 'download']]);

        $this->actingAs($admin)->get(route('files.download', $file))->assertOk();
        $this->actingAs($grantee)->get(route('files.activity', $file))->assertForbidden();
        $this->actingAs($grantee)->post(route('links.store', $file), ['ttl_hours' => 1])->assertForbidden();
        $this->actingAs($grantee)->put(route('files.permissions', $file), [])->assertForbidden();
        $this->actingAs($grantee)->delete(route('files.destroy', $file))->assertForbidden();
    }

    public function test_owner_saves_permissions_from_the_form_and_revoking_removes_access(): void
    {
        $owner = User::factory()->editor()->create();
        $file = $this->upload($owner);
        $reader = User::factory()->create();

        $this->actingAs($owner)->put(route('files.permissions', $file), [
            'users' => [$reader->id => 'download'],
            'roles' => ['viewer' => 'view', 'editor' => 'none'],
        ])->assertRedirect();

        $this->assertDatabaseHas('file_permissions', ['vault_file_id' => $file->id, 'user_id' => $reader->id, 'level' => 'download']);
        $this->assertDatabaseHas('file_permissions', ['vault_file_id' => $file->id, 'role' => 'viewer', 'level' => 'view']);
        $this->assertDatabaseMissing('file_permissions', ['vault_file_id' => $file->id, 'role' => 'editor']);

        $this->actingAs($owner)->put(route('files.permissions', $file), ['users' => [$reader->id => 'none']]);
        $this->assertDatabaseCount('file_permissions', 0);
        $this->actingAs($reader)->get(route('files.show', $file))->assertForbidden();
    }

    public function test_invalid_permission_level_is_rejected(): void
    {
        $owner = User::factory()->editor()->create();
        $file = $this->upload($owner);

        $this->actingAs($owner)->put(route('files.permissions', $file), ['roles' => ['viewer' => 'root']])
            ->assertSessionHasErrors('roles.viewer');
    }

    public function test_shared_files_appear_on_the_grantees_dashboard_only(): void
    {
        $file = $this->upload(User::factory()->editor()->create(), 'handbook.txt');
        $reader = User::factory()->create();
        $other = User::factory()->create();
        app(SyncFilePermissions::class)($file, [['user_id' => $reader->id, 'level' => 'view']]);

        $this->actingAs($reader)->get(route('dashboard'))->assertSee('Shared with me')->assertSee('handbook.txt');
        $this->actingAs($other)->get(route('dashboard'))->assertDontSee('handbook.txt');
    }
}
