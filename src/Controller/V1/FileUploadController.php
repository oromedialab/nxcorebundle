<?php

namespace OroMediaLab\NxCoreBundle\Controller\V1;

use OroMediaLab\NxCoreBundle\Enum\ApiResponseCode;
use OroMediaLab\NxCoreBundle\Storage\FileStorage;
use OroMediaLab\NxCoreBundle\Utils\ApiResponse;
use OroMediaLab\NxCoreBundle\Utils\Common;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;

class FileUploadController extends BaseController
{
    /**
     * Files a browser runs as a document (markup, scripts, SVG): never stored here, because this
     * store is public and serves them as they are. Products that need SVG (e.g. a logo) take it
     * through their own upload, which cleans it first.
     */
    private const REFUSED_TYPES = [
        'image/svg+xml', 'text/html', 'application/xhtml+xml', 'text/xml', 'application/xml',
        'text/javascript', 'application/javascript', 'application/x-javascript', 'text/x-php', 'application/x-httpd-php',
    ];

    public function __construct(private readonly FileStorage $storage)
    {
    }

    public function upload(Request $request): ApiResponse
    {
        $file = $request->files->get('file');
        if (!$file instanceof UploadedFile) {
            return new ApiResponse(ApiResponseCode::FILE_NOT_UPLOADED);
        }

        // Read from the uploaded file itself (its content, not its name), not fetched back from the store.
        $mimeType = $file->getMimeType() ?? 'application/octet-stream';
        if (\in_array($mimeType, self::REFUSED_TYPES, true)) {
            return new ApiResponse(ApiResponseCode::VALIDATION_FAILED, [], ['message' => 'This kind of file cannot be uploaded: ' . $mimeType]);
        }
        $key = sprintf('%s/%s/%s.%s', date('Y'), date('m'), Common::generateRandomString(random_int(36, 64)), $file->guessExtension() ?? 'bin');
        $this->storage->put($key, $file->getPathname(), $mimeType);

        return new ApiResponse(ApiResponseCode::FILE_UPLOADED, [
            'base_url' => $this->storage->publicUrl(),
            'mime_type' => $mimeType,
            'files' => ['file' => '/' . $key],
        ]);
    }
}
