<?php

namespace Core\Service\Traits;

use RuntimeException;

trait ServiceUploadFileTrait
{
    protected array $mimeTypeMap = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/bmp' => 'bmp',
        'image/webp' => 'webp',
        'image/svg+xml' => 'svg',
        'application/pdf' => 'pdf',
        'application/zip' => 'zip',
        'application/x-rar-compressed' => 'rar',
        'text/plain' => 'txt',
        'text/html' => 'html',
        'text/css' => 'css',
        'text/javascript' => 'js',
        // Add more mappings as needed
    ];

    /**
     * Get the file extension from the filename.
     */
    public function getFileExtension(string $filename): ?string
    {
        return pathinfo($filename, PATHINFO_EXTENSION) ?: null;
    }

    /**
     * Get the file extension from a MIME type.
     */
    public function getFileExtensionFromMimeType(string $mimeType): ?string
    {
        return $this->mimeTypeMap[$mimeType] ?? null;
    }

    /**
     * Save file content to the specified directory.
     */
    public function putFileContent(string $fileName, string $content, string $fileDir = null): string
    {
        $baseDir = realpath('data/public') ?: 'data/public';
        if (!is_dir($baseDir)) {
            $this->createDirectory($baseDir);
        }
        $fileDir = $fileDir ? $baseDir . DIRECTORY_SEPARATOR . $fileDir : $baseDir . DIRECTORY_SEPARATOR . 'upload';
        $this->createDirectory($fileDir);
        $filePath = $fileDir . DIRECTORY_SEPARATOR . $fileName;
        if (file_put_contents($filePath, $content) === false) {
            throw new RuntimeException("Failed to write content to file: $filePath");
        }
        return $filePath;
    }


    /**
     * Create a directory if it doesn't exist.
     */
    public function createDirectory(string $path): void
    {
        if (!is_dir($path) && !mkdir($path, 0755, true) && !is_dir($path)) {
            throw new RuntimeException("Failed to create directory: $path");
        }
    }

    /**
     * Get file properties from a Base64 string.
     */
    public function getFilePropertiesFromBase64(string $base64String): array
    {
        $fileData = base64_decode($base64String, true);
        if ($fileData === false) {
            throw new RuntimeException("Invalid base64 string.");
        }

        $tempFilePath = tempnam(sys_get_temp_dir(), 'tmp_');
        if ($tempFilePath === false || file_put_contents($tempFilePath, $fileData) === false) {
            throw new RuntimeException("Failed to create temporary file.");
        }

        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($fileInfo, $tempFilePath);
        finfo_close($fileInfo);

        return [
            'mime_type' => $mimeType,
            'size' => filesize($tempFilePath),
            'tmp_name' => $tempFilePath,
        ];
    }

    public function getDownloadPath(string $fullPath, string $directory = '/upload'): ?string
    {
        $position = strpos($fullPath, $directory);
        if ($position !== false) {
            // Extract the substring starting from "/upload"
            return substr($fullPath, $position); // Outputs: /upload/66f6e70a7bcf8.xls
        }
        return null;
    }

    public function convertToSlug($text): string
    {
        // Convert to lowercase
        $text = strtolower($text);

        // Remove accents
        $text = iconv('UTF-8', 'ASCII//TRANSLIT', $text);

        // Replace non-letter or digits by hyphens
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);

        // Trim hyphens from beginning and end
        return trim($text, '-');
    }
}
