<?php

namespace App\Bridge;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Files sent by the Marketing Engine inside the signed JSON body:
 *   { "name": "poster.png", "content": "<base64>" }
 * The body is HMAC-signed as a whole, so the file is covered by the signature.
 */
final class BridgeUpload
{
    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/svg+xml' => 'svg',
        'application/pdf' => 'pdf',
    ];

    /**
     * Validate and store a file on the public disk; returns the stored path.
     *
     * @param  list<string>  $allowedMimes
     */
    public static function store(mixed $file, string $field, string $directory, array $allowedMimes, int $maxKilobytes): string
    {
        if (! is_array($file) || ! is_string($file['content'] ?? null)) {
            throw ValidationException::withMessages([$field => 'The file is missing or malformed.']);
        }

        $bytes = base64_decode($file['content'], true);
        if ($bytes === false || $bytes === '') {
            throw ValidationException::withMessages([$field => 'The file could not be decoded.']);
        }

        if (strlen($bytes) > $maxKilobytes * 1024) {
            throw ValidationException::withMessages([$field => "The file may not be greater than {$maxKilobytes} kilobytes."]);
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'application/octet-stream';
        if (! in_array($mime, $allowedMimes, true) || ! isset(self::MIME_EXTENSIONS[$mime])) {
            throw ValidationException::withMessages([$field => 'This file type is not allowed.']);
        }

        $path = trim($directory, '/').'/'.Str::random(40).'.'.self::MIME_EXTENSIONS[$mime];
        Storage::disk('public')->put($path, $bytes);

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path && ! preg_match('#^https?://#i', $path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
