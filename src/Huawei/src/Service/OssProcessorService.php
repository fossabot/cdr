<?php

namespace Huawei\Service;

use DateTime;
use Doctrine\DBAL\Connection;
use Exception;
use Huawei\Traits\CsvProcessorTrait;
use Huawei\Traits\DirectoryScannerTrait;
use Huawei\Traits\FileMetadataTrait;
use Huawei\Traits\FileProcessorTrait;
use Psr\Log\LoggerInterface;
use RuntimeException;

class OssProcessorService
{
    use FileMetadataTrait;
    use CsvProcessorTrait;
    use FileProcessorTrait;
    use DirectoryScannerTrait;

    private bool $forceProcessing = false;

    public function __construct(
        private readonly Connection      $connection,
        private array                    $config,
        private readonly LoggerInterface $logger
    )
    {
        // Asegurar que la configuración incluya la tabla de metadatos
        $this->config['metadata_table'] = $this->config['metadata_table'] ?? 'metadata_files';

        if (empty($config['source_directory'])) {
            throw new RuntimeException('No source directory configuration provided');
        }
    }

    /**
     * Set force processing option to reprocess files even if already processed
     *
     * @param bool $force Whether to force processing
     */
    public function setForceProcessing(bool $force): void
    {
        $this->forceProcessing = $force;
        $this->logger->info('Force processing option set', [
            'force_processing' => $force
        ]);
    }

    /**
     * Scan and process all pending files within a given number of days
     *
     * @param int $daysBack Number of days to scan back
     * @return array Processing statistics
     */
    public function scanAndProcessPendingFiles(int $daysBack = 7): array
    {
        $startTime = microtime(true);

        $this->logger->info('Scanning for pending files', [
            'type' => $this->getProcessorType(),
            'days_back' => $daysBack
        ]);

        // Verify/create partitions
        $this->ensurePartitionsExist();

        // Initialize statistics
        $stats = [
            'files_processed' => 0,
            'files_error' => 0,
            'records_total' => 0,
            'records_inserted' => 0,
            'records_error' => 0,
            'processing_time' => 0
        ];

        // Get pending files to process
        $pendingFiles = $this->scanForPendingFiles($daysBack);

        $this->logger->info('Found pending files to process', [
            'count' => count($pendingFiles)
        ]);

        // Process each pending file
        foreach ($pendingFiles as $filePath) {
            try {
                $fileStats = $this->processFile($filePath);

                // Update global statistics
                $stats['files_processed']++;
                $stats['records_total'] += $fileStats['records_total'];
                $stats['records_inserted'] += $fileStats['records_inserted'];
                $stats['records_error'] += $fileStats['records_error'] ?? 0;

            } catch (Exception $e) {
                $stats['files_error']++;
                $this->logger->error('Error processing file', [
                    'file' => basename($filePath),
                    'error' => $e->getMessage()
                ]);
            }
        }

        $stats['processing_time'] = round(microtime(true) - $startTime, 2);

        $this->logger->info('Scan and process completed', [
            'files_processed' => $stats['files_processed'],
            'files_error' => $stats['files_error'],
            'records_total' => $stats['records_total'],
            'time' => $stats['processing_time']
        ]);

        return $stats;
    }

    /**
     * Obtiene el tipo de procesador para logs
     *
     * @return string Tipo de procesador
     */
    protected function getProcessorType(): string
    {
        return 'oss_huawei';
    }

    /**
     * Check if partitions exist for the current period and create if needed
     */
    public function ensurePartitionsExist(): void
    {
        $schema = $this->config['schema'] ?? 'huawei_oss';
        $table = $this->config['table'] ?? 'alerts';

        // Get current month and year
        $currentDate = new DateTime();
        $currentYearMonth = $currentDate->format('Ym');

        // Check if partition exists for current month
        $partitionExists = $this->checkPartitionExists($schema, $table, $currentYearMonth);

        if (!$partitionExists) {
            $this->createPartition($schema, $table, $currentYearMonth);
        }

        // Also create next month's partition if we're close to month end
        $dayOfMonth = (int)$currentDate->format('d');
        $daysInMonth = (int)$currentDate->format('t');

        if ($dayOfMonth > ($daysInMonth - 7)) {
            $nextMonth = clone $currentDate;
            $nextMonth->modify('+1 month');
            $nextYearMonth = $nextMonth->format('Ym');

            $nextPartitionExists = $this->checkPartitionExists($schema, $table, $nextYearMonth);
            if (!$nextPartitionExists) {
                $this->createPartition($schema, $table, $nextYearMonth);
            }
        }
    }

    private function checkPartitionExists(string $schema, string $table, string $yearMonth): bool
    {
        return true;
    }

    private function createPartition(string $schema, string $table, string $yearMonth): void
    {
        $year = substr($yearMonth, 0, 4);
        $month = substr($yearMonth, 4, 2);

        // Calculate start and end dates for partition
        $startDate = "{$year}-{$month}-01";

        // Calculate first day of next month
        $nextMonth = (int)$month == 12 ? 1 : (int)$month + 1;
        $nextYear = (int)$month == 12 ? (int)$year + 1 : (int)$year;
        $endDate = sprintf("%04d-%02d-01", $nextYear, $nextMonth);

        $partitionName = "{$table}_{$yearMonth}";

        $sql = "CREATE TABLE IF NOT EXISTS {$schema}.{$partitionName} 
                PARTITION OF {$schema}.{$table} 
                FOR VALUES FROM ('{$startDate}') TO ('{$endDate}')";

        $this->connection->executeStatement($sql);

        $this->logger->info('Created partition', [
            'type' => $this->getProcessorType(),
            'schema' => $schema,
            'table' => $table,
            'partition' => $partitionName,
            'range' => "{$startDate} to {$endDate}"
        ]);
    }

    /**
     * Process a single OSS Huawei file
     *
     * @param string $filePath Ruta completa al archivo
     * @return array Estadísticas de procesamiento
     */
    public function processFile(string $filePath): array
    {
        $startTime = microtime(true);
        $filename = basename($filePath);

        $this->logger->info('Processing file', [
            'type' => $this->getProcessorType(),
            'file' => $filename
        ]);

        // Statistics for this file
        $stats = [
            'records_total' => 0,
            'records_inserted' => 0,
            'records_error' => 0,
            'processing_time' => 0
        ];

        // Check if file was already processed, unless force processing is enabled
        if (!$this->forceProcessing && $this->isFileAlreadyProcessed($filename)) {
            $this->logger->info('File already processed, skipping', [
                'type' => $this->getProcessorType(),
                'file' => $filename
            ]);
            return $stats;
        }

        // Extract date from filename (e.g., 20241009_OSS_Huawei.csv)
        preg_match('/^(\d{8})_OSS_Huawei\.csv$/', $filename, $matches);
        $fileDate = $matches[1] ?? date('Ymd');

        // Calculate MD5 hash for file tracking
        $md5Hash = md5_file($filePath);
        $fileSize = filesize($filePath);

        // Register file metadata
        $metadataId = $this->registerFileMetadata($filename, $fileDate, $fileSize, $md5Hash);

        try {
            // Define field mapping for the CSV processor
            $fieldMap = [
                'Processing Flag' => 'processing_flag',
                'Severity' => 'severity',
                'Alarm ID' => 'alarm_id',
                'Name' => 'name',
                'NE Type' => 'ne_type',
                'Alarm Source' => 'alarm_source',
                'MO Name' => 'mo_name',
                'Location Information' => 'location_information',
                'Occurred On (NT)' => 'occurred_on',
                'Cleared On (NT)' => 'cleared_on',
                'Acknowledged On (ST)' => 'acknowledged_on',
                'Cleared By' => 'cleared_by',
                'Acknowledged By' => 'acknowledged_by',
                'Clearance Status' => 'clearance_status',
                'RRU Name' => 'rru_name',
                'Acknowledgement Status' => 'acknowledgement_status',
                'BBU Name' => 'bbu_name',
                'eNodeB ID' => 'enodeb_id',
                'gNodeB ID' => 'gnodeb_id',
                'Log Serial Number' => 'log_serial_number',
                'User Label' => 'user_label',
                'Equipment Alarm Serial Number' => 'equipment_alarm_serial_number',
                'Additional Information' => 'additional_information',
                'Maintenance Status' => 'maintenance_status'
            ];

            // Use the trait's processCsvFile method
            $csvStats = $this->processCsvFile($filePath, $fieldMap, $metadataId);

            // Update overall stats
            $stats['records_total'] += $csvStats['records_total'];
            $stats['records_inserted'] += $csvStats['records_inserted'];
            $stats['records_error'] += $csvStats['records_error'];

            // Move file to processed directory
            $this->moveFileToProcessed($filePath);

            // Update file metadata
            $processingTime = microtime(true) - $startTime;
            $this->updateFileMetadata(
                $metadataId,
                'success',
                $stats['records_total'],
                $stats['records_inserted'],
                $stats['records_error'],
                $processingTime
            );

        } catch (Exception $e) {
            // Log the error
            $this->logger->error('Error processing file', [
                'type' => $this->getProcessorType(),
                'file' => $filename,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Move to error directory
            $this->moveFileToError($filePath);

            // Update metadata with error
            if (isset($metadataId)) {
                $processingTime = microtime(true) - $startTime;
                $this->updateFileMetadata(
                    $metadataId,
                    'error',
                    $stats['records_total'],
                    $stats['records_inserted'],
                    $stats['records_error'],
                    $processingTime,
                    $e->getMessage()
                );
            }

            throw $e;
        }

        $stats['processing_time'] = round(microtime(true) - $startTime, 2);

        $this->logger->info('File processed successfully', [
            'type' => $this->getProcessorType(),
            'file' => $filename,
            'records_total' => $stats['records_total'],
            'records_inserted' => $stats['records_inserted'],
            'records_error' => $stats['records_error'],
            'time' => $stats['processing_time']
        ]);

        return $stats;
    }

    /**
     * Override isFileAlreadyProcessed from the FileMetadataTrait to respect force processing
     *
     * @param string $filename Nombre del archivo
     * @return bool True si el archivo ya fue procesado, false de lo contrario
     */
    protected function isFileAlreadyProcessed(string $filename): bool
    {
        // If force processing is enabled, always return false (process all files)
        if ($this->forceProcessing) {
            return false;
        }

        // Otherwise use the standard implementation from the trait
        $schema = $this->config['schema'] ?? 'public';
        $table = $this->config['metadata_table'] ?? 'metadata_files';

        $sql = "SELECT COUNT(*) FROM {$schema}.{$table} 
                WHERE filename = :filename AND status = 'success'";

        try {
            $count = $this->connection->fetchOne($sql, ['filename' => $filename]);
            return (int)$count > 0;
        } catch (Exception $e) {
            $this->logger->error('Error verificando estado de procesamiento', [
                'file' => $filename,
                'error' => $e->getMessage()
            ]);
            // En caso de error, asumimos que no está procesado para intentar de nuevo
            return false;
        }
    }

    /**
     * Process files for a specific date
     *
     * @param string $date Date in YYYYMMDD format
     * @return array Processing statistics
     */
    public function processFilesForDate(string $date): array
    {
        $startTime = microtime(true);

        $this->logger->info('Processing files for specific date', [
            'type' => $this->getProcessorType(),
            'date' => $date
        ]);

        // Verify/create partitions
        $this->ensurePartitionsExist();

        // Initialize statistics
        $stats = [
            'files_processed' => 0,
            'files_error' => 0,
            'records_total' => 0,
            'records_inserted' => 0,
            'records_error' => 0,
            'processing_time' => 0
        ];

        // Get files for specific date
        $files = $this->scanForPendingFiles(1, $date);

        $this->logger->info('Found files for date', [
            'date' => $date,
            'count' => count($files)
        ]);

        // Process each file
        foreach ($files as $filePath) {
            try {
                $fileStats = $this->processFile($filePath);

                // Update global statistics
                $stats['files_processed']++;
                $stats['records_total'] += $fileStats['records_total'];
                $stats['records_inserted'] += $fileStats['records_inserted'];
                $stats['records_error'] += $fileStats['records_error'] ?? 0;

            } catch (Exception $e) {
                $stats['files_error']++;
                $this->logger->error('Error processing file', [
                    'file' => basename($filePath),
                    'error' => $e->getMessage()
                ]);
            }
        }

        $stats['processing_time'] = round(microtime(true) - $startTime, 2);

        $this->logger->info('Date processing completed', [
            'date' => $date,
            'files_processed' => $stats['files_processed'],
            'records_total' => $stats['records_total'],
            'time' => $stats['processing_time']
        ]);

        return $stats;
    }

    /**
     * Obtiene el patrón de expresión regular para filtrar archivos
     *
     * @return string Patrón regex
     */
    protected function getFilePattern(): string
    {
        return $this->config['file_pattern'] ?? '/^\d{8}_OSS_Huawei\.csv$/';
    }

    /**
     * Obtiene el sufijo de directorio para construcción de rutas basadas en fecha
     *
     * @return string Sufijo del directorio
     */
    protected function getDirectorySuffix(): string
    {
        return '_OSS_Huawei';
    }
}