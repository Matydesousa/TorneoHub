<?php

namespace App\Services;

use Cloudinary\Api\ApiResponse;
use Cloudinary\Cloudinary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class MediaStorageService
{
    public const IMAGE_VARIANT_PROFILE = 'profile';

    public const IMAGE_VARIANT_FEED = 'feed';

    public const IMAGE_VARIANT_FULL = 'full';

    private const PRIVATE_CLOUDINARY_SCHEME = 'cloudinary-private://';

    private const PUBLIC_IMAGE_TRANSFORMATIONS = [
        self::IMAGE_VARIANT_PROFILE => 'c_limit,w_800,h_800/q_auto:good/f_auto',
        self::IMAGE_VARIANT_FEED => 'c_limit,w_1200,h_1200/q_auto:eco/f_auto',
        self::IMAGE_VARIANT_FULL => 'c_limit,w_1920,h_1920/q_auto:good/f_auto',
    ];

    /** @var array<string, bool> */
    private array $existenceCache = [];

    public function store(UploadedFile $file, string $folder, bool $private = false): string
    {
        return $this->storeWithMetadata($file, $folder, $private)['path'];
    }

    public function storeProfilePhoto(UploadedFile $file): string
    {
        return $this->storeFileWithMetadata($file, 'photos/participants', false, [
            'transformation' => [
                'crop' => 'limit',
                'width' => 800,
                'height' => 800,
                'quality' => 80,
            ],
            'format' => 'webp',
        ])['path'];
    }

    /** @return array{path: string, size_bytes: int} */
    public function storeWithMetadata(UploadedFile $file, string $folder, bool $private = false): array
    {
        return $this->storeFileWithMetadata($file, $folder, $private);
    }

    /** @return array{path: string, size_bytes: int} */
    public function storePublicationMediaWithMetadata(UploadedFile $file): array
    {
        if (! str_starts_with((string) $file->getMimeType(), 'video/')) {
            return $this->storeWithMetadata($file, 'publications');
        }

        return $this->storeFileWithMetadata($file, 'publications', false, [
            'resource_type' => 'video',
            'format' => 'mp4',
            'transformation' => [
                ['crop' => 'limit', 'width' => 1280, 'height' => 1280],
                ['quality' => 'auto:good', 'video_codec' => 'h264', 'audio_codec' => 'aac'],
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $cloudinaryOptions
     * @return array{path: string, size_bytes: int}
     */
    private function storeFileWithMetadata(UploadedFile $file, string $folder, bool $private, array $cloudinaryOptions = []): array
    {
        $diskName = config('filesystems.media_disk', 'local');

        if ($diskName === 'cloudinary' && config('filesystems.disks.cloudinary.cloud_name')) {
            $publicId = trim($folder, '/').'/'.Str::random(40);
            $options = [
                'public_id' => $publicId,
                'resource_type' => 'auto',
                'overwrite' => true,
                'invalidate' => true,
                ...$cloudinaryOptions,
            ];

            if ($private) {
                $options['type'] = 'authenticated';
            }

            $result = $this->uploadToCloudinary($file, $options);

            if ($private) {
                $path = $this->privateCloudinaryReference(
                    (string) $result['resource_type'],
                    (string) $result['public_id'],
                    isset($result['format']) ? (string) $result['format'] : null,
                );
            } else {
                $path = (string) $result['secure_url'];
            }

            return [
                'path' => $path,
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

    public function delete(?string $path): bool
    {
        if (! $path || str_contains($path, '..')) {
            return false;
        }

        if (! $this->isRemoteUrl($path) && ! $this->isPrivateReference($path)) {
            $localDisk = $this->localDiskContaining($path);
            if ($localDisk) {
                return Storage::disk($localDisk)->delete($path);
            }

            if (config('filesystems.media_disk') !== 'cloudinary') {
                return true;
            }
        }

        $cloudinaryAsset = $this->cloudinaryAsset($path);
        $usesCloudinary = $this->isPrivateReference($path)
            || $this->isTrustedCloudinaryUrl($path)
            || config('filesystems.media_disk') === 'cloudinary';

        if ($usesCloudinary && $cloudinaryAsset && config('filesystems.disks.cloudinary.cloud_name')) {
            try {
                $result = $this->destroyOnCloudinary($cloudinaryAsset);

                return in_array($result['result'] ?? null, ['ok', 'not found'], true);
            } catch (\Throwable) {
                return false;
            }
        }

        return false;
    }

    /**
     * Checks stored references without contacting Cloudinary.
     */
    public function hasReference(?string $path): bool
    {
        if (! $path || str_contains($path, '..')) {
            return false;
        }

        if ($this->isRemoteUrl($path) || $this->isPrivateReference($path)) {
            return $this->cloudinaryAsset($path) !== null;
        }

        return $this->exists($path);
    }

    public function exists(?string $path): bool
    {
        if (! $path || str_contains($path, '..')) {
            return false;
        }

        if (array_key_exists($path, $this->existenceCache)) {
            return $this->existenceCache[$path];
        }

        $remoteUrl = $this->privateUrl($path) ?? ($this->isTrustedCloudinaryUrl($path) ? $path : null);
        if ($remoteUrl) {
            try {
                $response = Http::timeout(8)
                    ->withHeaders(['Range' => 'bytes=0-0'])
                    ->get($remoteUrl);
                $exists = $response->successful() || $response->status() === 206;
            } catch (\Throwable) {
                $exists = false;
            }

            return $this->existenceCache[$path] = $exists;
        }

        $exists = ! $this->isRemoteUrl($path) && $this->localDiskContaining($path) !== null;

        return $this->existenceCache[$path] = $exists;
    }

    /** @param list<string>|null $allowedMimeTypes */
    public function inlineResponse(string $path, ?array $allowedMimeTypes = null, bool $privateCache = false, ?string $imageVariant = null): Response
    {
        abort_if(str_contains($path, '..') || $this->isPrivateReference($path), 404);

        if ($imageVariant !== null && ! array_key_exists($imageVariant, self::PUBLIC_IMAGE_TRANSFORMATIONS)) {
            throw new InvalidArgumentException('La variante de imagen no es válida.');
        }

        if ($this->isRemoteUrl($path)) {
            abort_unless($this->isTrustedCloudinaryUrl($path), 404);

            if ($allowedMimeTypes !== null) {
                $asset = $this->cloudinaryAsset($path);
                $mimeType = match (strtolower((string) ($asset['format'] ?? ''))) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'png' => 'image/png',
                    'webp' => 'image/webp',
                    'mp4' => 'video/mp4',
                    'webm' => 'video/webm',
                    default => null,
                };
                abort_unless($asset && in_array($mimeType, $allowedMimeTypes, true), 404);
            }

            $deliveryUrl = $imageVariant === null ? $path : $this->optimizedPublicImageUrl($path, $imageVariant);

            return redirect()->away($deliveryUrl);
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
    public function privateDownloadResponse(string $path, ?array $allowedMimeTypes = null, bool $inline = false): Response
    {
        abort_if(str_contains($path, '..'), 404);

        $remoteUrl = $this->privateUrl($path) ?? ($this->isTrustedCloudinaryUrl($path) ? $path : null);
        if ($remoteUrl) {
            try {
                $remote = Http::timeout(20)->get($remoteUrl);
            } catch (\Throwable) {
                abort(404, 'El documento no se encuentra disponible.');
            }

            abort_unless($remote->successful(), 404, 'El documento no se encuentra disponible.');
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
                'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="documento.'.$extension.'"',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
                'X-Frame-Options' => 'SAMEORIGIN',
                'Content-Security-Policy' => "frame-ancestors 'self'",
            ]);
        }

        abort_if($this->isRemoteUrl($path), 404);

        $disk = $this->localDiskContaining($path);
        abort_unless($disk, 404);

        $mimeType = Storage::disk($disk)->mimeType($path);
        abort_if($allowedMimeTypes !== null && ! in_array($mimeType, $allowedMimeTypes, true), 404);

        return Storage::disk($disk)->response($path, null, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Content-Security-Policy' => "frame-ancestors 'self'",
        ], $inline ? 'inline' : 'attachment');
    }

    public function privateUrl(string $reference): ?string
    {
        $asset = $this->cloudinaryAsset($reference);
        if (! $asset || $asset['delivery_type'] !== 'authenticated' || ! config('filesystems.disks.cloudinary.cloud_name')) {
            return null;
        }

        $cloudinary = $this->cloudinary();
        $media = match ($asset['resource_type']) {
            'video' => $cloudinary->video($asset['public_id']),
            'raw' => $cloudinary->raw($asset['public_id']),
            default => $cloudinary->image($asset['public_id']),
        };

        $media->deliveryType('authenticated')->secure()->signUrl();
        if ($asset['format']) {
            if (method_exists($media, 'format')) {
                $media->format($asset['format']);
            } else {
                $media->extension($asset['format']);
            }
        }

        return $media->toUrl();
    }

    public function isPrivateReference(string $path): bool
    {
        return str_starts_with($path, self::PRIVATE_CLOUDINARY_SCHEME);
    }

    public function isTrustedCloudinaryUrl(string $path): bool
    {
        $host = parse_url($path, PHP_URL_HOST);

        return str_starts_with($path, 'https://') && $host === 'res.cloudinary.com';
    }

    public function extractCloudinaryPublicId(string $urlOrPath): ?string
    {
        return $this->cloudinaryAsset($urlOrPath)['public_id'] ?? null;
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>|ApiResponse
     */
    protected function uploadToCloudinary(UploadedFile $file, array $options): array|ApiResponse
    {
        return $this->cloudinary()->uploadApi()->upload($file->getRealPath(), $options);
    }

    /**
     * @param  array{resource_type: string, delivery_type: string, public_id: string, format: ?string}  $asset
     * @return array<string, mixed>|ApiResponse
     */
    protected function destroyOnCloudinary(array $asset): array|ApiResponse
    {
        return $this->cloudinary()->uploadApi()->destroy($asset['public_id'], [
            'invalidate' => true,
            'resource_type' => $asset['resource_type'],
            'type' => $asset['delivery_type'],
        ]);
    }

    private function optimizedPublicImageUrl(string $path, string $imageVariant): string
    {
        if (preg_match('#/image/upload/s--[^/]+--/#', $path)) {
            return $path;
        }

        $transformation = self::PUBLIC_IMAGE_TRANSFORMATIONS[$imageVariant];

        return preg_replace(
            '#/image/upload/#',
            '/image/upload/'.$transformation.'/',
            $path,
            1,
        ) ?? $path;
    }

    /** @return array{resource_type: string, delivery_type: string, public_id: string, format: ?string}|null */
    private function cloudinaryAsset(string $path): ?array
    {
        if ($this->isPrivateReference($path)) {
            $parts = parse_url($path);
            if (! isset($parts['host'], $parts['path']) || ! in_array($parts['host'], ['image', 'video', 'raw'], true)) {
                return null;
            }
            parse_str($parts['query'] ?? '', $query);

            return [
                'resource_type' => $parts['host'],
                'delivery_type' => 'authenticated',
                'public_id' => rawurldecode(ltrim($parts['path'], '/')),
                'format' => isset($query['format']) && $query['format'] !== '' ? (string) $query['format'] : null,
            ];
        }

        if ($this->isTrustedCloudinaryUrl($path)) {
            $urlPath = parse_url($path, PHP_URL_PATH);
            if ($urlPath && preg_match('#/(image|video|raw)/(upload|authenticated|private)/(?:s--[^/]+--/)?(?:v\d+/)?(.+?)(?:\.([A-Za-z0-9]+))?$#', $urlPath, $matches)) {
                return [
                    'resource_type' => $matches[1],
                    'delivery_type' => $matches[2],
                    'public_id' => $matches[3],
                    'format' => $matches[4] ?? null,
                ];
            }
        }

        if (! $this->isRemoteUrl($path)) {
            return [
                'resource_type' => 'image',
                'delivery_type' => 'upload',
                'public_id' => preg_replace('/\.[^.\/]+$/', '', ltrim($path, '/')),
                'format' => pathinfo($path, PATHINFO_EXTENSION) ?: null,
            ];
        }

        return null;
    }

    private function privateCloudinaryReference(string $resourceType, string $publicId, ?string $format): string
    {
        $query = $format ? '?format='.rawurlencode($format) : '';

        return self::PRIVATE_CLOUDINARY_SCHEME.$resourceType.'/'.rawurlencode($publicId).$query;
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
