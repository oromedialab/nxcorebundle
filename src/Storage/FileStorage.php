<?php

declare(strict_types=1);

namespace OroMediaLab\NxCoreBundle\Storage;

/** Where uploaded files live: any S3-compatible store (MinIO, Amazon S3, DigitalOcean Spaces). */
interface FileStorage
{
    /**
     * Stores a local file under `$key` (e.g. "2026/10/abc.jpg"), readable by anyone.
     * `$contentDisposition` (e.g. "attachment") is sent with the file: an SVG stored with
     * "attachment" downloads when opened on its own instead of rendering as a page.
     */
    public function put(string $key, string $localPath, string $contentType, ?string $contentDisposition = null): void;

    /** The address browsers load stored files from; a file's URL is this plus "/" and its key. */
    public function publicUrl(): string;
}
