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
    public function __construct(private readonly FileStorage $storage)
    {
    }

    public function upload(Request $request): ApiResponse
    {
        $file = $request->files->get('file');
        if (!$file instanceof UploadedFile) {
            return new ApiResponse(ApiResponseCode::FILE_NOT_UPLOADED);
        }

        // Read from the uploaded file itself, not fetched back from the store.
        $mimeType = $file->getMimeType() ?? 'application/octet-stream';
        $key = sprintf('%s/%s/%s.%s', date('Y'), date('m'), Common::generateRandomString(random_int(36, 64)), $file->guessExtension() ?? 'bin');
        $this->storage->put($key, $file->getPathname(), $mimeType);

        return new ApiResponse(ApiResponseCode::FILE_UPLOADED, [
            'base_url' => $this->storage->publicUrl(),
            'mime_type' => $mimeType,
            'files' => ['file' => '/' . $key],
        ]);
    }
}
