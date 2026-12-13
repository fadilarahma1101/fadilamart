<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Mengelola unggah dan hapus foto barang ke Azure Blob Storage atau disk lokal.
 */
class ProductPhotoStorage
{
    private const AZURE_API_VERSION = '2021-08-06';

    /**
     * Simpan foto barang dan kembalikan URL publiknya.
     */
    public function store(UploadedFile $file, ?string $previousUrl = null): string
    {
        $url = $this->usesAzure()
            ? $this->uploadToAzure($file)
            : $this->uploadLocally($file);

        if ($previousUrl) {
            $this->delete($previousUrl);
        }

        return $url;
    }

    /**
     * Hapus foto barang lama jika berasal dari penyimpanan aplikasi.
     */
    public function delete(?string $url): void
    {
        if (! $url) {
            return;
        }

        if (str_starts_with($url, '/storage/')) {
            $relativePath = Str::after($url, '/storage/');
            Storage::disk('public')->delete($relativePath);

            return;
        }

        if ($this->usesAzure()) {
            $this->deleteFromAzure($url);
        }
    }

    public function usesAzure(): bool
    {
        return config('services.azure_blob.driver') === 'azure';
    }

    private function uploadLocally(UploadedFile $file): string
    {
        $extension = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = Str::uuid().'.'.strtolower($extension);
        $path = $file->storeAs('products', $filename, 'public');

        return '/storage/'.$path;
    }

    private function uploadToAzure(UploadedFile $file): string
    {
        $account = (string) config('services.azure_blob.account');
        $container = trim((string) config('services.azure_blob.container', 'product-photos'), '/');
        $key = config('services.azure_blob.key');
        $sasToken = config('services.azure_blob.sas_token');

        if ($account === '' || $container === '' || (! $key && ! $sasToken)) {
            throw new RuntimeException('Konfigurasi Azure Blob Storage belum lengkap.');
        }

        $extension = $file->getClientOriginalExtension() ?: 'jpg';
        $blobName = 'products/'.Str::uuid().'.'.strtolower($extension);
        $content = $file->get();
        $contentLength = strlen($content);
        $contentType = $file->getMimeType() ?: 'application/octet-stream';
        $date = gmdate('D, d M Y H:i:s').' GMT';

        $baseUrl = "https://{$account}.blob.core.windows.net/{$container}/{$blobName}";
        $headers = [
            'x-ms-blob-type' => 'BlockBlob',
            'x-ms-date' => $date,
            'x-ms-version' => self::AZURE_API_VERSION,
            'Content-Type' => $contentType,
        ];

        if ($sasToken) {
            $requestUrl = $baseUrl.'?'.ltrim((string) $sasToken, '?');
        } else {
            $requestUrl = $baseUrl;
            $headers['Authorization'] = $this->buildSharedKeyAuthorization(
                method: 'PUT',
                account: $account,
                key: (string) $key,
                canonicalResource: "/{$account}/{$container}/{$blobName}",
                contentLength: (string) $contentLength,
                contentType: $contentType,
                canonicalHeaders: [
                    'x-ms-blob-type' => 'BlockBlob',
                    'x-ms-date' => $date,
                    'x-ms-version' => self::AZURE_API_VERSION,
                ],
            );
        }

        $response = Http::withHeaders($headers)
            ->withBody($content, $contentType)
            ->put($requestUrl);

        if (! $response->successful()) {
            throw new RuntimeException("Gagal mengunggah foto ke Azure Blob Storage (HTTP {$response->status()}).");
        }

        $publicBase = rtrim((string) config('services.azure_blob.public_url'), '/');

        return $publicBase !== ''
            ? "{$publicBase}/{$blobName}"
            : $baseUrl;
    }

    private function deleteFromAzure(string $url): void
    {
        $account = (string) config('services.azure_blob.account');
        $container = trim((string) config('services.azure_blob.container', 'product-photos'), '/');
        $key = config('services.azure_blob.key');
        $sasToken = config('services.azure_blob.sas_token');

        if ($account === '' || $container === '' || (! $key && ! $sasToken)) {
            return;
        }

        $blobName = $this->extractBlobName($url, $account, $container);
        if (! $blobName) {
            return;
        }

        $date = gmdate('D, d M Y H:i:s').' GMT';
        $baseUrl = "https://{$account}.blob.core.windows.net/{$container}/{$blobName}";
        $headers = [
            'x-ms-date' => $date,
            'x-ms-version' => self::AZURE_API_VERSION,
        ];

        if ($sasToken) {
            $requestUrl = $baseUrl.'?'.ltrim((string) $sasToken, '?');
        } else {
            $requestUrl = $baseUrl;
            $headers['Authorization'] = $this->buildSharedKeyAuthorization(
                method: 'DELETE',
                account: $account,
                key: (string) $key,
                canonicalResource: "/{$account}/{$container}/{$blobName}",
                contentLength: '',
                contentType: '',
                canonicalHeaders: [
                    'x-ms-date' => $date,
                    'x-ms-version' => self::AZURE_API_VERSION,
                ],
            );
        }

        Http::withHeaders($headers)->delete($requestUrl);
    }

    private function extractBlobName(string $url, string $account, string $container): ?string
    {
        $prefix = "https://{$account}.blob.core.windows.net/{$container}/";
        if (str_starts_with($url, $prefix)) {
            return strtok(Str::after($url, $prefix), '?') ?: null;
        }

        $publicBase = rtrim((string) config('services.azure_blob.public_url'), '/');
        if ($publicBase !== '' && str_starts_with($url, $publicBase.'/')) {
            return strtok(Str::after($url, $publicBase.'/'), '?') ?: null;
        }

        return null;
    }

    /**
     * @param  array<string, string>  $canonicalHeaders
     */
    private function buildSharedKeyAuthorization(
        string $method,
        string $account,
        string $key,
        string $canonicalResource,
        string $contentLength,
        string $contentType,
        array $canonicalHeaders
    ): string {
        ksort($canonicalHeaders);
        $headerLines = '';
        foreach ($canonicalHeaders as $name => $value) {
            $headerLines .= strtolower($name).':'.$value."\n";
        }

        $stringToSign = implode("\n", [
            $method,
            '', // Content-Encoding
            '', // Content-Language
            $contentLength,
            '', // Content-MD5
            $contentType,
            '', // Date
            '', // If-Modified-Since
            '', // If-Match
            '', // If-None-Match
            '', // If-Unmodified-Since
            '', // Range
        ])."\n".$headerLines.$canonicalResource;

        $decodedKey = base64_decode($key, true);
        if ($decodedKey === false) {
            throw new RuntimeException('Format AZURE_STORAGE_KEY tidak valid.');
        }

        $signature = base64_encode(hash_hmac('sha256', $stringToSign, $decodedKey, true));

        return "SharedKey {$account}:{$signature}";
    }
}
