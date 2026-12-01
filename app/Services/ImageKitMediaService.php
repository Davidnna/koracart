<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ImageKitMediaService
{
    public function upload(UploadedFile $file, string $folder): array
    {
        $privateKey = (string) config('services.imagekit.private_key');

        if ($privateKey === '') {
            throw new RuntimeException('Product and shop image uploads are not configured.');
        }

        $contents = file_get_contents($file->getRealPath());
        if ($contents === false) {
            throw new RuntimeException('The selected image could not be read.');
        }

        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $extension = strtolower($file->getClientOriginalExtension());
        $fileName = Str::limit(Str::slug($originalName ?: 'koracart-image'), 60, '') . '-' . Str::lower(Str::random(8));
        if ($extension !== '') {
            $fileName .= '.' . $extension;
        }

        $response = Http::withBasicAuth($privateKey, '')
            ->acceptJson()
            ->timeout(25)
            ->attach('file', $contents, $file->getClientOriginalName())
            ->post('https://upload.imagekit.io/api/v1/files/upload', [
                'fileName' => $fileName,
                'folder' => '/koracart/' . trim($folder, '/'),
                'useUniqueFileName' => true,
            ]);

        $response->throw();
        $payload = $response->json();

        if (!is_array($payload) || empty($payload['url']) || empty($payload['fileId'])) {
            throw new RuntimeException('ImageKit returned an incomplete upload response.');
        }

        return [
            'url' => (string) $payload['url'],
            'file_id' => (string) $payload['fileId'],
        ];
    }

    public function delete(?string $fileId): void
    {
        $privateKey = (string) config('services.imagekit.private_key');
        if (!$fileId || $privateKey === '') {
            return;
        }

        try {
            Http::withBasicAuth($privateKey, '')
                ->acceptJson()
                ->timeout(15)
                ->delete('https://api.imagekit.io/v1/files/' . rawurlencode($fileId))
                ->throw();
        } catch (Throwable $exception) {
            Log::warning('KoraCart could not delete a replaced ImageKit asset.', [
                'file_id' => $fileId,
                'exception' => $exception::class,
            ]);
        }
    }
}
