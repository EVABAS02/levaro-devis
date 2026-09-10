<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class LogoUploader
{
    public function upload(UploadedFile $file, int $userId): string
    {
        $cloudName = trim(config('services.cloudinary.cloud_name'));
        $apiKey = trim(config('services.cloudinary.api_key'));
        $apiSecret = trim(config('services.cloudinary.api_secret'));
        $timestamp = time();
        $publicId = 'levaro/logos/user-' . $userId;

        $paramsToSign = "public_id={$publicId}&timestamp={$timestamp}";
        $signature = sha1($paramsToSign . $apiSecret);

        $response = Http::attach('file', file_get_contents($file->getRealPath()), $file->getClientOriginalName())
            ->post("https://api.cloudinary.com/v1_1/{$cloudName}/image/upload", [
                'api_key' => $apiKey,
                'timestamp' => $timestamp,
                'public_id' => $publicId,
                'signature' => $signature,
            ]);

        if (!$response->successful()) {
            throw new \Exception('Échec de l\'upload du logo : ' . $response->body());
        }

        return $response->json('secure_url');
    }
}
