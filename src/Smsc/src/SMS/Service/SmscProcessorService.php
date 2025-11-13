<?php

namespace Smsc\SMS\Service;

use Doctrine\DBAL\Connection;
use Exception;
use Huawei\Traits\CsvProcessorTrait;
use Huawei\Traits\DirectoryScannerTrait;
use Huawei\Traits\FileMetadataTrait;
use Huawei\Traits\FileProcessorTrait;
use Psr\Log\LoggerInterface;
use RuntimeException;

class SmscProcessorService
{
    use FileMetadataTrait, DirectoryScannerTrait {
        DirectoryScannerTrait::isFileAlreadyProcessed as isFileAlreadyProcessedByScanner;
        FileMetadataTrait::isFileAlreadyProcessed insteadof DirectoryScannerTrait;
    }
    use CsvProcessorTrait;
    use FileProcessorTrait;

    private bool $forceProcessing = false;

    public function __construct(
        private readonly Connection      $connection,
        private array                    $config,
        private readonly LoggerInterface $logger
    )
    {
        if (empty($this->config['source_directory'])) {
            throw new RuntimeException('No se ha proporcionado configuración para el directorio fuente');
        }

        $this->config['metadata_table'] = $this->config['metadata_table'] ?? 'smsc_files_metadata';
    }

    public function setForceProcessing(bool $force): void
    {
        $this->forceProcessing = $force;

        $this->logger->info('Modo de procesamiento forzado establecido', [
            'type' => $this->getProcessorType(),
            'force' => $force
        ]);
    }

    protected function getProcessorType(): string
    {
        return 'smsc';
    }

    public function scanAndProcessPendingFiles(int $scanDays = 7): array
    {
        $startTime = microtime(true);

        $this->logger->info('Escaneando archivos pendientes', [
            'type' => $this->getProcessorType(),
            'scan_days' => $scanDays
        ]);

        $stats = [
            'files_processed' => 0,
            'files_skipped' => 0,
            'files_error' => 0,
            'records_total' => 0,
            'records_inserted' => 0,
            'records_error' => 0,
            'processing_time' => 0
        ];

        $pendingFiles = $this->scanForPendingFiles($scanDays);

        if (empty($pendingFiles)) {
            $this->logger->info('No se encontraron archivos pendientes para procesar', [
                'type' => $this->getProcessorType()
            ]);
            return $stats;
        }

        foreach ($pendingFiles as $file) {
            try {
                $fileStats = $this->processFile($file);

                $stats['files_processed']++;
                $stats['records_total'] += $fileStats['records_total'];
                $stats['records_inserted'] += $fileStats['records_inserted'];
                $stats['records_error'] += $fileStats['records_error'];

            } catch (Exception $e) {
                $stats['files_error']++;
                $this->logger->error('Error procesando archivo durante escaneo', [
                    'type' => $this->getProcessorType(),
                    'file' => basename($file),
                    'error' => $e->getMessage()
                ]);
            }
        }

        $stats['processing_time'] = round(microtime(true) - $startTime, 2);

        $this->logger->info('Completado escaneo y procesamiento de archivos pendientes', [
            'type' => $this->getProcessorType(),
            'scan_days' => $scanDays,
            'files_processed' => $stats['files_processed'],
            'files_error' => $stats['files_error'],
            'records_total' => $stats['records_total'],
            'time' => $stats['processing_time']
        ]);

        return $stats;
    }

    /**
     * @throws Exception
     */
    public function processFile(string $filePath): array
    {
        $startTime = microtime(true);
        $filename = basename($filePath);

        $this->logger->info('Procesando archivo', [
            'type' => $this->getProcessorType(),
            'file' => $filename
        ]);

        $stats = [
            'records_total' => 0,
            'records_inserted' => 0,
            'records_error' => 0,
            'processing_time' => 0
        ];

        if (!$this->forceProcessing && $this->isFileAlreadyProcessed($filename)) {
            $this->logger->info('Archivo ya procesado, omitiendo', [
                'type' => $this->getProcessorType(),
                'file' => $filename
            ]);
            return $stats;
        }

        if (!preg_match($this->config['file_date_pattern'], $filename, $matches)) {
            $fileDate = date('Ymd');
        } else {
            $fileDate = $matches[1];
        }

        $fileSize = filesize($filePath);
        $metadataId = $this->registerFileMetadata($filename, $fileDate, $fileSize);

        try {
            $stats = $this->processSmscCsvFile($filePath, $metadataId);

            $this->moveFileToProcessed($filePath);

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
            $isPartitionError = str_contains($e->getMessage(), 'partition');

            $this->logger->error('Error procesando archivo', [
                'type' => $this->getProcessorType(),
                'file' => $filename,
                'is_partition_error' => $isPartitionError,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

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

            if (!$isPartitionError) {
                $this->moveFileToError($filePath);
            } else {
                $this->logger->info('Archivo no movido debido a error de partición', [
                    'type' => $this->getProcessorType(),
                    'file' => $filename
                ]);
            }

            throw $e;
        }

        $stats['processing_time'] = round(microtime(true) - $startTime, 2);

        $this->logger->info('Archivo procesado exitosamente', [
            'type' => $this->getProcessorType(),
            'file' => $filename,
            'records_total' => $stats['records_total'],
            'records_inserted' => $stats['records_inserted'],
            'records_error' => $stats['records_error'],
            'time' => $stats['processing_time']
        ]);

        return $stats;
    }

    protected function processSmscCsvFile(string $filePath, int $metadataId): array
    {
        $stats = ['records_total' => 0, 'records_inserted' => 0, 'records_error' => 0];
        $filename = basename($filePath);

        $this->logger->info('Procesando archivo CSV de SMSC', ['file' => $filename]);

        $table = $this->buildTableName();
        $handle = $this->openAndValidateCsv($filePath);

        try {
            $headers = $this->readAndValidateHeaders($handle, $filePath);
            $allRows = $this->loadCsvData($handle, $headers, $stats, $filename);
            $uniqueRows = $this->deduplicateRows($allRows, $filename);
            $this->processBatchesWithTransactions($uniqueRows, $table, $stats);

        } catch (Exception $e) {
            throw $e;
        } finally {
            fclose($handle);
        }

        return $stats;
    }

    private function buildTableName(): string
    {
        $schema = $this->config['schema'] ?? 'public';
        $tableName = $this->config['table'] ?? 'cdr_smsc';
        return "$schema.$tableName";
    }

    private function openAndValidateCsv(string $filePath)
    {
        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            throw new RuntimeException("No se pudo abrir el archivo: $filePath");
        }
        return $handle;
    }

    private function readAndValidateHeaders($handle, string $filePath): array
    {
        $headers = fgetcsv($handle);
        if ($headers === false) {
            fclose($handle);
            throw new RuntimeException("Error leyendo encabezados del CSV: $filePath");
        }

        $headers = array_map('strtolower', $headers);

        $requiredColumns = ['sms_type', 'date_time', 'origin', 'destination'];
        $missingColumns = array_diff($requiredColumns, $headers);

        if (!empty($missingColumns)) {
            fclose($handle);
            throw new RuntimeException("Columnas requeridas faltantes: " . implode(', ', $missingColumns));
        }

        return $headers;
    }

    private function loadCsvData($handle, array $headers, array &$stats, string $filename): array
    {
        $allRows = [];

        while (($data = fgetcsv($handle)) !== false) {
            $stats['records_total']++;
            $row = $this->safeCombineArrays($headers, $data);

            $row = $this->processDateField($row, $filename);
            $allRows[] = $row;
        }

        return $allRows;
    }

    private function safeCombineArrays(array $keys, array $values): array
    {
        $result = [];
        $keyCount = count($keys);

        for ($i = 0; $i < $keyCount; $i++) {
            $result[$keys[$i]] = $values[$i] ?? null;
        }

        return $result;
    }

    private function processDateField(array $row, string $filename): array
    {
        if (empty($row['date_time'])) {
            $row['date_time'] = date('Y-m-d H:i:s');
            return $row;
        }

        // Convertir 2025/06/10 01:56:02 -> 2025-06-10 01:56:02
        $row['date_time'] = str_replace('/', '-', trim($row['date_time']));

        return $row;
    }

    private function deduplicateRows(array $allRows, string $filename): array
    {
        $uniqueRows = array_unique($allRows, SORT_REGULAR);
        $duplicatesRemoved = count($allRows) - count($uniqueRows);

        if ($duplicatesRemoved > 0) {
            $this->logger->info("Eliminados $duplicatesRemoved registros duplicados", [
                'file' => $filename
            ]);
        }

        return $uniqueRows;
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     */
    private function processBatchesWithTransactions(array $uniqueRows, string $table, array &$stats): void
    {
        $batchSize = $this->config['batch_size'] ?? 500;
        $chunks = array_chunk($uniqueRows, $batchSize);

        foreach ($chunks as $batch) {
            $this->connection->beginTransaction();
            try {
                $insertedCount = $this->insertSmscBatch($batch, $table);
                $this->connection->commit();

                $stats['records_inserted'] += $insertedCount;
                $stats['records_error'] += (count($batch) - $insertedCount);
            } catch (Exception $e) {
                $this->connection->rollBack();
                $stats['records_error'] += count($batch);
                $this->logger->error('Error en lote', ['error' => $e->getMessage()]);
            }
        }
    }


    protected function insertSmscBatch(array $batch, string $table): int
    {
        if (empty($batch)) {
            $this->logger->warning('Batch vacío recibido');
            return 0;
        }

        $this->logger->info('Insertando batch', [
            'batch_size' => count($batch),
            'table' => $table
        ]);

        $csvToDbMapping = [
            'sms_type' => 'sms_type',
            'date_time' => 'date_time',
            'origin' => 'origin',
            'destination' => 'destination',
            'imsi' => 'imsi',
            'vlr' => 'vlr',
            'msc' => 'msc',
            'error_code' => 'error_code',
            'sender_msc' => 'sender_msc',
            'bearer' => 'bearer',
            'msg_ref' => 'msg_ref',
            'global_red' => 'global_red',
            'network' => 'network',
            'hash_row' => 'hash_row',
        ];

        $defaultValues = [
            'imsi' => '',
            'vlr' => '',
            'msc' => '',
            'error_code' => '0',
            'sender_msc' => '',
            'bearer' => '',
            'network' => 'unknown'
        ];

        $cleanedBatch = [];
        foreach ($batch as $row) {
            $cleanedRow = [];
            foreach ($csvToDbMapping as $csvField => $dbField) {
                if ($csvField === 'hash_row') continue;

                $value = $row[$csvField] ?? $defaultValues[$dbField] ?? '';
                if ($value === '' || $value === null) {
                    $value = $defaultValues[$dbField] ?? '';
                }
                $cleanedRow[$dbField] = $value;
            }

            // Generar hash MD5
            $hashBase = implode('|', [
                $cleanedRow['sms_type'],
                $cleanedRow['date_time'],
                $cleanedRow['origin'],
                $cleanedRow['destination'],
                $cleanedRow['imsi'],
                $cleanedRow['vlr'],
                $cleanedRow['msc'],
                $cleanedRow['error_code'],
                $cleanedRow['sender_msc'],
                $cleanedRow['bearer'],
                $cleanedRow['msg_ref'],
                $cleanedRow['global_red'],
                $cleanedRow['network'],
            ]);
            $cleanedRow['hash_row'] = md5($hashBase);

            $cleanedBatch[] = $cleanedRow;
        }

        $dbColumns = array_values($csvToDbMapping);
        $columnList = implode(', ', $dbColumns);
        $placeholderSet = '(' . implode(', ', array_fill(0, count($dbColumns), '?')) . ')';
        $allPlaceholders = implode(', ', array_fill(0, count($cleanedBatch), $placeholderSet));

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES %s ON CONFLICT (date_time, hash_row) DO NOTHING',
            $table,
            $columnList,
            $allPlaceholders
        );

        $allValues = [];
        foreach ($cleanedBatch as $row) {
            foreach ($dbColumns as $column) {
                $allValues[] = $row[$column];
            }
        }

        try {
            $affectedRows = $this->connection->executeStatement($sql, $allValues);

            $this->logger->info('Insert OK', [
                'inserted' => $affectedRows,
                'total' => count($cleanedBatch)
            ]);

            return $affectedRows;

        } catch (Exception|\Doctrine\DBAL\Exception $e) {
            $this->logger->error('Error en insert', [
                'error' => $e->getMessage(),
                'code' => $e->getCode(),
            ]);
            throw $e;
        }
    }


    public function processFilesForDate(string $date): array
    {
        $startTime = microtime(true);

        $this->logger->info('Procesando archivos para fecha específica', [
            'type' => $this->getProcessorType(),
            'date' => $date
        ]);

        $stats = [
            'files_processed' => 0,
            'files_skipped' => 0,
            'files_error' => 0,
            'records_total' => 0,
            'records_inserted' => 0,
            'records_error' => 0,
            'processing_time' => 0
        ];

        $pendingFiles = $this->scanForPendingFiles(1, $date);

        if (empty($pendingFiles)) {
            $this->logger->info('No se encontraron archivos para la fecha especificada', [
                'type' => $this->getProcessorType(),
                'date' => $date
            ]);
            return $stats;
        }

        foreach ($pendingFiles as $file) {
            try {
                $fileStats = $this->processFile($file);

                $stats['files_processed']++;
                $stats['records_total'] += $fileStats['records_total'];
                $stats['records_inserted'] += $fileStats['records_inserted'];
                $stats['records_error'] += $fileStats['records_error'];

            } catch (Exception $e) {
                $stats['files_error']++;
                $this->logger->error('Error procesando archivo para fecha específica', [
                    'type' => $this->getProcessorType(),
                    'date' => $date,
                    'file' => basename($file),
                    'error' => $e->getMessage()
                ]);
            }
        }

        $stats['processing_time'] = round(microtime(true) - $startTime, 2);

        $this->logger->info('Completado procesamiento de archivos para fecha', [
            'type' => $this->getProcessorType(),
            'date' => $date,
            'files_processed' => $stats['files_processed'],
            'files_error' => $stats['files_error'],
            'records_total' => $stats['records_total'],
            'time' => $stats['processing_time']
        ]);

        return $stats;
    }

    protected function getFilePattern(): string
    {
        return $this->config['file_pattern'] ?? '/^cdr_smsc_\d{12}\.csv$/';
    }

    protected function getDirectorySuffix(): string
    {
        return $this->config['directory_suffix'] ?? '';
    }

    protected function getSourceDirectory(): string
    {
        return $this->config['source_directory'] ?? '';
    }

    protected function getProcessedDirectory(): string
    {
        return $this->config['processed_directory'] ?? '';
    }

    protected function getErrorDirectory(): string
    {
        return $this->config['error_directory'] ?? '';
    }
}