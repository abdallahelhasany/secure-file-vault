<?php

namespace Tests\Feature;

use App\Models\Folder;
use App\Models\User;
use App\Models\VaultFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadAndStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload_stores_the_file_on_the_private_disk_with_a_random_name(): void
    {
        $user = User::factory()->editor()->create();

        $this->actingAs($user)->post(route('files.store'), [
            'file' => UploadedFile::fake()->createWithContent('../../etc/passwd.txt', 'hello vault'),
        ])->assertRedirect();

        $file = VaultFile::firstOrFail();
        $this->assertSame($user->id, $file->owner_id);
        $this->assertSame(hash('sha256', 'hello vault'), $file->sha256);
        $this->assertSame(11, $file->size);
        $this->assertStringNotContainsString('passwd', $file->stored_path);
        $this->assertStringNotContainsString('..', $file->original_name);
        Storage::disk('vault')->assertExists($file->stored_path);
        $this->assertSame('hello vault', Storage::disk('vault')->get($file->stored_path));
    }

    public function test_executable_extensions_are_refused(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('files.store'), [
            'file' => UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;'),
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('vault_files', 0);
    }

    public function test_oversized_upload_is_refused(): void
    {
        config(['vault.max_upload_kb' => 1]);

        $this->actingAs(User::factory()->create())->post(route('files.store'), [
            'file' => UploadedFile::fake()->create('big.bin', 5),
        ])->assertSessionHasErrors('file');
    }

    public function test_private_disk_is_not_reachable_by_a_guessed_url(): void
    {
        $file = $this->upload(User::factory()->create());
        $path = $file->stored_path;

        $this->get('/storage/'.$path)->assertNotFound();
        $this->get('/storage/vault/'.$path)->assertNotFound();
        $this->get('/vault/'.$path)->assertNotFound();
        $this->get('/files/'.$path)->assertNotFound();
        $this->assertFalse(is_file(public_path($path)));
        $this->assertSame('private', config('filesystems.disks.vault.visibility'));
        $this->assertFalse((bool) config('filesystems.disks.vault.serve'));
        $this->assertArrayNotHasKey('url', config('filesystems.disks.vault'));
    }

    public function test_download_sends_safe_headers(): void
    {
        $owner = User::factory()->create();
        $file = $this->upload($owner, 'page.html', '<script>alert(1)</script>');

        $response = $this->actingAs($owner)->get(route('files.download', $file))->assertOk();
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_download_of_a_file_whose_bytes_are_missing_is_a_404(): void
    {
        $owner = User::factory()->create();
        $file = $this->upload($owner);
        Storage::disk('vault')->delete($file->stored_path);

        $this->actingAs($owner)->get(route('files.download', $file))->assertNotFound();
    }

    public function test_deleting_a_file_removes_bytes_links_and_keeps_the_log(): void
    {
        $owner = User::factory()->create();
        $file = $this->upload($owner);
        $this->link($file);
        $this->actingAs($owner)->get(route('files.download', $file));
        $path = $file->stored_path;

        $this->actingAs($owner)->delete(route('files.destroy', $file))->assertRedirect();

        Storage::disk('vault')->assertMissing($path);
        $this->assertDatabaseCount('share_links', 0);
        $this->assertDatabaseHas('access_logs', ['vault_file_id' => null, 'file_name' => 'report.txt', 'action' => 'download']);
    }

    public function test_folders_nest_and_only_an_empty_one_can_be_deleted(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)->post(route('folders.store'), ['name' => 'Contracts'])->assertRedirect();
        $parent = Folder::firstOrFail();
        $this->actingAs($owner)->post(route('folders.store'), ['name' => '2026', 'parent_id' => $parent->id]);
        $child = Folder::where('name', '2026')->firstOrFail();

        $this->actingAs($owner)->get(route('dashboard', ['folder' => $child->id]))->assertOk()->assertSee('Contracts');

        $this->actingAs($owner)->delete(route('folders.destroy', $parent))->assertSessionHasErrors('folder');
        $this->assertDatabaseHas('folders', ['id' => $parent->id]);

        $this->actingAs($owner)->delete(route('folders.destroy', $child));
        $this->actingAs($owner)->delete(route('folders.destroy', $parent));
        $this->assertDatabaseCount('folders', 0);
    }

    public function test_duplicate_folder_names_in_the_same_place_are_refused(): void
    {
        $owner = User::factory()->create();
        Folder::create(['owner_id' => $owner->id, 'name' => 'Reports']);

        $this->actingAs($owner)->post(route('folders.store'), ['name' => 'Reports'])->assertSessionHasErrors('name');
    }

    public function test_a_user_cannot_upload_into_or_browse_someone_elses_folder(): void
    {
        $other = User::factory()->create();
        $folder = Folder::create(['owner_id' => $other->id, 'name' => 'Private']);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('files.store'), [
            'file' => UploadedFile::fake()->createWithContent('a.txt', 'x'), 'folder_id' => $folder->id,
        ])->assertForbidden();
        $this->actingAs($user)->get(route('dashboard', ['folder' => $folder->id]))->assertForbidden();
        $this->assertDatabaseCount('vault_files', 0);
    }

    public function test_owner_can_move_a_file_into_their_folder(): void
    {
        $owner = User::factory()->create();
        $folder = Folder::create(['owner_id' => $owner->id, 'name' => 'Archive']);
        $file = $this->upload($owner);

        $this->actingAs($owner)->patch(route('files.move', $file), ['folder_id' => $folder->id])->assertRedirect();

        $this->assertSame($folder->id, $file->fresh()->folder_id);
    }
}
