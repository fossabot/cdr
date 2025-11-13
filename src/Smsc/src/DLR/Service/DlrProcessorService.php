<?php

namespace Smsc\DLR\Service;

use Doctrine\DBAL\Connection;
use Exception;
use Huawei\Traits\CsvProcessorTrait;
use Huawei\Traits\DirectoryScannerTrait;
use Huawei\Traits\FileMetadataTrait;
use Huawei\Traits\FileProcessorTrait;
use Psr\Log\LoggerInterface;
use RuntimeException;

class DlrProcessorService
{
    use FileMetadataTrait, DirectoryScannerTrait {
        DirectoryScannerTrait::isFileAlreadyProcessed as isFileAlreadyProcessedByScanner;
        FileMetadataTrait::isFileAlreadyProcessed insteadof DirectoryScannerTrait;
    }
    use CsvProcessorTrait;
    use FileProcessorTrait;

    private bool $forceProcessing = false;

    public function __construct(
        private readonly Connection $connection,
        private array               $config,
        private readonly LoggerInterface $logger
    ) {
        if (empty($this->config['source_directory'])) {
            throw new RuntimeException('No se ha proporcionado configuración para el directorio fuente');
        }

        $this->config['metadata_table'] = $this->config['metadata_table'] ?? 'dlr_files_metadata';
    }

    public function setForceProcessing(bool $force): void
    {
        $this->forceProcessing = $force;

        $this->logger->info('Modo de procesamiento forzado establecido', [
            'type' => $this->getProcessorType(),
            'force' => $force
        ]);
    }

    /**
     * @throws Exception
     */
    public function processFile(string $filePath): array
    {
        $startTime = microtime(true);
        $filename = basename($filePath);

        $this->logger->info('Procesando archivo DLR', [
            'type' => $this->getProcessorType(),
            'file' => $filename
        ]);

        $stats = [
            'records_total' => 0,
            'records_inserted' => 0,
            'records_updated' => 0,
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

        // Extraer fecha del nombre del archivo: dlr-202506111045.csv o dlr-updates-202506111045.csv
        // Opción 1: Extraer fecha del final (más robusto)
        if (preg_match('/-(\d{12})\.csv$/', $filename, $matches)) {
            $fileDate = substr($matches[1], 0, 8); // Tomar solo YYYYMMDD de los 12 dígitos
        } else {
            $fileDate = date('Ymd');
        }

        $fileSize = filesize($filePath);
        $metadataId = $this->registerFileMetadata($filename, $fileDate, $fileSize);

        try {
            $stats = $this->processDlrCsvFile($filePath, $metadataId);

            $this->moveFileToProcessed($filePath);

            $processingTime = microtime(true) - $startTime;
            $this->updateFileMetadata(
                $metadataId,
                'success',
                $stats['records_total'],
                $stats['records_inserted'] + $stats['records_updated'],
                $stats['records_error'],
                $processingTime
            );

        } catch (Exception $e) {
            $isPartitionError = str_contains($e->getMessage(), 'partition');

            $this->logger->error('Error procesando archivo DLR', [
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
                $stats['records_inserted'] + $stats['records_updated'],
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

        $this->logger->info('Archivo DLR procesado exitosamente', [
            'type' => $this->getProcessorType(),
            'file' => $filename,
            'records_total' => $stats['records_total'],
            'records_inserted' => $stats['records_inserted'],
            'records_updated' => $stats['records_updated'],
            'records_error' => $stats['records_error'],
            'time' => $stats['processing_time']
        ]);

        return $stats;
    }

    protected function processDlrCsvFile(string $filePath, int $metadataId): array
    {
        $stats = [
            'records_total' => 0,
            'records_inserted' => 0,
            'records_updated' => 0,
            'records_error' => 0
        ];
        $filename = basename($filePath);

        $this->logger->info('Procesando archivo CSV de DLR', ['file' => $filename]);

        $table = $this->buildTableName();
        $isUpdateFile = preg_match('/^dlr.*updates?.*-\d{12}\.csv$/', $filename);
        $handle = $this->openAndValidateCsv($filePath);

        try {
            $headers = $this->readAndValidateHeaders($handle, $filePath, $isUpdateFile);
            $allRows = $this->loadCsvData($handle, $headers, $stats, $filename);
            $uniqueRows = $this->deduplicateRows($allRows, $filename);

            if ($isUpdateFile) {
                $this->processUpdateBatchesWithTransactions($uniqueRows, $table, $stats);
            } else {
                $this->processInsertBatchesWithTransactions($uniqueRows, $table, $stats);
            }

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
        $tableName = $this->config['table'] ?? 'dlr_results';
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

    private function readAndValidateHeaders($handle, string $filePath, bool $isUpdateFile): array
    {
        // Leer primera línea para determinar si son headers o datos
        $firstLine = fgetcsv($handle);
        if ($firstLine === false) {
            fclose($handle);
            throw new RuntimeException("Error leyendo el archivo CSV: $filePath");
        }

        // Convertir a minúsculas para comparación
        $firstLineLower = array_map('strtolower', $firstLine);

        // Determinar si la primera línea contiene headers o datos
        $hasHeaders = false;
        if ($isUpdateFile) {
            // Para updates, verificar si contiene "unique_id" y "status_id"
            $hasHeaders = in_array('unique_id', $firstLineLower) && in_array('status_id', $firstLineLower);
        } else {
            // Para inserts, verificar si contiene las columnas esperadas
            $expectedColumns = ['origin', 'destination', 'status_id', 'system_id', 'unique_id'];
            $hasHeaders = count(array_intersect($expectedColumns, $firstLineLower)) >= 3;
        }

        if ($hasHeaders) {
            // La primera línea son headers, usarlos
            $headers = $firstLineLower;
        } else {
            // La primera línea son datos, crear headers por defecto y rebobinar
            rewind($handle);
            if ($isUpdateFile) {
                $headers = ['unique_id', 'status_id', 'timestamp'];
            } else {
                $headers = ['origin', 'destination', 'status_id', 'system_id', 'unique_id', 'ope_dest'];
            }
        }

        // Validar que tenemos las columnas requeridas
        if ($isUpdateFile) {
            $requiredColumns = ['unique_id', 'status_id'];
        } else {
            $requiredColumns = ['origin', 'destination', 'status_id', 'system_id', 'unique_id'];
        }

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
            $allRows[] = $row;
        }
        $this->fixDuplicateUniqueIds($allRows, $filename);
        return $allRows;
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
    private function processInsertBatchesWithTransactions(array $uniqueRows, string $table, array &$stats): void
    {
        $batchSize = $this->config['batch_size'] ?? 500;
        $chunks = array_chunk($uniqueRows, $batchSize);

        foreach ($chunks as $batchIndex => $batch) {
            // ✅ CAMBIO 1: Una transacción por todo el batch
            $this->connection->beginTransaction();
            $batchInserted = 0;

            try {
                // ✅ CAMBIO 2: Procesar cada registro individualmente DENTRO de la transacción
                foreach ($batch as $row) {
                    try {
                        $sql = "INSERT INTO $table (origin, destination, status_id, system_id, unique_id, ope_dest, dlr_timestamp) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";

                        $this->connection->executeStatement($sql, [
                            $row['origin'] ?? '',
                            $row['destination'] ?? '',
                            $row['status_id'] ?? '0',
                            $row['system_id'] ?? 'dlr_system',
                            $row['unique_id'] ?? '',
                            $row['ope_dest'] ?? null,
                            $row['timestamp'] ?? null
                        ]);

                        $batchInserted++;

                    } catch (Exception $e) {
                        // ✅ Solo loggear el error individual, NO romper la transacción
                        $this->logger->error('Error insertando registro DLR individual', [
                            'unique_id' => $row['unique_id'] ?? 'unknown',
                            'error' => $e->getMessage()
                        ]);
                    }
                }

                // ✅ CAMBIO 3: Commit solo UNA VEZ al final
                $this->connection->commit();

                $stats['records_inserted'] += $batchInserted;
                $stats['records_error'] += (count($batch) - $batchInserted);

                $this->logger->info("Batch " . ($batchIndex + 1) . " procesado: $batchInserted insertados de " . count($batch));

            } catch (Exception $e) {
                // ✅ Solo rollback si hay error FATAL
                $this->connection->rollBack();
                $stats['records_error'] += count($batch);
                $this->logger->error('Error FATAL en batch', ['error' => $e->getMessage()]);
            }
        }
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     */
    private function processUpdateBatchesWithTransactions(array $uniqueRows, string $table, array &$stats): void
    {
        $batchSize = $this->config['batch_size'] ?? 500;
        $chunks = array_chunk($uniqueRows, $batchSize);

        foreach ($chunks as $batch) {
            $this->connection->beginTransaction();
            try {
                $updatedCount = $this->updateDlrBatch($batch, $table);
                $this->connection->commit();

                $stats['records_updated'] += $updatedCount;
                $stats['records_error'] += (count($batch) - $updatedCount);
            } catch (Exception $e) {
                $this->connection->rollBack();
                $stats['records_error'] += count($batch);
                $this->logger->error('Error en lote de actualización DLR', ['error' => $e->getMessage()]);
            }
        }
    }

    protected function insertDlrBatch(array $batch, string $table): int
    {
        if (empty($batch)) {
            return 0;
        }

        $insertedCount = 0;

        foreach ($batch as $row) {
            try {
                $sql = "INSERT INTO $table (origin, destination, status_id, system_id, unique_id, ope_dest, dlr_timestamp) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";

                $this->connection->executeStatement($sql, [
                    $row['origin'] ?? '',
                    $row['destination'] ?? '',
                    $row['status_id'] ?? '0',
                    $row['system_id'] ?? 'dlr_system',
                    $row['unique_id'] ?? '',
                    $row['ope_dest'] ?? null,
                    $row['timestamp'] ?? null
                ]);

                $insertedCount++;

            } catch (Exception |\Doctrine\DBAL\Exception $e) {
                $this->logger->error('Error insertando registro DLR', [
                    'unique_id' => $row['unique_id'] ?? 'unknown',
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $insertedCount;
    }

    protected function updateDlrBatch(array $batch, string $table): int
    {
        if (empty($batch)) {
            return 0;
        }

        $updatedCount = 0;

        foreach ($batch as $row) {
            try {
                $sql = "UPDATE $table 
                        SET status_id = ?, updated_at = now() 
                        WHERE unique_id = ?";

                $affectedRows = $this->connection->executeStatement($sql, [
                    $row['status_id'] ?? '0',
                    $row['unique_id'] ?? ''
                ]);

                if ($affectedRows > 0) {
                    $updatedCount++;
                } else {
                    $this->logger->warning('No se encontró registro para actualizar', [
                        'unique_id' => $row['unique_id'] ?? 'unknown'
                    ]);
                }

            } catch (Exception |\Doctrine\DBAL\Exception $e) {
                $this->logger->error('Error actualizando registro DLR', [
                    'unique_id' => $row['unique_id'] ?? 'unknown',
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $updatedCount;
    }

    protected function getProcessorType(): string
    {
        return 'dlr';
    }

    protected function getFilePattern(): string
    {
        return $this->config['file_pattern'] ?? '/^dlr(-updates)?-\d{12}\.csv$/';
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

    public function scanAndProcessPendingFiles(int $scanDays = 7): array
    {
        $startTime = microtime(true);

        $this->logger->info('Escaneando archivos DLR pendientes', [
            'type' => $this->getProcessorType(),
            'scan_days' => $scanDays
        ]);

        $stats = [
            'files_processed' => 0,
            'files_skipped' => 0,
            'files_error' => 0,
            'records_total' => 0,
            'records_inserted' => 0,
            'records_updated' => 0,
            'records_error' => 0,
            'processing_time' => 0
        ];

        $pendingFiles = $this->scanForPendingFiles($scanDays);

        if (empty($pendingFiles)) {
            $this->logger->info('No se encontraron archivos DLR pendientes para procesar', [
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
                $stats['records_updated'] += $fileStats['records_updated'];
                $stats['records_error'] += $fileStats['records_error'];

            } catch (Exception $e) {
                $stats['files_error']++;
                $this->logger->error('Error procesando archivo DLR durante escaneo', [
                    'type' => $this->getProcessorType(),
                    'file' => basename($file),
                    'error' => $e->getMessage()
                ]);
            }
        }

        $stats['processing_time'] = round(microtime(true) - $startTime, 2);

        $this->logger->info('Completado escaneo y procesamiento de archivos DLR pendientes', [
            'type' => $this->getProcessorType(),
            'scan_days' => $scanDays,
            'files_processed' => $stats['files_processed'],
            'files_error' => $stats['files_error'],
            'records_total' => $stats['records_total'],
            'records_inserted' => $stats['records_inserted'],
            'records_updated' => $stats['records_updated'],
            'time' => $stats['processing_time']
        ]);

        return $stats;
    }

    public function processFilesForDate(string $date): array
    {
        $startTime = microtime(true);

        $this->logger->info('Procesando archivos DLR para fecha específica', [
            'type' => $this->getProcessorType(),
            'date' => $date
        ]);

        $stats = [
            'files_processed' => 0,
            'files_skipped' => 0,
            'files_error' => 0,
            'records_total' => 0,
            'records_inserted' => 0,
            'records_updated' => 0,
            'records_error' => 0,
            'processing_time' => 0
        ];

        $pendingFiles = $this->scanForPendingFiles(1, $date);

        if (empty($pendingFiles)) {
            $this->logger->info('No se encontraron archivos DLR para la fecha especificada', [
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
                $stats['records_updated'] += $fileStats['records_updated'];
                $stats['records_error'] += $fileStats['records_error'];

            } catch (Exception $e) {
                $stats['files_error']++;
                $this->logger->error('Error procesando archivo DLR para fecha específica', [
                    'type' => $this->getProcessorType(),
                    'date' => $date,
                    'file' => basename($file),
                    'error' => $e->getMessage()
                ]);
            }
        }

        $stats['processing_time'] = round(microtime(true) - $startTime, 2);

        $this->logger->info('Completado procesamiento de archivos DLR para fecha', [
            'type' => $this->getProcessorType(),
            'date' => $date,
            'files_processed' => $stats['files_processed'],
            'files_error' => $stats['files_error'],
            'records_total' => $stats['records_total'],
            'records_inserted' => $stats['records_inserted'],
            'records_updated' => $stats['records_updated'],
            'time' => $stats['processing_time']
        ]);

        return $stats;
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


    /**
     * Fix para unique_id duplicados generados por bug en esme.sh
     * Detecta y corrige unique_id con formato inválido %3N usando el timestamp del registro
     */
    private function fixDuplicateUniqueIds(array &$rows, string $filename): void
    {
        $duplicatePattern = '/\d+3N$/'; // Detecta IDs que terminan en "3N"
        $hasDuplicates = false;
        $counter = 0;

        foreach ($rows as &$row) {
            if (isset($row['unique_id']) && preg_match($duplicatePattern, $row['unique_id'])) {
                $hasDuplicates = true;

                // Usar el timestamp del registro
                $recordTimestamp = $this->extractTimestampFromRecord($row);

                // Generar nuevo unique_id único usando timestamp real + counter para unicidad
                $origin = $row['origin'] ?? '';
                $destination = $row['destination'] ?? '';
                $timestamp = $recordTimestamp . sprintf('%03d', $counter++);

                $oldUniqueId = $row['unique_id'];
                $row['unique_id'] = $origin . $destination . $timestamp;

                $this->logger->info('Corrigiendo unique_id duplicado', [
                    'file' => $filename,
                    'old_unique_id' => $oldUniqueId,
                    'new_unique_id' => $row['unique_id'],
                    'origin' => $origin,
                    'destination' => $destination,
                    'record_timestamp' => $row['timestamp'] ?? 'N/A'
                ]);
            }
        }

        if ($hasDuplicates) {
            $this->logger->warning('Archivo contenía unique_id duplicados que fueron corregidos', [
                'file' => $filename,
                'total_corrected' => $counter
            ]);
        }
    }

    /**
     * Extrae timestamp en formato microsegundos del registro
     */
    private function extractTimestampFromRecord(array $row): string
    {
        $timestamp = $row['timestamp'] ?? '';

        if (empty($timestamp)) {
            // Fallback: usar timestamp actual
            return (string)(time() * 1000000);
        }

        // Convertir "2025-06-20 17:00:01" a microsegundos
        try {
            $dateTime = new \DateTime($timestamp);
            // Usar timestamp + microsegundos simulados basados en segundos
            $seconds = $dateTime->getTimestamp();
            $micropart = (int)$dateTime->format('s') * 10000; // Usar segundos para generar "microsegundos"
            return $seconds . sprintf('%06d', $micropart);
        } catch (\Exception $e) {
            // Fallback: usar timestamp actual
            return (string)(time() * 1000000);
        }
    }




}