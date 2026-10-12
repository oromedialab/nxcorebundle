<?php

declare(strict_types=1);

namespace OroMediaLab\NxCoreBundle\Storage;

use Aws\Exception\AwsException;
use Aws\S3\S3Client;

/** Files in an S3-compatible bucket, configured from STORAGE_* settings (never from code). */
final class S3FileStorage implements FileStorage
{
    private ?S3Client $client = null;

    public function __construct(
        private readonly string $endpoint,
        private readonly string $region,
        private readonly string $bucket,
        private readonly string $key,
        #[\SensitiveParameter] private readonly string $secret,
        private readonly bool $pathStyle,
        private readonly string $publicUrl,
    ) {
    }

    public function put(string $key, string $localPath, string $contentType, ?string $contentDisposition = null): void
    {
        $body = fopen($localPath, 'rb');
        if ($body === false) {
            throw new \RuntimeException('The uploaded file could not be read.');
        }
        try {
            $this->client()->putObject([
                'Bucket' => $this->bucket,
                'Key' => ltrim($key, '/'),
                'Body' => $body,
                'ContentType' => $contentType,
                'ACL' => 'public-read',
                ...(null !== $contentDisposition ? ['ContentDisposition' => $contentDisposition] : []),
            ]);
        } catch (AwsException $e) {
            throw new \RuntimeException('The file could not be stored: ' . $e->getAwsErrorMessage(), 0, $e);
        } finally {
            if (is_resource($body)) {
                fclose($body);
            }
        }
    }

    public function publicUrl(): string
    {
        return rtrim($this->publicUrl, '/');
    }

    private function client(): S3Client
    {
        if ($this->endpoint === '' || $this->bucket === '' || $this->key === '' || $this->secret === '') {
            throw new \LogicException('File storage is not configured: set STORAGE_ENDPOINT, STORAGE_BUCKET, STORAGE_KEY and STORAGE_SECRET.');
        }

        return $this->client ??= new S3Client([
            'version' => 'latest',
            'region' => $this->region,
            'endpoint' => $this->endpoint,
            'use_path_style_endpoint' => $this->pathStyle,
            'credentials' => ['key' => $this->key, 'secret' => $this->secret],
        ]);
    }
}
