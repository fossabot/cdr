<?php

namespace Athonet\CDR\Service;

use DateMalformedStringException;
use DateTime;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;

class CdrFileProcessor
{
    private const string PROCESS_SCRIPT = '/usr/local/DATA/bin/procesa.sh';
    private const string TMP_DIR = '/tmp/cdr-processing/';
    private const int CACHE_DAYS = 30;
    private const int CACHE_TTL = 300; // 5 minutos
    private const int MAX_FILE_SIZE = 104857600; // 100MB
    private const string FEED_DIR = '/usr/local/DATA/FEED/';
    private const int MIN_CSV_SIZE = 10;
    private array $processedFiles = [];
    private ?DateTime $lastCacheUpdate = null;

    public function __construct(
        private readonly LoggerInterface        $logger,
        private readonly EntityManagerInterface $entityManager,
        private readonly string                 $processScript = self::PROCESS_SCRIPT,
        private readonly string                 $tmpDir = self::TMP_DIR
    )
    {

    }


    /**
     * Procesa un archivo CDR
     */

    public function processFile(string $filepath): array
    {
        $filename = basename($filepath);
        $tmpFile = $this->tmpDir . $filename . '.txt';

        try {
            $this->executeProcessScript($filepath, $tmpFile);
            $results = $this->processTempFile($tmpFile);

            if (file_exists($tmpFile)) {
                unlink($tmpFile);
            }

            return $results;

        } catch (Throwable $e) {
            $this->logger->error('Error processing file', [
                'file' => $filename,
                'error' => $e->getMessage()
            ]);

            if (file_exists($tmpFile)) {
                unlink($tmpFile);
            }

            throw $e;
        }
    }

    /**
     * @param string $filepath
     * @param string $tmpFile
     * @return void
     * @throws Throwable
     */
    private function executeProcessScript(string $filepath, string $tmpFile): void
    {
        if (!file_exists($this->processScript)) {
            throw new RuntimeException("Processing script not found: {$this->processScript}");
        }

        $command = sprintf('%s %s',
            escapeshellcmd($this->processScript),
            escapeshellarg($filepath)
        );

        $this->logger->info('Starting CDR processing', [
            'input_file' => basename($filepath),
            'command' => $command
        ]);

        $descriptorSpec = [
            0 => ["pipe", "r"],
            1 => ["pipe", "w"],
            2 => ["pipe", "w"]
        ];

        $pipes = [];
        $process = proc_open($command, $descriptorSpec, $pipes);

        if (!is_resource($process)) {
            throw new RuntimeException("Failed to execute command: $command");
        }

        try {
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $returnCode = proc_close($process);

            if ($returnCode !== 0) {
                $this->logger->error('CDR processing successful', [
                    'input_file' => basename($filepath),
                    'code' => $returnCode,
                    'error' => $stderr
                ]);
                throw new RuntimeException(
                    sprintf(
                        "CDR processing failed with code %d: %s",
                        $returnCode,
                        $stderr
                    )
                );
            }

            if (empty($stdout)) {
                throw new RuntimeException("No output generated from CDR processing script");
            }

            // Escribir la salida al archivo temporal
            if (file_put_contents($tmpFile, $stdout) === false) {
                throw new RuntimeException("Failed to write output to temporary file: $tmpFile");
            }

            $this->logger->info('CDR processing successful', [
                'input_file' => basename($filepath),
                'output' => $stdout,
                'output_size' => strlen($stdout)
            ]);

        } catch (Throwable $e) {
            if (is_resource($process)) {
                proc_terminate($process);
                proc_close($process);
            }
            throw $e;
        }
    }

    private function processTempFile(string $tmpFile): array
    {
        if (!file_exists($tmpFile)) {
            throw new RuntimeException("Temporary file not found: $tmpFile");
        }

        $results = [];
        $handle = fopen($tmpFile, 'r');

        if ($handle === false) {
            throw new RuntimeException("Could not open temporary file: $tmpFile");
        }

        $this->logger->info('Starting temp file processing', [
            'tmp_file' => basename($tmpFile),
            'size' => filesize($tmpFile)
        ]);

        try {
            $lineNumber = 0;
            while (($line = fgets($handle)) !== false) {
                $lineNumber++;
                $line = trim($line);

                // Saltar líneas vacías
                if (empty($line)) {
                    $this->logger->warning('Empty line found', [
                        'line_number' => $lineNumber,
                        'tmp_file' => basename($tmpFile)
                    ]);
                    continue;
                }

                $csvPath = self::FEED_DIR . $line;

                try {
                    // Validación exhaustiva del CSV generado
                    $csvStats = $this->validateAndAnalyzeCsv($csvPath, $lineNumber);

                    if ($csvStats['valid']) {
                        $results[] = [
                            'csv_path' => $csvPath,
                            'type' => $csvStats['type'],
                            'line_count' => $csvStats['line_count'],
                            'file_size' => $csvStats['file_size'],
                            'header_columns' => $csvStats['header_columns']
                        ];

                        $this->logger->info('Valid CSV processed', [
                            'csv_file' => basename($csvPath),
                            'type' => $csvStats['type'],
                            'lines' => $csvStats['line_count'],
                            'size' => $csvStats['file_size']
                        ]);
                    }

                } catch (RuntimeException $e) {
                    $this->logger->error('Error processing CSV file', [
                        'csv_file' => basename($csvPath),
                        'line_number' => $lineNumber,
                        'error' => $e->getMessage()
                    ]);
                    // Continuamos con el siguiente archivo
                    continue;
                }
            }

            if (empty($results)) {
                throw new RuntimeException(
                    sprintf("No valid CSV files were generated from tmp file: %s", basename($tmpFile))
                );
            }

            $this->logger->info('Temp file processing completed', [
                'tmp_file' => basename($tmpFile),
                'total_valid_csvs' => count($results),
                'total_lines_processed' => $lineNumber
            ]);

            return $results;

        } finally {
            fclose($handle);
        }
    }

    private function validateAndAnalyzeCsv(string $csvPath, int $lineNumber): array
    {
        if (!file_exists($csvPath)) {
            throw new RuntimeException("CSV file not found: $csvPath (line $lineNumber)");
        }

        $fileSize = filesize($csvPath);
        if ($fileSize === 0) {
            throw new RuntimeException("Empty CSV file: $csvPath (line $lineNumber)");
        }

        if ($fileSize < self::MIN_CSV_SIZE) {
            throw new RuntimeException(
                sprintf(
                    "CSV file too small (%d bytes): %s (line %d)",
                    $fileSize,
                    $csvPath,
                    $lineNumber
                )
            );
        }

        // Analizar el contenido del CSV
        $handle = fopen($csvPath, 'r');
        if ($handle === false) {
            throw new RuntimeException("Could not open CSV file: $csvPath");
        }

        try {
            // Leer encabezado
            $header = fgetcsv($handle);
            if ($header === false || empty($header)) {
                throw new RuntimeException("Invalid CSV header in file: $csvPath");
            }

            $headerColumns = count($header);
            $type = $this->determineCdrType(basename($csvPath));

            // Validar número de columnas según el tipo
            $expectedColumns = ($type === 'PGW') ? 134 : 112; // Ajustar según tus necesidades
            if ($headerColumns !== $expectedColumns) {
                throw new RuntimeException(
                    sprintf(
                        "Invalid number of columns in %s file: expected %d, got %d",
                        $type,
                        $expectedColumns,
                        $headerColumns
                    )
                );
            }

            // Contar líneas y validar estructura
            $lineCount = 0;
            $invalidLines = 0;
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) !== $headerColumns) {
                    $invalidLines++;
                    continue;
                }
                $lineCount++;
            }

            // Log de estadísticas del CSV
            $this->logger->debug('CSV analysis', [
                'file' => basename($csvPath),
                'type' => $type,
                'header_columns' => $headerColumns,
                'total_lines' => $lineCount,
                'invalid_lines' => $invalidLines,
                'file_size' => $fileSize
            ]);

            // Validar que tengamos al menos algunas líneas válidas
            if ($lineCount === 0) {
                throw new RuntimeException("No valid data rows found in CSV: $csvPath");
            }

            if ($invalidLines > 0) {
                $this->logger->warning('Found invalid lines in CSV', [
                    'file' => basename($csvPath),
                    'invalid_lines' => $invalidLines,
                    'total_lines' => $lineCount
                ]);
            }

            return [
                'valid' => true,
                'type' => $type,
                'line_count' => $lineCount,
                'file_size' => $fileSize,
                'header_columns' => $headerColumns
            ];

        } finally {
            fclose($handle);
        }
    }

    /**
     * Determina el tipo de CDR (PGW o SGW)
     */
    private function determineCdrType(string $filename): string
    {
        return (str_contains($filename, 'PGW')) ? 'PGW' : 'SGW';
    }

    /**
     * Validación básica del archivo
     */
    public function validateFile(string $filepath): void
    {
        if (!file_exists($filepath)) {
            throw new RuntimeException("File not found: $filepath");
        }

        if (!is_readable($filepath)) {
            throw new RuntimeException("File not readable: $filepath");
        }

        $fileSize = filesize($filepath);
        if ($fileSize === 0) {
            throw new RuntimeException("Empty file: $filepath");
        }

        if ($fileSize > self::MAX_FILE_SIZE) {
            throw new RuntimeException(
                sprintf(
                    'File exceeds maximum size of %d bytes: %s (%d bytes)',
                    self::MAX_FILE_SIZE,
                    $filepath,
                    $fileSize
                )
            );
        }
    }

    /**
     * Ejecuta el script de procesamiento
     * @throws DateMalformedStringException
     */

    public function extractDateFromFilename(string $filename, string $filepath): DateTime
    {
        $datePattern = '/\.(\d{8})_-_(\d{4})\+\d{4}\.cdr$/';

        if (preg_match($datePattern, $filename, $matches)) {
            try {
                $date = $matches[1]; // YYYYMMDD
                $time = $matches[2]; // HHMM

                return DateTime::createFromFormat(
                    'YmdHi',
                    $date . $time,
                    new DateTimeZone('UTC')
                );
            } catch (Exception $e) {
                $this->logger->warning('Error parsing date from filename, using file timestamp', [
                    'filename' => $filename,
                    'error' => $e->getMessage()
                ]);
            }
        }

        // Fallback: usar timestamp del archivo
        return new DateTime('@' . filemtime($filepath));
    }


}