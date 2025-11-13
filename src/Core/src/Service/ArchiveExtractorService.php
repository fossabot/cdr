<?php

namespace Core\Service;

use Archive7z\Archive7z;
use Archive7z\Exception as Archive7zException;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * @note
 * $extractor = new ArchiveExtractorService($logger);
 *
 * Basic extraction
 * $extractDir = $extractor->extract('/path/to/archive.7z');
 *
 * // Advanced extraction with options
 * $extractDir = $extractor->extract('/path/to/archive.7z', [
 * 'file_patterns' => ['/\.csv$/', '/report/'],
 * 'password' => 'secret123',
 * 'overwrite_mode' => Archive7z::OVERWRITE_MODE_U  // Auto rename existing files
 * ]);
 */
class ArchiveExtractorService
{
    private LoggerInterface $logger;
    private string $tempDirectory;
    private string $extractToBinary;

    public function __construct(
        LoggerInterface $logger,
        string $tempDirectory = '/tmp',
        string $extractToBinary = '/usr/bin/7z'
    ) {
        $this->logger = $logger;
        $this->tempDirectory = rtrim($tempDirectory, '/');
        $this->extractToBinary = $extractToBinary;

        $this->validateTempDirectory();
    }

    private function validateTempDirectory(): void
    {
        if (!is_dir($this->tempDirectory)) {
            if (!mkdir($this->tempDirectory, 0755, true)) {
                throw new RuntimeException("Could not create temporary directory: {$this->tempDirectory}");
            }
        }

        if (!is_writable($this->tempDirectory)) {
            throw new RuntimeException("Temporary directory is not writable: {$this->tempDirectory}");
        }
    }

    /**
     * Extract a compressed archive with optional file filtering and configuration
     *
     * @param string $archiveFile Path to the archive file
     * @param array $options Extraction options
     *   - file_patterns: Array of regex patterns to filter files
     *   - password: Optional password for encrypted archives
     *   - overwrite_mode: Overwrite mode (default: always overwrite)
     * @return string Path to the extraction directory
     * @throws RuntimeException
     */
    public function extract(string $archiveFile, array $options = []): string
    {
        $this->validateArchiveFile($archiveFile);

        $extractDir = $this->createUniqueExtractionDirectory();
        $filePatterns = $options['file_patterns'] ?? [];

        try {
            $archive = new Archive7z($archiveFile, $this->extractToBinary);

            // Configure optional settings
            if (isset($options['password'])) {
                $archive->setPassword($options['password']);
            }

            if (isset($options['overwrite_mode'])) {
                $archive->setOverwriteMode($options['overwrite_mode']);
            }

            $archive->setOutputDirectory($extractDir);

            // Extract all entries or filtered entries
            $entries = $archive->getEntries();
            foreach ($entries as $entry) {
                $filename = $entry->getPath();

                if (empty($filePatterns) || $this->matchesAnyPattern($filename, $filePatterns)) {
                    $this->logger->debug('Extracting file from archive', ['file' => $filename]);
                    $archive->extractEntry($entry->getPath());
                }
            }

            $this->logger->info('Archive extracted successfully', [
                'file' => basename($archiveFile),
                'target_dir' => $extractDir,
                'extracted_files' => count(glob($extractDir . '/*'))
            ]);

            return $extractDir;
        } catch (Archive7zException $e) {
            $this->cleanupTempDirectory($extractDir);
            $this->logger->error('Failed to extract archive', [
                'file' => basename($archiveFile),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw new RuntimeException("Failed to extract archive {$archiveFile}: " . $e->getMessage(), 0, $e);
        }
    }

    private function validateArchiveFile(string $archiveFile): void
    {
        if (!file_exists($archiveFile)) {
            throw new RuntimeException("Archive file does not exist: {$archiveFile}");
        }
    }

    private function createUniqueExtractionDirectory(): string
    {
        $extractDir = $this->tempDirectory . '/' . uniqid('extract_', true);
        if (!mkdir($extractDir, 0755, true)) {
            throw new RuntimeException("Could not create extraction directory: {$extractDir}");
        }
        return $extractDir;
    }

    private function matchesAnyPattern(string $filename, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $filename)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Clean up a temporary directory after processing
     */
    public function cleanupTempDirectory(string $directory): bool
    {
        if (!is_dir($directory)) {
            return true;
        }

        $this->logger->debug('Cleaning up temporary directory', ['directory' => $directory]);

        try {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );

            foreach ($files as $fileinfo) {
                $path = $fileinfo->getRealPath();
                if ($fileinfo->isDir()) {
                    rmdir($path);
                } else {
                    unlink($path);
                }
            }

            return rmdir($directory);
        } catch (\Exception $e) {
            $this->logger->error('Error cleaning up temporary directory', [
                'directory' => $directory,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
}