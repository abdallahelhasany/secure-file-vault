<?php

namespace Tests;

use App\Actions\CreateShareLink;
use App\Actions\UploadFile;
use App\Models\ShareLink;
use App\Models\User;
use App\Models\VaultFile;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(config('vault.disk'));
    }

    protected function upload(User $owner, string $name = 'report.txt', string $content = 'secret contents'): VaultFile
    {
        return app(UploadFile::class)($owner, UploadedFile::fake()->createWithContent($name, $content));
    }

    /** @return array{link: ShareLink, token: string} */
    protected function link(VaultFile $file, ?User $by = null, array $opts = []): array
    {
        return app(CreateShareLink::class)(
            $file,
            $by ?? $file->owner,
            $opts['expires'] ?? now()->addDay(),
            $opts['max'] ?? null,
            $opts['passphrase'] ?? null,
            $opts['label'] ?? null,
        );
    }
}
