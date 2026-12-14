<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class CloudinaryService
{
    private ?string $cloudName = null;
    private ?string $apiKey = null;
    private ?string $apiSecret = null;
    private string $folder;

    public function __construct()
    {
        $url = config('services.cloudinary.url');
        if ($url && preg_match('#^cloudinary://([^:]+):([^@]+)@(.+)$#', trim($url), $matches)) {
            $this->apiKey = $matches[1];
            $this->apiSecret = $matches[2];
            $this->cloudName = $matches[3];
        } else {
            $this->cloudName = config('services.cloudinary.cloud_name');
            $this->apiKey = config('services.cloudinary.api_key');
            $this->apiSecret = config('services.cloudinary.api_secret');
        }

        $this->folder = config('services.cloudinary.folder', 'digital-menu') ?: 'digital-menu';
    }

    public function isConfigured(): bool
    {
        return ! empty($this->cloudName) && ! empty($this->apiKey) && ! empty($this->apiSecret);
    }

    public function upload(UploadedFile $file): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Cloudinary credentials are not configured.');
        }

        $timestamp = time();
        $paramsToSign = [
            'folder' => $this->folder,
            'timestamp' => $timestamp,
        ];
        ksort($paramsToSign);

        $signatureBase = collect($paramsToSign)
            ->map(fn ($value, $key) => "{$key}={$value}")
            ->implode('&');
        $signature = sha1($signatureBase.$this->apiSecret);

        $endpoint = "https://api.cloudinary.com/v1_1/{$this->cloudName}/image/upload";

        $response = Http::attach(
            'file',
            fopen($file->getRealPath(), 'r'),
            $file->getClientOriginalName() ?: 'upload.jpg'
        )->post($endpoint, [
            'api_key' => $this->apiKey,
            'timestamp' => $timestamp,
            'folder' => $this->folder,
            'signature' => $signature,
        ]);

        if (! $response->successful()) {
            $message = $response->json('error.message') ?? 'Cloudinary image upload failed.';
            throw new RuntimeException($message);
        }

        $secureUrl = $response->json('secure_url');
        if (! $secureUrl) {
            throw new RuntimeException('Cloudinary did not return a secure_url.');
        }

        return $secureUrl;
    }

    public function deleteByUrl(?string $url): void
    {
        if (! $this->isConfigured() || ! $url || ! str_contains($url, 'res.cloudinary.com')) {
            return;
        }

        if (! preg_match('#/upload/(?:v\d+/)?(.+?)\.[a-zA-Z0-9]+$#', $url, $matches)) {
            return;
        }

        $publicId = $matches[1];
        $timestamp = time();
        $signature = sha1("public_id={$publicId}&timestamp={$timestamp}{$this->apiSecret}");

        Http::asForm()->post("https://api.cloudinary.com/v1_1/{$this->cloudName}/image/destroy", [
            'public_id' => $publicId,
            'api_key' => $this->apiKey,
            'timestamp' => $timestamp,
            'signature' => $signature,
        ]);
    }
}
