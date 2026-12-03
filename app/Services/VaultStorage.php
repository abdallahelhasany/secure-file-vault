<?php

namespace App\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The only class that touches the private vault disk. Stored names are random,
 * the user's file name is metadata and never part of a path.
 */
class VaultStorage
{
    public function disk(): Filesystem
    {
        return Storage::disk(config('vault.disk'));
    }

    /** @return array{path: string, size: int, sha256: string, mime: string|null} */
    public function put(UploadedFile $upload): array
    {
        $path = substr(Str::lower((string) Str::ulid()), 0, 2).'/'.Str::lower((string) Str::ulid());
        $stream = fopen($upload->getRealPath(), 'rb');
        $this->disk()->writeStream($path, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }

        return [
            'path' => $path,
            'size' => (int) $upload->getSize(),
            'sha256' => hash_file('sha256', $upload->getRealPath()),
            'mime' => $upload->getMimeType(),
        ];
    }

    public function delete(string $path): void
    {
        $this->disk()->delete($path);
    }

    public function exists(string $path): bool
    {
        return $this->disk()->exists($path);
    }

    public function download(string $path, string $name, ?string $mime): StreamedResponse
    {
        $response = $this->disk()->download($path, $this->safeName($name), [
            'Content-Type' => $mime ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);

        return $response;
    }

    public function safeName(string $name): string
    {
        $clean = trim(preg_replace('/[\x00-\x1F\x7F\/\\\\"]+/u', '_', $name) ?? '', ". \t");

        return $clean === '' ? 'download' : $clean;
    }
}
