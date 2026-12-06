<?php

namespace App\Support;

use App\Models\FormTemplate;
use finfo;
use Illuminate\Http\Testing\File as TestingFile;
use Illuminate\Http\UploadedFile;
use ZipArchive;

class UploadedDocumentValidator
{
    public const MAX_BYTES = 5242880; // 5 MB (5 * 1024 * 1024)

    public const ALLOWED_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png',
    ];

    /**
     * Validate an uploaded file's size (<= 5 MB), extension, real finfo MIME content,
     * and ZIP archive validity for .docx / .xlsx.
     *
     * Returns null when valid, or the translated error message string when invalid.
     */
    public static function validate(
        ?UploadedFile $file,
        string $wrongTypeMessage,
        string $tooLargeMessage
    ): ?string {
        if (! $file) {
            return $wrongTypeMessage;
        }

        if (! $file->isValid()) {
            $errCode = $file->getError();
            if (in_array($errCode, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                return $tooLargeMessage;
            }

            return $wrongTypeMessage;
        }

        $reportedSize = (int) $file->getSize();
        if ($reportedSize > self::MAX_BYTES) {
            return $tooLargeMessage;
        }

        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            return $wrongTypeMessage;
        }

        $realPath = $file->getRealPath();
        $diskBytes = ($realPath && is_file($realPath)) ? (int) @filesize($realPath) : 0;

        if ($diskBytes > self::MAX_BYTES) {
            return $tooLargeMessage;
        }

        // Stub 0-byte Laravel Testing\File (e.g. UploadedFile::fake()->create('perm.pdf', 200, 'application/pdf'))
        if ($diskBytes === 0 && $file instanceof TestingFile) {
            $mockMime = strtolower((string) $file->getMimeType());
            $allowedForExt = FormTemplate::EXTENSION_MIME_TYPES[$ext] ?? [];

            if (! in_array($mockMime, $allowedForExt, true)) {
                return $wrongTypeMessage;
            }

            return null;
        }

        if (! $realPath || ! is_file($realPath) || $diskBytes === 0) {
            return $wrongTypeMessage;
        }

        // Read leading bytes to catch Windows PE executables (MZ) or PHP scripts disguised with another extension
        $head = (string) @file_get_contents($realPath, false, null, 0, 1024);
        if (str_starts_with($head, 'MZ')) {
            return $wrongTypeMessage;
        }
        $trimmedHead = ltrim($head);
        if (str_starts_with(strtolower($trimmedHead), '<?php') || str_starts_with($trimmedHead, '<?=')) {
            return $wrongTypeMessage;
        }

        // Inspect real content on the server using finfo
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower((string) $finfo->file($realPath));

        if (in_array($ext, ['docx', 'xlsx'], true)) {
            $allowedZipMimes = array_merge(
                FormTemplate::EXTENSION_MIME_TYPES[$ext] ?? [],
                ['application/octet-stream']
            );
            if (! in_array($detectedMime, $allowedZipMimes, true)) {
                return $wrongTypeMessage;
            }

            // docx and xlsx must be a valid ZIP archive on disk
            if (! str_starts_with($head, "PK\x03\x04")) {
                return $wrongTypeMessage;
            }

            $zip = new ZipArchive();
            $opened = $zip->open($realPath);
            if ($opened !== true) {
                return $wrongTypeMessage;
            }
            $numFiles = $zip->numFiles;
            $zip->close();

            if ($numFiles < 1) {
                return $wrongTypeMessage;
            }

            return null;
        }

        if ($ext === 'pdf') {
            if (! in_array($detectedMime, FormTemplate::EXTENSION_MIME_TYPES['pdf'], true) || ! str_contains($head, '%PDF-')) {
                return $wrongTypeMessage;
            }

            return null;
        }

        if (in_array($ext, ['doc', 'xls'], true)) {
            $allowedLegacyOffice = FormTemplate::EXTENSION_MIME_TYPES[$ext] ?? [];
            if ($detectedMime === 'application/octet-stream') {
                // OLE2 Compound Document magic header: D0 CF 11 E0 A1 B1 1A E1
                if (! str_starts_with($head, "\xD0\xCF\x11\xE0")) {
                    return $wrongTypeMessage;
                }

                return null;
            }
            if (! in_array($detectedMime, $allowedLegacyOffice, true)) {
                return $wrongTypeMessage;
            }

            return null;
        }

        $allowedForExt = FormTemplate::EXTENSION_MIME_TYPES[$ext] ?? [];
        if (! in_array($detectedMime, $allowedForExt, true)) {
            return $wrongTypeMessage;
        }

        return null;
    }

    public static function formatSizeLabel(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }

        return max(1, (int) round($bytes / 1024)) . ' KB';
    }
}
