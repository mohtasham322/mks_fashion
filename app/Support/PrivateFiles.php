<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Customer artwork + staff proofs live on the PRIVATE "local" disk (storage/app/private).
 * They are only reachable through signed URLs (route files.show), so links can't be guessed
 * or edited. URLs are relative, so they keep working if the domain changes.
 */
final class PrivateFiles
{
    /** Accepted artwork types (same list as validation.js). */
    public const EXTENSIONS = ['png', 'jpg', 'jpeg', 'svg', 'webp', 'pdf', 'ai', 'psd'];

    /** Types a browser can draw in the mockup preview. */
    public const PREVIEWABLE = ['png', 'jpg', 'jpeg', 'svg', 'webp'];

    public const MAX_KB = 25600; // 25 MB

    public const UPLOAD_DIR = 'artwork/uploads';

    /** Validation rules for one artwork file. */
    public static function rules(): array
    {
        return ['file', 'max:'.self::MAX_KB, 'extensions:'.implode(',', self::EXTENSIONS)];
    }

    public static function messages(string $attribute): array
    {
        return [
            $attribute.'.max' => 'Files must be 25 MB or smaller.',
            $attribute.'.extensions' => 'Use a PNG, JPG, SVG, WEBP, PDF, AI or PSD file.',
            $attribute.'.uploaded' => 'The upload failed — the file may be too large for the server.',
        ];
    }

    /**
     * Store an uploaded file and return the artwork entry used in cart lines, quotes and designs.
     *
     * @return array{fileName: string, fileSize: int, type: ?string, path: string, preview: ?string}
     */
    public static function store(UploadedFile $file, string $dir = self::UPLOAD_DIR): array
    {
        $ext = Str::lower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $path = $file->storeAs($dir, Str::uuid().'.'.$ext, 'local');

        return [
            'fileName' => Str::limit($file->getClientOriginalName(), 180, ''),
            'fileSize' => (int) $file->getSize(),
            'type' => $file->getMimeType(),
            'path' => $path,
            'preview' => self::previewUrl($path),
        ];
    }

    /** Signed, relative URL to view a private file inline. */
    public static function url(?string $path): ?string
    {
        return $path ? URL::signedRoute('files.show', ['path' => $path], absolute: false) : null;
    }

    /** Signed URL that downloads the file with its original name. */
    public static function downloadUrl(?string $path, ?string $name = null): ?string
    {
        return $path ? URL::signedRoute('files.show', array_filter(['path' => $path, 'download' => 1, 'name' => $name]), absolute: false) : null;
    }

    /** Preview URL only for image types the mockup can draw. */
    public static function previewUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return in_array(Str::lower(pathinfo($path, PATHINFO_EXTENSION)), self::PREVIEWABLE, true) ? self::url($path) : null;
    }

    public static function sizeText(?int $bytes): string
    {
        if ($bytes === null) {
            return '';
        }

        return match (true) {
            $bytes < 1024 => $bytes.' B',
            $bytes < 1048576 => round($bytes / 1024).' KB',
            default => number_format($bytes / 1048576, 1).' MB',
        };
    }
}
