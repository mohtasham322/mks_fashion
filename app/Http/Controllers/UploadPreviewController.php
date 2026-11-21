<?php

namespace App\Http\Controllers;

use Livewire\Drawer\Utils;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Staff-only thumbnails for Livewire temporary uploads (admin product images, artwork proofs).
 *
 * Replaces Livewire's own preview URL (/livewire-xxx/preview-file/<name>.png?expires=…&signature=…),
 * which returns 401 on the live server: the host treats URLs ending in an image extension differently
 * and the signature no longer validates. This URL has no file extension and no query string; access is
 * protected by the admin auth + staff middleware instead of a signature.
 */
class UploadPreviewController
{
    public static function url(TemporaryUploadedFile $file): string
    {
        // Cloud disks already return a direct, provider-signed URL.
        if (FileUploadConfiguration::isUsingS3() || FileUploadConfiguration::isUsingGCS()) {
            return $file->temporaryUrl();
        }

        $token = rtrim(strtr(base64_encode($file->getFilename()), '+/', '-_'), '=');

        return route('admin.upload-preview', ['token' => $token]);
    }

    public function __invoke(string $token)
    {
        $name = base64_decode(strtr($token, '-_', '+/'), true);

        abort_unless(
            is_string($name)
            && preg_match('/^[A-Za-z0-9._=+-]+$/', $name)   // a bare filename: no slashes, no traversal
            && in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), (array) config('livewire.temporary_file_upload.preview_mimes'), true)
            && FileUploadConfiguration::storage()->exists(FileUploadConfiguration::path($name)),
            404
        );

        return Utils::pretendPreviewResponseIsPreviewFile($name);
    }
}
