<?php

namespace Database\Seeders;

use App\Actions\CreateShareLink;
use App\Actions\SyncFilePermissions;
use App\Models\AccessLog;
use App\Models\Folder;
use App\Models\User;
use App\Models\VaultFile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create(['name' => 'Layla Admin', 'email' => 'admin@vault.test', 'password' => 'password', 'role' => 'admin']);
        $alice = User::create(['name' => 'Alice Editor', 'email' => 'alice@vault.test', 'password' => 'password', 'role' => 'editor']);
        $bob = User::create(['name' => 'Bob Viewer', 'email' => 'bob@vault.test', 'password' => 'password', 'role' => 'viewer']);
        User::create(['name' => 'Carol Viewer', 'email' => 'carol@vault.test', 'password' => 'password', 'role' => 'viewer']);

        $contracts = Folder::create(['owner_id' => $alice->id, 'name' => 'Contracts']);
        $reports = Folder::create(['owner_id' => $alice->id, 'name' => 'Reports']);

        $msa = $this->file($alice, $contracts, 'master-services-agreement.txt', "Master services agreement\nParties: Acme Ltd and Northwind LLC.\nTerm: 24 months.\n");
        $q3 = $this->file($alice, $reports, 'q3-usage-report.csv', "month,requests,errors\nJuly,120400,312\nAugust,131870,290\nSeptember,142002,341\n");
        $keys = $this->file($alice, null, 'rotation-runbook.md', "# Key rotation runbook\n1. Issue the new key.\n2. Deploy.\n3. Revoke the old key.\n");
        $this->file($bob, null, 'bob-notes.txt', "Personal notes, private to Bob.\n");

        $sync = app(SyncFilePermissions::class);
        $sync($msa, [['user_id' => $bob->id, 'level' => 'download'], ['role' => 'admin', 'level' => 'download']]);
        $sync($q3, [['role' => 'viewer', 'level' => 'view']]);

        $create = app(CreateShareLink::class);
        $create($msa, $alice, now()->addDays(3), 5, 'open-sesame', 'Counsel review');
        $create($q3, $alice, now()->addDay(), null, null, 'Finance team');
        $expired = $create($keys, $alice, now()->subHour(), null, null, 'Old handover')['link'];

        $events = [
            [$msa, $bob, 'view', 'allowed', null, '10.0.4.21'],
            [$msa, $bob, 'download', 'allowed', null, '10.0.4.21'],
            [$msa, User::where('email', 'carol@vault.test')->first(), 'view', 'denied', 'policy', '10.0.4.77'],
            [$q3, $bob, 'view', 'allowed', null, '10.0.4.21'],
            [$q3, $bob, 'download', 'denied', 'policy', '10.0.4.21'],
            [$keys, null, 'view', 'denied', 'expired', '203.0.113.9'],
        ];
        foreach ($events as $i => [$file, $user, $action, $outcome, $reason, $ip]) {
            AccessLog::create([
                'vault_file_id' => $file->id, 'file_name' => $file->original_name, 'user_id' => $user?->id,
                'share_link_id' => $file->id === $keys->id ? $expired->id : null,
                'action' => $action, 'outcome' => $outcome, 'reason' => $reason, 'ip' => $ip,
                'user_agent' => 'Seeded demo', 'created_at' => now()->subHours(6 - $i),
            ]);
        }
    }

    private function file(User $owner, ?Folder $folder, string $name, string $content): VaultFile
    {
        $path = substr(Str::lower((string) Str::ulid()), 0, 2).'/'.Str::lower((string) Str::ulid());
        Storage::disk(config('vault.disk'))->put($path, $content);

        return VaultFile::create([
            'owner_id' => $owner->id, 'folder_id' => $folder?->id, 'original_name' => $name,
            'stored_path' => $path, 'mime_type' => 'text/plain', 'size' => strlen($content), 'sha256' => hash('sha256', $content),
        ]);
    }
}
