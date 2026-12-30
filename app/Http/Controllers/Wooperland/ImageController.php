<?php

namespace App\Http\Controllers\Wooperland;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wooperland\ImageUploadRequest;
use App\Models\Children;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class ImageController extends Controller
{
    public function uploadChildAvatar(ImageUploadRequest $request, Children $child): JsonResponse
    {
        $this->authorize('update', $child);
        $url = $this->uploadImage($request, 'wooperland/children');
        $child->update(['avatar' => $url, 'avatar_article_id' => null]);

        return response()->json(['avatar' => $url]);
    }

    public function uploadContentImage(ImageUploadRequest $request): JsonResponse
    {
        return response()->json(['url' => $this->uploadImage($request, 'wooperland/content')]);
    }

    private function uploadImage(ImageUploadRequest $request, string $folder): string
    {
        $data = $request->validated();
        $cloudName = config('services.cloudinary.cloud_name');
        $apiKey = config('services.cloudinary.api_key');
        $apiSecret = config('services.cloudinary.api_secret');

        if (! $cloudName || ! $apiKey || ! $apiSecret) {
            throw ValidationException::withMessages([
                'image' => 'Cloudinary is not configured. Set CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, and CLOUDINARY_API_SECRET.',
            ]);
        }

        $timestamp = time();
        $signature = sha1("folder={$folder}&timestamp={$timestamp}{$apiSecret}");
        $image = $data['image'];
        $response = Http::asMultipart()
            ->attach('file', file_get_contents($image->getRealPath()), $image->getClientOriginalName())
            ->post("https://api.cloudinary.com/v1_1/{$cloudName}/image/upload", [
                'api_key' => $apiKey,
                'folder' => $folder,
                'timestamp' => $timestamp,
                'signature' => $signature,
            ])
            ->throw();

        $url = $response->json('secure_url');
        abort_unless(is_string($url) && str_starts_with($url, 'https://'), 502, 'Cloudinary returned an invalid image URL.');

        return $url;
    }
}
