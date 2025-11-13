<?php

namespace Huawei\Service;

use Core\Service\ArchiveExtractorService;
use Doctrine\DBAL\Connection;
use Exception;
use Huawei\Traits\CsvProcessorTrait;
use Huawei\Traits\DirectoryScannerTrait;
use Huawei\Traits\FileMetadataTrait;
use Huawei\Traits\FileProcessorTrait;
use Psr\Log\LoggerInterface;
use RuntimeException;

class McpttProcessorService
{
    use FileMetadataTrait, DirectoryScannerTrait {
        DirectoryScannerTrait::isFileAlreadyProcessed as isFileAlreadyProcessedByScanner;
        FileMetadataTrait::isFileAlreadyProcessed insteadof DirectoryScannerTrait;
    }
    use CsvProcessorTrait;
    use FileProcessorTrait;

    private bool $forceProcessing = false;

    public function __construct(
        private Connection              $connection,
        private array                   $config,
        private LoggerInterface         $logger,
        private ArchiveExtractorService $archiveExtractor
    )
    {
        $this->connection = $connection;

        // Asegurar que la configuración incluya la tabla de metadatos
        $this->config['metadata_table'] = $this->config['metadata_table'] ?? 'mcptt_files_metadata';

        if (empty($this->config['source_directory'])) {
            throw new RuntimeException('No source directory configuration provided');
        }
    }

    /**
     * Establece si se debe forzar el procesamiento de archivos ya procesados
     *
     * @param bool $force Flag para forzar el procesamiento
     * @return void
     */
    public function setForceProcessing(bool $force): void
    {
        $this->forceProcessing = $force;

        $this->logger->info('Force processing mode set', [
            'type' => $this->getProcessorType(),
            'force' => $force
        ]);
    }

    /**
     * Process a single MCPtt CDR archive file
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

        // Check if file was already processed - respect forceProcessing setting
        if (!$this->forceProcessing && $this->isFileAlreadyProcessed($filename)) {
            $this->logger->info('File already processed, skipping', [
                'type' => $this->getProcessorType(),
                'file' => $filename
            ]);
            return $stats;
        }

        // Extract date from parent directory (e.g., 20241009_CDR_eAPP)
        $parentDir = basename(dirname($filePath));
        preg_match('/^(\d{8})_CDR_eAPP$/', $parentDir, $matches);
        $fileDate = $matches[1] ?? date('Ymd');

        // Calculate file size
        $fileSize = filesize($filePath);

        // Register file metadata
        $metadataId = $this->registerFileMetadata($filename, $fileDate, $fileSize);

        try {
            // Extract the 7z archive
            $extractOptions = [
                'file_patterns' => [$this->config['csv_pattern'] ?? '/^CDR_0_.*\.csv$/']
            ];

            $extractDir = $this->archiveExtractor->extract($filePath, $extractOptions);

            // Process each extracted CSV file
            $csvFiles = glob($extractDir . DIRECTORY_SEPARATOR . '*.csv');

            if (empty($csvFiles)) {
                throw new RuntimeException("No CSV files found in archive: $filename");
            }

            // Define field mapping for CSV processor - MODIFICADO: ajustado para coincidir con el CSV real
            $fieldMap = $this->config['field_map'] ?? [
                'SESSIONID' => 'sessionid',
                'STARTTIME' => 'starttime',
                'ENDTIME' => 'endtime',
                'CALLER' => 'caller',
                'CALLEE' => 'callee',
                'SVCTYPE' => 'svctype',
                'RESULT' => 'result',
                'CAUSE' => 'cause',
                'CALLINGMSISDN' => 'callingmsisdn',
                'CALLEDMSISDN' => 'calledmsisdn',
                'CALLER_CELLID' => 'caller_cellid',
                'CALLEE_CELLID' => 'callee_cellid',
                'SUBTYPE' => 'subtype',
                'CALLERROAM' => 'callerroam',
                'CALLEEROAM' => 'calleeroam',
                'JOINTYPE' => 'jointype',
                'ENCRYPTTYPE' => 'encrypttype'
            ];
            foreach ($csvFiles as $csvFile) {
                try {
                    // Usar nuestro método personalizado en lugar del trait
                    $csvStats = $this->processMcpttCsvFile($csvFile, $fieldMap, $metadataId);

                    // Update file statistics
                    $stats['records_total'] += $csvStats['records_total'];
                    $stats['records_inserted'] += $csvStats['records_inserted'];
                    $stats['records_error'] += $csvStats['records_error'];
                } catch (Exception $e) {
                    $this->logger->error('Error processing CSV file', [
                        'type' => $this->getProcessorType(),
                        'csv' => basename($csvFile),
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                    // Continue with next CSV
                }
            }

            // Clean up temporary directory
            $this->archiveExtractor->cleanupTempDirectory($extractDir);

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
            // Detect if it's a partition error
            $isPartitionError = strpos($e->getMessage(), 'partition') !== false;

            // Log the error
            $this->logger->error('Error processing file', [
                'type' => $this->getProcessorType(),
                'file' => $filename,
                'is_partition_error' => $isPartitionError,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Update metadata with error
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

            // Only move to error directory if it's not a partition error
            if (!$isPartitionError) {
                $this->moveFileToError($filePath);
            } else {
                $this->logger->info('File not moved due to partition error', [
                    'type' => $this->getProcessorType(),
                    'file' => $filename
                ]);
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
     * Procesa un archivo CSV utilizando un mapeo de campos personalizado
     *
     * @param string $file Ruta al archivo CSV
     * @param array $fieldMap Mapeo de campos CSV a columnas de base de datos
     * @param int $metadataId ID del registro de metadatos
     * @return array Estadísticas de procesamiento
     */


    private function processMcpttCsvFile(string $file, array $fieldMap, int $metadataId): array
    {
        $stats = [
            'records_total' => 0,
            'records_inserted' => 0,
            'records_error' => 0
        ];

        $this->logger->info('Procesando archivo CSV', [
            'file' => basename($file)
        ]);

        // Tabla destino
        $table = $this->config['schema'] . '.mcptt_calls';

        // Abre el archivo CSV
        $handle = fopen($file, 'r');
        if ($handle === false) {
            throw new RuntimeException("No se pudo abrir el archivo: $file");
        }

        // Leer encabezados
        $headers = fgetcsv($handle);
        if ($headers === false) {
            fclose($handle);
            throw new RuntimeException("Error leyendo encabezados del CSV: $file");
        }

        // Iniciar transacción
        $this->connection->beginTransaction();

        try {
            // Procesar cada fila
            $rowNum = 0;
            while (($data = fgetcsv($handle)) !== false) {
                $rowNum++;
                $stats['records_total']++;

                // Mapear valores de CSV a columnas de base de datos
                $row = [];
                foreach ($fieldMap as $csvField => $dbField) {
                    $index = array_search($csvField, $headers);
                    if ($index !== false && isset($data[$index])) {
                        $row[$dbField] = $data[$index];
                    } else {
                        $row[$dbField] = null;
                    }
                }

                // Asegurar campos NOT NULL
                if (empty($row['sessionid'])) {
                    $row['sessionid'] = 'unknown-' . uniqid();
                }

                if (empty($row['svctype'])) {
                    $row['svctype'] = 'unknown';
                }

                if (empty($row['caller'])) {
                    $row['caller'] = 'unknown';
                }

                // Procesar fechas
                $startTime = !empty($row['starttime']) ? $row['starttime'] : date('Y-m-d H:i:s');
                $endTime = !empty($row['endtime']) ? $row['endtime'] : date('Y-m-d H:i:s', strtotime($startTime . ' +1 minute'));

                // Convertir a formato PostgreSQL con zona horaria
                $startDateTime = new \DateTime($startTime);
                $endDateTime = new \DateTime($endTime);

                // Si las fechas son iguales, agregar un segundo
                if ($startDateTime == $endDateTime) {
                    $endDateTime->modify('+1 second');
                }

                $row['starttime'] = $startDateTime->format('Y-m-d H:i:s') . '-05'; // Zona horaria
                $row['endtime'] = $endDateTime->format('Y-m-d H:i:s') . '-05';     // Zona horaria

                // Ya no necesitamos calcular la duración, ahora es una columna calculada automáticamente

                // Añadir ID de metadatos
                $row['file_id'] = $metadataId;

                try {
                    // Preparar consulta INSERT
                    $fields = array_keys($row);
                    $placeholders = array_fill(0, count($fields), '?');

                    $sql = sprintf(
                        'INSERT INTO %s (%s) VALUES (%s) ON CONFLICT (sessionid, starttime) DO NOTHING',
                        $table,
                        implode(', ', $fields),
                        implode(', ', $placeholders)
                    );

                    // Ejecutar consulta
                    $this->connection->executeStatement($sql, array_values($row));
                    $stats['records_inserted']++;

                } catch (Exception $e) {
                    $stats['records_error']++;
                    $this->logger->error('Error insertando lote', [
                        'count' => $rowNum,
                        'table' => $table,
                        'error' => $e->getMessage()
                    ]);

                    $this->logger->warning('Error procesando fila', [
                        'file' => basename($file),
                        'row' => $rowNum,
                        'error' => $e->getMessage()
                    ]);

                    // Continuar con la siguiente fila
                }
            }

            // Commit transacción
            $this->connection->commit();

        } catch (Exception $e) {
            // Rollback en caso de error
            $this->connection->rollBack();
            throw $e;
        } finally {
            // Cerrar archivo
            fclose($handle);
        }

        return $stats;
    }


    /**
     * Procesa todos los archivos para una fecha específica
     *
     * @param string $date Fecha en formato YYYYMMDD
     * @return array Estadísticas consolidadas de procesamiento
     */
    public function processFilesForDate(string $date): array
    {
        $startTime = microtime(true);

        $this->logger->info('Processing files for date', [
            'type' => $this->getProcessorType(),
            'date' => $date
        ]);

        // Estadísticas consolidadas
        $stats = [
            'files_processed' => 0,
            'files_skipped' => 0,
            'files_error' => 0,
            'records_total' => 0,
            'records_inserted' => 0,
            'records_error' => 0,
            'processing_time' => 0
        ];

        // Construir el directorio específico de la fecha
        $dateDir = $this->getSourceDirectory() . DIRECTORY_SEPARATOR . $date . $this->getDirectorySuffix();

        if (!is_dir($dateDir)) {
            $this->logger->warning('Directory for date not found', [
                'type' => $this->getProcessorType(),
                'date' => $date,
                'directory' => $dateDir
            ]);

            return $stats;
        }

        // Buscar archivos que coincidan con el patrón
        $files = glob($dateDir . DIRECTORY_SEPARATOR . '*');
        $files = array_filter($files, function ($file) {
            return is_file($file) && preg_match($this->getFilePattern(), basename($file));
        });

        if (empty($files)) {
            $this->logger->info('No files found for date', [
                'type' => $this->getProcessorType(),
                'date' => $date
            ]);

            return $stats;
        }

        // Procesar cada archivo
        foreach ($files as $file) {
            try {
                $fileStats = $this->processFile($file);

                // Actualizar estadísticas consolidadas
                $stats['files_processed']++;
                $stats['records_total'] += $fileStats['records_total'];
                $stats['records_inserted'] += $fileStats['records_inserted'];
                $stats['records_error'] += $fileStats['records_error'];

            } catch (Exception $e) {
                $stats['files_error']++;
                $this->logger->error('Error processing file for date', [
                    'type' => $this->getProcessorType(),
                    'date' => $date,
                    'file' => basename($file),
                    'error' => $e->getMessage()
                ]);
            }
        }

        $stats['processing_time'] = round(microtime(true) - $startTime, 2);

        $this->logger->info('Completed processing files for date', [
            'type' => $this->getProcessorType(),
            'date' => $date,
            'files_processed' => $stats['files_processed'],
            'files_error' => $stats['files_error'],
            'records_total' => $stats['records_total'],
            'time' => $stats['processing_time']
        ]);

        return $stats;
    }

    /**
     * Escanea y procesa archivos pendientes dentro del rango de días especificado
     *
     * @param int $scanDays Número de días atrás para escanear
     * @return array Estadísticas consolidadas de procesamiento
     */
    public function scanAndProcessPendingFiles(int $scanDays = 7): array
    {
        $startTime = microtime(true);

        $this->logger->info('Scanning for pending files', [
            'type' => $this->getProcessorType(),
            'scan_days' => $scanDays
        ]);

        // Estadísticas consolidadas
        $stats = [
            'files_processed' => 0,
            'files_skipped' => 0,
            'files_error' => 0,
            'records_total' => 0,
            'records_inserted' => 0,
            'records_error' => 0,
            'processing_time' => 0
        ];

        // Generar un array de fechas para escanear (desde hoy hacia atrás)
        $dates = [];
        for ($i = 0; $i < $scanDays; $i++) {
            $dates[] = date('Ymd', strtotime("-$i days"));
        }

        // Procesar cada fecha
        foreach ($dates as $date) {
            try {
                $dateStats = $this->processFilesForDate($date);

                // Actualizar estadísticas consolidadas
                $stats['files_processed'] += $dateStats['files_processed'];
                $stats['files_skipped'] += $dateStats['files_skipped'] ?? 0;
                $stats['files_error'] += $dateStats['files_error'] ?? 0;
                $stats['records_total'] += $dateStats['records_total'];
                $stats['records_inserted'] += $dateStats['records_inserted'];
                $stats['records_error'] += $dateStats['records_error'];

            } catch (Exception $e) {
                $this->logger->error('Error processing date during scan', [
                    'type' => $this->getProcessorType(),
                    'date' => $date,
                    'error' => $e->getMessage()
                ]);
            }
        }

        $stats['processing_time'] = round(microtime(true) - $startTime, 2);

        $this->logger->info('Completed scanning and processing pending files', [
            'type' => $this->getProcessorType(),
            'scan_days' => $scanDays,
            'files_processed' => $stats['files_processed'],
            'files_error' => $stats['files_error'] ?? 0,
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
        return 'mcptt';
    }

    /**
     * Obtiene el patrón de expresión regular para filtrar archivos
     *
     * @return string Patrón regex
     */
    protected function getFilePattern(): string
    {
        return $this->config['archive_pattern'] ?? '/^CDR_0_.*\.csv\.7z$/';
    }

    /**
     * Obtiene el sufijo de directorio para construcción de rutas basadas en fecha
     *
     * @return string Sufijo del directorio
     */
    protected function getDirectorySuffix(): string
    {
        return $this->config['directory_suffix'] ?? '_CDR_eAPP';
    }

    /**
     * Obtiene la ruta del directorio fuente
     *
     * @return string Ruta del directorio
     */
    protected function getSourceDirectory(): string
    {
        return $this->config['source_directory'] ?? '';
    }

    /**
     * Obtiene la ruta del directorio de procesados
     *
     * @return string Ruta del directorio
     */
    protected function getProcessedDirectory(): string
    {
        return $this->config['processed_directory'] ?? '';
    }

    /**
     * Obtiene la ruta del directorio de errores
     *
     * @return string Ruta del directorio
     */
    protected function getErrorDirectory(): string
    {
        return $this->config['error_directory'] ?? '';
    }
}