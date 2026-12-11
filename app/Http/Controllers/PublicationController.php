<?php

namespace App\Http\Controllers;

use App\Models\GlobalSetting;
use App\Models\Publication;
use App\Models\PublicationMedia;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class PublicationController extends Controller
{
    public const MAX_PUBLICATION_BYTES = 150 * 1024 * 1024;

    public const MAX_IMAGE_BYTES = 10 * 1024 * 1024;

    public const MAX_VIDEO_BYTES = 50 * 1024 * 1024;

    public function __construct(private readonly MediaStorageService $mediaStorage) {}

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            GlobalSetting::showPublications() && ($user->isOperator() || GlobalSetting::allowTeamPublications()),
            403,
            'Las publicaciones no están habilitadas para tu cuenta en este torneo.'
        );

        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:3000'],
            'media' => ['nullable', 'array'],
            'media.*' => ['file', 'mimes:jpg,jpeg,png,webp,mp4,webm', 'max:51200'],
            'media_descriptions' => ['nullable', 'array'],
            'media_descriptions.*' => ['nullable', 'string', 'max:1000'],
        ], [
            'media_descriptions.*.max' => 'Cada descripción puede tener hasta 1000 caracteres.',
        ]);

        $body = trim((string) ($validated['body'] ?? ''));
        $files = $request->file('media', []);

        if ($body === '' && empty($files)) {
            throw ValidationException::withMessages([
                'body' => 'Agregá un texto, una foto o un video para compartir la publicación.',
            ]);
        }

        $totalIncomingBytes = 0;
        foreach ($files as $index => $file) {
            $size = (int) $file->getSize();
            $totalIncomingBytes += $size;
            $isVideo = str_starts_with((string) $file->getMimeType(), 'video/');
            if (! $isVideo && $size > self::MAX_IMAGE_BYTES) {
                throw ValidationException::withMessages([
                    'media.'.$index => 'La imagen '.$file->getClientOriginalName().' supera el máximo de 10 MB.',
                ]);
            }
            if ($isVideo && $size > self::MAX_VIDEO_BYTES) {
                throw ValidationException::withMessages([
                    'media.'.$index => 'El video '.$file->getClientOriginalName().' supera el máximo de 50 MB.',
                ]);
            }
        }

        if ($totalIncomingBytes > self::MAX_PUBLICATION_BYTES) {
            throw ValidationException::withMessages([
                'media' => 'Los archivos seleccionados superan el máximo total de 150 MB. Quitá alguno para continuar.',
            ]);
        }

        $descriptions = $validated['media_descriptions'] ?? [];
        $storedItems = [];

        try {
            foreach ($files as $position => $file) {
                $isVideo = str_starts_with((string) $file->getMimeType(), 'video/');
                $stored = $this->mediaStorage->storePublicationMediaWithMetadata($file);
                $description = isset($descriptions[$position]) ? trim((string) $descriptions[$position]) : null;
                $storedItems[] = [
                    'path' => $stored['path'],
                    'type' => $isVideo ? 'video' : 'image',
                    'size_bytes' => $stored['size_bytes'],
                    'description' => $description !== '' ? $description : null,
                    'position' => $position,
                ];
            }

            $totalBytes = collect($storedItems)->sum('size_bytes');
            DB::transaction(function () use ($request, $body, $totalBytes, $storedItems): void {
                $publication = Publication::create([
                    'user_id' => $request->user()->id,
                    'body' => $body,
                    'media_bytes' => $totalBytes,
                ]);
                $publication->mediaItems()->createMany($storedItems);
            });
        } catch (\Throwable $exception) {
            foreach ($storedItems as $item) {
                $this->mediaStorage->delete($item['path']);
            }

            throw $exception;
        }

        return back()->with('success', 'Publicación compartida en General.');
    }

    public function destroy(Request $request, Publication $publication): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isOperator() || (int) $publication->user_id === (int) $user->id, 403);

        $paths = $publication->mediaItems()->pluck('path')->all();
        $publication->delete();

        foreach ($paths as $path) {
            $this->mediaStorage->delete($path);
        }

        return back()->with('success', 'Publicación eliminada.');
    }

    public function media(Request $request, PublicationMedia $publicationMedia): Response
    {
        $requireAuth = GlobalSetting::requireAuthForImages();
        if ($publicationMedia->type !== 'video' && $requireAuth && ! $request->user()) {
            return redirect()->guest(route('login'));
        }

        if ($publicationMedia->type === 'video' && GlobalSetting::publicationVideosPaused()) {
            return response('La reproducción de videos está pausada temporalmente por la organización.', 503)
                ->header('Cache-Control', 'no-store');
        }

        $allowedMimeTypes = $publicationMedia->type === 'video'
            ? ['video/mp4', 'video/webm']
            : ['image/jpeg', 'image/png', 'image/webp'];

        $variant = match ($request->query('variant')) {
            'feed' => MediaStorageService::IMAGE_VARIANT_FEED,
            'full' => MediaStorageService::IMAGE_VARIANT_FULL,
            default => null,
        };

        return $this->mediaStorage->inlineResponse(
            $publicationMedia->path,
            $allowedMimeTypes,
            $publicationMedia->type !== 'video' && $requireAuth,
            $publicationMedia->type === 'video' ? null : $variant
        );
    }
}
