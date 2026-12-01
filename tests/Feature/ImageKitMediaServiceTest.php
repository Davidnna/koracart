<?php

namespace Tests\Feature;

use App\Services\ImageKitMediaService;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImageKitMediaServiceTest extends TestCase
{
    public function test_vendor_image_is_uploaded_to_imagekit_and_returns_public_url_and_file_id(): void
    {
        config(['services.imagekit.private_key' => 'private_test_key']);
        Http::fake([
            'https://upload.imagekit.io/api/v1/files/upload' => Http::response([
                'url' => 'https://ik.imagekit.io/test/koracart/products/item.jpg',
                'fileId' => 'file_test_123',
            ], 200),
        ]);

        $result = app(ImageKitMediaService::class)->upload(
            UploadedFile::fake()->image('item.jpg'),
            'products'
        );

        $this->assertSame('https://ik.imagekit.io/test/koracart/products/item.jpg', $result['url']);
        $this->assertSame('file_test_123', $result['file_id']);
        Http::assertSent(fn (Request $request) =>
            $request->url() === 'https://upload.imagekit.io/api/v1/files/upload'
            && $request->hasHeader('Authorization')
        );
    }

    public function test_replaced_image_can_be_deleted_from_imagekit(): void
    {
        config(['services.imagekit.private_key' => 'private_test_key']);
        Http::fake([
            'https://api.imagekit.io/v1/files/file_test_123' => Http::response([], 204),
        ]);

        app(ImageKitMediaService::class)->delete('file_test_123');

        Http::assertSent(fn (Request $request) =>
            $request->method() === 'DELETE'
            && $request->url() === 'https://api.imagekit.io/v1/files/file_test_123'
        );
    }
}
