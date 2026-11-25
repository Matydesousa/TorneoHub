<?php

namespace Tests\Feature;

use App\Services\MediaStorageService;
use Cloudinary\Api\ApiResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class MediaStorageCloudinaryTest extends TestCase
{
    private function configureFakeCloudinary(): void
    {
        config([
            'filesystems.media_disk' => 'cloudinary',
            'filesystems.disks.cloudinary' => [
                'driver' => 'cloudinary',
                'cloud_name' => 'demo-cloud',
                'api_key' => '123456',
                'api_secret' => 'test-secret',
                'url' => ['secure' => true],
            ],
        ]);
    }

    public function test_cloudinary_uploads_optimize_profile_photos_and_videos_and_store_private_documents_as_authenticated_references(): void
    {
        $this->configureFakeCloudinary();

        $capturedUploads = [];
        $service = new class($capturedUploads) extends MediaStorageService
        {
            /** @var array<int, array<string, mixed>> */
            public array $uploads;

            /** @param array<int, array<string, mixed>> $uploads */
            public function __construct(array &$uploads)
            {
                $this->uploads = &$uploads;
            }

            /**
             * @param  array<string, mixed>  $options
             * @return array<string, mixed>|ApiResponse
             */
            protected function uploadToCloudinary(UploadedFile $file, array $options): array|ApiResponse
            {
                $this->uploads[] = $options;
                $isVideo = ($options['resource_type'] ?? 'auto') === 'video';
                $isPrivate = ($options['type'] ?? 'upload') === 'authenticated';
                $format = $isPrivate ? 'pdf' : ($options['format'] ?? 'jpg');

                return [
                    'resource_type' => $isVideo ? 'video' : ($isPrivate ? 'raw' : 'image'),
                    'public_id' => $options['public_id'],
                    'format' => $format,
                    'secure_url' => 'https://res.cloudinary.com/demo-cloud/'.($isVideo ? 'video' : 'image').'/upload/v1/'.$options['public_id'].'.'.$format,
                    'bytes' => 2048,
                ];
            }
        };

        $photo = UploadedFile::fake()->image('avatar.jpg');
        $photoUrl = $service->storeProfilePhoto($photo);

        $video = UploadedFile::fake()->create('resumen.mp4', 512, 'video/mp4');
        $videoStored = $service->storePublicationMediaWithMetadata($video);

        $document = UploadedFile::fake()->create('ficha.pdf', 120, 'application/pdf');
        $documentRef = $service->store($document, 'documents/participants', true);

        $this->assertCount(3, $capturedUploads);
        $this->assertSame('webp', $capturedUploads[0]['format']);
        $this->assertSame(800, $capturedUploads[0]['transformation']['width']);
        $this->assertStringStartsWith('https://res.cloudinary.com/demo-cloud/image/upload/', $photoUrl);

        $this->assertSame('video', $capturedUploads[1]['resource_type']);
        $this->assertSame('mp4', $capturedUploads[1]['format']);
        $this->assertSame(2048, $videoStored['size_bytes']);

        $this->assertSame('authenticated', $capturedUploads[2]['type']);
        $this->assertStringStartsWith('cloudinary-private://raw/documents%2Fparticipants%2F', $documentRef);
    }

    public function test_private_cloudinary_document_downloads_via_signed_url_with_security_headers(): void
    {
        $this->configureFakeCloudinary();
        Http::fake([
            'https://res.cloudinary.com/*' => Http::response('%PDF-1.4 fake document', 200, [
                'Content-Type' => 'application/pdf',
            ]),
        ]);

        $service = app(MediaStorageService::class);
        $reference = 'cloudinary-private://raw/documents%2Fparticipants%2Fcertificado?format=pdf';

        $signedUrl = $service->privateUrl($reference);
        $this->assertNotNull($signedUrl);
        $this->assertStringContainsString('/authenticated/s--', $signedUrl);

        $response = $service->privateDownloadResponse($reference, ['application/pdf']);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('SAMEORIGIN', $response->headers->get('X-Frame-Options'));
    }

    public function test_inline_response_applies_cloudinary_image_variants_and_rejects_untrusted_urls(): void
    {
        $service = app(MediaStorageService::class);
        $cloudinaryUrl = 'https://res.cloudinary.com/demo-cloud/image/upload/v1700000000/photos/participants/perfil.jpg';

        $response = $service->inlineResponse(
            $cloudinaryUrl,
            ['image/jpeg', 'image/png', 'image/webp'],
            false,
            MediaStorageService::IMAGE_VARIANT_PROFILE
        );

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertStringContainsString(
            '/image/upload/c_limit,w_800,h_800/q_auto:good/f_auto/v1700000000/photos/participants/perfil.jpg',
            $response->getTargetUrl()
        );

        foreach (['https://evil.example/photo.jpg', 'cloudinary-private://image/documents%2Fsecret?format=png'] as $blocked) {
            try {
                $service->inlineResponse($blocked, ['image/jpeg', 'image/png', 'image/webp']);
                $this->fail('Expected 404 HttpException for '.$blocked);
            } catch (HttpException $exception) {
                $this->assertSame(404, $exception->getStatusCode());
            }
        }
    }

    public function test_delete_destroys_public_and_private_cloudinary_assets(): void
    {
        $this->configureFakeCloudinary();

        $destroyed = [];
        $service = new class($destroyed) extends MediaStorageService
        {
            /** @var array<int, array<string, mixed>> */
            public array $destroyedAssets;

            /** @param array<int, array<string, mixed>> $destroyedAssets */
            public function __construct(array &$destroyedAssets)
            {
                $this->destroyedAssets = &$destroyedAssets;
            }

            /**
             * @param  array{resource_type: string, delivery_type: string, public_id: string, format: ?string}  $asset
             * @return array<string, mixed>|ApiResponse
             */
            protected function destroyOnCloudinary(array $asset): array|ApiResponse
            {
                $this->destroyedAssets[] = $asset;

                return ['result' => 'ok'];
            }
        };

        $publicDeleted = $service->delete('https://res.cloudinary.com/demo-cloud/image/upload/v123/publications/foto.webp');
        $privateDeleted = $service->delete('cloudinary-private://raw/documents%2Fparticipants%2Fdoc123?format=pdf');

        $this->assertTrue($publicDeleted);
        $this->assertTrue($privateDeleted);
        $this->assertCount(2, $destroyed);

        $this->assertSame('publications/foto', $destroyed[0]['public_id']);
        $this->assertSame('image', $destroyed[0]['resource_type']);
        $this->assertSame('upload', $destroyed[0]['delivery_type']);

        $this->assertSame('documents/participants/doc123', $destroyed[1]['public_id']);
        $this->assertSame('raw', $destroyed[1]['resource_type']);
        $this->assertSame('authenticated', $destroyed[1]['delivery_type']);
    }
}
