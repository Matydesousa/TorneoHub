<?php

namespace App\Services;

use Cloudinary\Cloudinary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class MediaStorageService
{
    public function store(UploadedFile $file, string $folder, bool $private = false): string
    {
        return $this->storeWithMetadata($file, $folder, $private)['path'];
    }

    public function storeProfilePhoto(UploadedFile $file): string
    {
        return $this->storeWithMetadata($file, 'photos/participants', false)['path'];
    }

    /** @return array{path: string, size_bytes: int} */
    public function storeWithMetadata(UploadedFile $file, string $folder, bool $private = false): array
    {
        $diskName = config('filesystems.media_disk', 'local');

        if ($diskName === 'cloudinary' && config('filesystems.disks.cloudinary.cloud_name')) {
            $publicId = trim($folder, '/').'/'.Str::random(32);
            $options = [
                'public_id' => $publicId,
                'resource_type' => 'auto',
                'overwrite' => true,
            ];
            if ($private) {
                $options['type'] = 'authenticated';
            }
            $result = $this->cloudinary()->uploadApi()->upload($file->getRealPath(), $options);

            return [
                'path' => (string) $result['secure_url'],
                'size_bytes' => (int) ($result['bytes'] ?? $file->getSize()),
            ];
        }

        $targetDisk = $private ? 'local' : ($diskName === 'cloudinary' ? 'local' : $diskName);
        $path = $file->store($folder, $targetDisk);

        return [
            'path' => $path,
            'size_bytes' => (int) $file->getSize(),
        ];
    }

    /** @return array{path: string, size_bytes: int} */
    public function storePublicationMediaWithMetadata(UploadedFile $file): array
    {
        return $this->storeWithMetadata($file, 'publications', false);
    }

    public function delete(?string $path): bool
    {
        if (! $path || str_contains($path, '..')) {
            return false;
        }

        if ($this->isRemoteUrl($path)) {
            return false;
        }

        $disk = $this->localDiskContaining($path);

        return $disk ? Storage::disk($disk)->delete($path) : true;
    }

    public function exists(?string $path): bool
    {
        if (! $path || str_contains($path, '..')) {
            return false;
        }

        if ($this->isRemoteUrl($path)) {
            return $this->isTrustedCloudinaryUrl($path);
        }

        return $this->localDiskContaining($path) !== null;
    }

    /** @param list<string>|null $allowedMimeTypes */
    public function inlineResponse(string $path, ?array $allowedMimeTypes = null, bool $privateCache = false): Response
    {
        abort_if(str_contains($path, '..'), 404);

        if ($this->isRemoteUrl($path)) {
            abort_unless($this->isTrustedCloudinaryUrl($path), 404);

            return redirect()->away($path);
        }

        $disk = $this->localDiskContaining($path);
        abort_unless($disk, 404);

        $mimeType = Storage::disk($disk)->mimeType($path);
        abort_if($allowedMimeTypes !== null && ! in_array($mimeType, $allowedMimeTypes, true), 404);

        return Storage::disk($disk)->response($path, null, [
            'Content-Type' => $mimeType,
            'Cache-Control' => $privateCache ? 'private, max-age=600' : 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @param list<string>|null $allowedMimeTypes */
    public function privateDownloadResponse(string $path, ?array $allowedMimeTypes = null): Response
    {
        abort_if(str_contains($path, '..'), 404);

        if ($this->isRemoteUrl($path)) {
            abort_unless($this->isTrustedCloudinaryUrl($path), 404);
            $remote = Http::timeout(20)->get($path);
            abort_unless($remote->successful(), 404);
            $mimeType = strtolower(trim(explode(';', $remote->header('Content-Type', 'application/octet-stream'))[0]));
            abort_if($allowedMimeTypes !== null && ! in_array($mimeType, $allowedMimeTypes, true), 404);
            $extension = match ($mimeType) {
                'application/pdf' => 'pdf',
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => 'bin',
            };

            return response($remote->body(), 200, [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'attachment; filename="documento.'.$extension.'"',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $disk = $this->localDiskContaining($path);
        abort_unless($disk, 404);

        $mimeType = Storage::disk($disk)->mimeType($path);
        abort_if($allowedMimeTypes !== null && ! in_array($mimeType, $allowedMimeTypes, true), 404);

        return Storage::disk($disk)->download($path, null, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function isTrustedCloudinaryUrl(string $path): bool
    {
        $host = parse_url($path, PHP_URL_HOST);

        return str_starts_with($path, 'https://') && $host === 'res.cloudinary.com';
    }

    private function localDiskContaining(string $path): ?string
    {
        $configured = config('filesystems.media_disk', 'local');
        $disks = array_values(array_unique(array_filter([
            $configured === 'cloudinary' ? null : $configured,
            'local',
            'public',
        ])));

        foreach ($disks as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return $disk;
            }
        }

        return null;
    }

    private function isRemoteUrl(string $path): bool
    {
        return str_starts_with($path, 'http://') || str_starts_with($path, 'https://');
    }

    private function cloudinary(): Cloudinary
    {
        return new Cloudinary(config('filesystems.disks.cloudinary'));
    }
}
