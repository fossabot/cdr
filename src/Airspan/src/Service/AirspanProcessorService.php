<?php

namespace Airspan\Service;

use Core\Service\ArchiveExtractorService;
use Core\Traits\RecursiveZipExtractorTrait;
use Doctrine\DBAL\Connection;
use Exception;
use Huawei\Traits\CsvProcessorTrait;
use Huawei\Traits\DirectoryScannerTrait;
use Huawei\Traits\FileMetadataTrait;
use Huawei\Traits\FileProcessorTrait;
use Psr\Log\LoggerInterface;
use RuntimeException;

class AirspanProcessorService
{
    use FileMetadataTrait, DirectoryScannerTrait {
        DirectoryScannerTrait::isFileAlreadyProcessed as isFileAlreadyProcessedByScanner;
        FileMetadataTrait::isFileAlreadyProcessed insteadof DirectoryScannerTrait;
    }
    use CsvProcessorTrait;
    use FileProcessorTrait;
    use RecursiveZipExtractorTrait;

    private bool $forceProcessing = false;
    private array $rbStatsFieldTypes = [];
    private array $rbPerQciStatsFieldTypes = [];

    public function __construct(
        private Connection              $connection,
        private array                   $config,
        private LoggerInterface         $logger,
        private ArchiveExtractorService $archiveExtractor
    )
    {
        $this->connection = $connection;

        // Asegurar que la configuración incluya la tabla de metadatos
        $this->config['metadata_table'] = $this->config['metadata_table'] ?? 'metadata_files';

        if (empty($this->config['source_directory'])) {
            throw new RuntimeException('No source directory configuration provided');
        }

        // Inicializar clasificación de campos por tipo para rb_stats
        $this->rbStatsFieldTypes = $this->initRbStatsFieldTypes();

        // Inicializar clasificación de campos por tipo para rb_per_qci_stats
        $this->rbPerQciStatsFieldTypes = $this->initRbPerQciStatsFieldTypes();
    }

    /**
     * Clasificación de campos por tipo para rb_stats
     *
     * @return array Clasificación de campos por tipo
     */
    private function initRbStatsFieldTypes(): array
    {
        return [
            'numeric' => [
                'drbpdcpsdubiteratedlavgsum', 'drbpdcpsdubitrateulfavgsum', 'drbpdcpsdubiteratedlmax',
                'drbpdcpsdubitrateulmax', 'srbpdcpsdubiteratedlavg', 'srbpdcpsdubitrateuljavg',
                'drbpdcpsdudeldlsum', 'drbpdcpsdudroprtdlsum', 'drbpdcpsduairlossrtdlsum',
                'drbpdcpsdulossrtulsum', 'drbdlthcapacitysum', 'drbdlthcapacityavg',
                'drbmaxdlthcapacity', 'drbulthcapacitysum', 'drbulthcapacityavg',
                'drbmaxulthcapacity', 'drbdluethcapacitysum', 'drbmaxdluethcapacity',
                'drbdluethcapacityavg', 'drbuluethcapacitysum', 'drbmaxuluethcapacity',
                'drbuluethcapacityavg', 'uescheddlavg', 'ueschedulavg', 'drbpdcpsdubiteratedlmin',
                'rxgtpubytes', 'txgtpubytes', 'rbuethroughputdlmaxtraffic',
                'rbuethroughputdlmintraffic', 'rbuethroughputdlmeantraffic',
                'dlrlcbytestxtotal', 'dlrlcbytesretxtotal', 'dlrlcthroughputtotal',
                'ulrlcbytesrxtotal', 'ulrlcthroughputtotal'
            ],
            'integer' => [
                'granularityperiod', 'drbueactivedlsum', 'drbueactiveulsum',
                'drbdlnumofsec', 'drbulnumofsec', 'uescheddlnum', 'ueschedulnum',
                'uescheddltti', 'ueschedultti'
            ],
            'string' => [
                'bsname', 'softwareversion', 'cellnumber'
            ],
            'timestamp' => [
                'dateandtimestart', 'dateandtimeend', 'created_at'
            ]
        ];
    }

    /**
     * Clasificación de campos por tipo para rb_per_qci_stats
     *
     * @return array Clasificación de campos por tipo
     */
    private function initRbPerQciStatsFieldTypes(): array
    {
        return [
            'numeric' => [
                'pdcpsdubiteratedlavg', 'pdcpsdubitrateuljavg', 'pdcpsdudelaydl',
                'pdcpsdudropratedl', 'pdcpsduairlossratedl', 'pdcpsdulossrateul',
                'ipthroughputdl', 'ipthroughputul', 'pdcptrafficdlkbps', 'pdcptrafficulkbps',
                'pdcptrafficdlbytes', 'pdcptrafficulbytes', 'rbdliplatency', 'iplatetimedl',
                'dlrlcbytestxperqci', 'dlrlcbytesretxperqci', 'dlrlcthroughputperqci',
                'ulrlcbytesrxperqci', 'ulrlcthroughputperqci', 'ipthroughputdlnumofkbits',
                'ipthroughputulnumofkbits', 'ipthroughputdltimeduration', 'ipthroughputultimeduration',
                'pdcpsdudlkbits', 'pdcpsdulkbits'
            ],
            'integer' => [
                'qciindex', 'granularityperiod', 'ueactivedl', 'ueactiveul', 'iplatesamplesdl',
                'rohcondrbqci', 'rohcoffdrbqci', 'pdcpsdudlduration', 'pdcpsdulduration',
                'hointerenobutpreptomacrotdd', 'hointerenobutpreptosmctdd', 'hointerenobutsucctomacrotdd',
                'hointerenobutsucctosmctdd', 'hointereenbinatfrommacrotdd', 'hointereenbinatfromsmctdd',
                'hointereenbiinsuccfrommacrotdd', 'hointereenbiinsuccfromsmctdd', 'hointerenobutpreptomacrofdd',
                'hointerenobutpreptosmcfdd', 'hointerenobutsucctomacrofdd', 'hointerenobutsucctosmcfdd',
                'hointereenbinatfrommacrofdd', 'hointereenbinatfromsmcfdd', 'hointereenbiinsuccfrommacrofdd',
                'hointereenbiinsuccfromsmcfdd', 'hointerratoutattdesradreason', 'hointerratoutattreduceloadinsvgcell',
                'hointerratoutattresoptimisation', 'hointerratoutatttimecritical', 'hointerratoutattunspecified',
                'hointerratoutattunknown', 'hointerratoutattsum', 'hointerratoutsuccdesradreason',
                'hointerratoutsuccreduceloadinsvgcell', 'hointerratoutsuccresoptimisation',
                'hointerratoutsucctimecritical', 'hointerratoutsuccunspecified', 'hointerratoutsuccunknown',
                'hointerratoutsuccsum', 'hointrafreqecgioutattomacro', 'hointerfreqecgioutattomacro',
                'hointrafreqecgioutsuccessomacro', 'hointerfreqecgioutsuccessomacro', 'hointrafreqecgioutatttohenb',
                'hointerfreqecgioutattohenb', 'hointrafreqecgioutsucctohenb', 'hointerfreqecgioutsucctohenb',
                'hointrafreqecgioutfailedtomacro', 'hointrafreqecgioutfailedtohenb', 'hointerfreqecgioutfailedtomacro',
                'hointerfreqecgioutfailedtohenb', 'pdcpsduairlossdl', 'pdcpsdulossul', 'pdcpsduairtotaldl', 'pdcpsdutotalul'
            ],
            'string' => [
                'bsname', 'softwareversion', 'cellnumber', 'hointerenbintrafreqattempts', 'hointraenbintrafreqattempts',
                'hointerenbinterfreqattemptsgap', 'hointraenbinterfreqattemptsgap', 'hointerenbinterfreqattempnogap',
                'hointraenbinterfreqattempnogap', 'hointerenbintrafreqsuccess', 'hointraenbintrafreqsuccess',
                'hointerenbinterfreqsuccessgap', 'hointraenbinterfreqsuccessgap', 'hointerenbinterfreqsuccessnogap',
                'hointraenbinterfreqsuccessnogap'
            ],
            'timestamp' => [
                'dateandtimestart', 'dateandtimeend', 'created_at'
            ]
        ];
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
     * Procesa un archivo ZIP de Airspan LTE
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
            'csv_processed' => 0,
            'csv_error' => 0,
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

        // Extract date from parent directory (e.g., 20241009_kpi_airspan)
        $parentDir = basename(dirname($filePath));
        preg_match('/^(\d{8})_kpi_airspan$/', $parentDir, $matches);
        $fileDate = $matches[1] ?? date('Ymd');

        // Calculate file size
        $fileSize = filesize($filePath);

        // Register file metadata
        $metadataId = $this->registerFileMetadata($filename, $fileDate, $fileSize);

        try {
            // Define los patrones CSV a procesar
            $csvPatterns = $this->config['zip_settings']['csv_patterns'] ?? [
                'vLteRbStatsCsv_',
                'vLteRbPerQciStatsCsv_'
            ];

            // Procesa recursivamente los archivos ZIP
            $processResults = $this->extractAndProcessRecursively(
                $filePath,
                $csvPatterns,
                function ($csvPath) use ($metadataId, &$stats) {
                    // Determinar el tipo de CSV
                    $csvFilename = basename($csvPath);
                    $isRbStats = str_starts_with($csvFilename, 'vLteRbStatsCsv_');
                    $isPerQciStats = str_starts_with($csvFilename, 'vLteRbPerQciStatsCsv_');

                    try {
                        // Obtener timestamp del nombre de archivo
                        if (!preg_match('/_(\\d{8})_(\\d{4})_(\\d{4})/', $csvFilename, $matches)) {
                            throw new \InvalidArgumentException("Formato de nombre inválido: {$csvFilename}");
                        }

                        $dateStr = $matches[1];
                        $startTime = $matches[2];

                        // Formatear timestamp
                        $timestamp = sprintf(
                            '%s-%s-%s %s:%s:00',
                            substr($dateStr, 0, 4),
                            substr($dateStr, 4, 2),
                            substr($dateStr, 6, 2),
                            substr($startTime, 0, 2),
                            substr($startTime, 2, 2)
                        );

                        // Procesar según el tipo de CSV
                        $csvStats = [];
                        if ($isRbStats) {
                            $this->logger->info('Procesando RB Stats', [
                                'file' => $csvFilename,
                                'timestamp' => $timestamp
                            ]);
                            $fieldMap = $this->config['rb_stats']['field_map'] ?? [];
                            $csvStats = $this->processAirspanRbStatsFile($csvPath, $fieldMap, $metadataId, $timestamp);
                        } elseif ($isPerQciStats) {
                            $this->logger->info('Procesando RB Per QCI Stats', [
                                'file' => $csvFilename,
                                'timestamp' => $timestamp
                            ]);
                            $fieldMap = $this->config['rb_per_qci_stats']['field_map'] ?? [];
                            $csvStats = $this->processAirspanRbPerQciStatsFile($csvPath, $fieldMap, $metadataId, $timestamp);
                        } else {
                            throw new \InvalidArgumentException("Tipo de CSV no soportado: {$csvFilename}");
                        }

                        // Actualizar estadísticas
                        $stats['records_total'] += $csvStats['records_total'] ?? 0;
                        $stats['records_inserted'] += $csvStats['records_inserted'] ?? 0;
                        $stats['records_error'] += $csvStats['records_error'] ?? 0;
                        $stats['csv_processed']++;

                        return $csvStats['records_inserted'] ?? 0;
                    } catch (\Exception $e) {
                        $this->logger->error('Error processing CSV file', [
                            'type' => $this->getProcessorType(),
                            'csv' => basename($csvPath),
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString()
                        ]);
                        $stats['csv_error']++;
                        return 0;
                    }
                },
                $this->config['zip_settings']['max_depth'] ?? 3
            );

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
            'csv_processed' => $stats['csv_processed'],
            'csv_error' => $stats['csv_error'],
            'time' => $stats['processing_time']
        ]);

        return $stats;
    }

    /**
     * Sanitiza un valor numérico para PostgreSQL
     *
     * @param mixed $value Valor a sanitizar
     * @param bool $isNumeric Si es numeric (float) o integer
     * @return mixed Valor sanitizado
     */
    private function sanitizeValue($value, string $fieldType)
    {
        // Manejar valores nulos o vacíos
        if ($value === '' || $value === null || $value === 'NIL' || $value === 'NaN') {
            if ($fieldType === 'string') {
                return null;
            } else {
                return 0;
            }
        }

        // Convertir según el tipo de campo
        switch ($fieldType) {
            case 'numeric':
                return floatval($value);
            case 'integer':
                return intval($value);
            case 'string':
                // Eliminar caracteres problemáticos y asegurar max length
                $sanitized = preg_replace('/[\x00-\x1F\x7F]/', '', $value);
                return mb_substr($sanitized, 0, 100);
            case 'timestamp':
                // No modificar timestamps
                return $value;
            default:
                return $value;
        }
    }

    /**
     * Procesa un archivo CSV de estadísticas RB de Airspan
     *
     * @param string $file Ruta al archivo CSV
     * @param array $fieldMap Mapeo de campos CSV a columnas de base de datos
     * @param int $metadataId ID del registro de metadatos
     * @param string $timestamp Marca de tiempo para el registro
     * @return array Estadísticas de procesamiento
     */
    private function processAirspanRbStatsFile(string $file, array $fieldMap, int $metadataId, string $timestamp): array
    {
        $stats = [
            'records_total' => 0,
            'records_inserted' => 0,
            'records_error' => 0
        ];

        $this->logger->info('Procesando archivo RB Stats', [
            'file' => basename($file),
            'timestamp' => $timestamp
        ]);

        // Tabla destino
        $table = $this->config['schema'] . '.rb_stats';

        // Verificar que existe la partición para la fecha del archivo
        $this->ensurePartitionExists($timestamp, 'rb_stats');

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

        // Preparar índices de encabezados
        $headerIndices = array_flip($headers);

        // Buscar campos no mapeados
        $unmappedFields = [];
        foreach ($headers as $header) {
            if (!isset($fieldMap[$header])) {
                $unmappedFields[] = $header;
            }
        }

        if (!empty($unmappedFields)) {
            $this->logger->warning('Campos no mapeados encontrados en RB Stats', [
                'file' => basename($file),
                'unmapped_fields' => $unmappedFields
            ]);
        }

        // Iniciar transacción
        $this->connection->beginTransaction();

        try {
            // Preparar batch
            $batch = [];
            $batchSize = $this->config['rb_stats']['batch_size'] ?? 1000;

            // Procesar cada fila
            $rowNum = 0;
            while (($data = fgetcsv($handle)) !== false) {
                $rowNum++;
                $stats['records_total']++;

                // Mapear valores de CSV a columnas de base de datos
                $row = [];
                foreach ($fieldMap as $csvField => $dbField) {
                    $index = $headerIndices[$csvField] ?? null;
                    if ($index !== null && isset($data[$index])) {
                        $row[$dbField] = $data[$index];
                    } else {
                        $row[$dbField] = null;
                    }
                }

                // Determinar y aplicar el tipo correcto a cada campo
                foreach ($row as $field => $value) {
                    // Skip metadata_id y campos que no requieren conversión
                    if ($field === 'metadata_id') {
                        continue;
                    }

                    // Determinar el tipo de campo
                    $fieldType = 'string'; // Default
                    foreach ($this->rbStatsFieldTypes as $type => $fields) {
                        if (in_array($field, $fields)) {
                            $fieldType = $type;
                            break;
                        }
                    }

                    $row[$field] = $this->sanitizeValue($value, $fieldType);
                }

                // Asegurar campos NOT NULL
                if (empty($row['bsname']) || empty($row['cellnumber'])) {
                    $this->logger->warning('Missing required fields in row', [
                        'file' => basename($file),
                        'row' => $rowNum
                    ]);
                    $stats['records_error']++;
                    continue;
                }

                // Añadir metadata_id y created_at
                $row['metadata_id'] = $metadataId;
                $row['created_at'] = date('Y-m-d H:i:s');

                // Añadir al batch
                $batch[] = $row;

                // Procesar batch si alcanza el tamaño configurado
                if (count($batch) >= $batchSize) {
                    $this->insertBatch($table, $batch);
                    $stats['records_inserted'] += count($batch);
                    $batch = [];
                }
            }

            // Insertar los registros restantes
            if (!empty($batch)) {
                $this->insertBatch($table, $batch);
                $stats['records_inserted'] += count($batch);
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
     * Procesa un archivo CSV de estadísticas RB por QCI de Airspan
     *
     * @param string $file Ruta al archivo CSV
     * @param array $fieldMap Mapeo de campos CSV a columnas de base de datos
     * @param int $metadataId ID del registro de metadatos
     * @param string $timestamp Marca de tiempo para el registro
     * @return array Estadísticas de procesamiento
     */
    private function processAirspanRbPerQciStatsFile(string $file, array $fieldMap, int $metadataId, string $timestamp): array
    {
        $stats = [
            'records_total' => 0,
            'records_inserted' => 0,
            'records_error' => 0
        ];

        $this->logger->info('Procesando archivo RB Per QCI Stats', [
            'file' => basename($file),
            'timestamp' => $timestamp
        ]);

        // Tabla destino
        $table = $this->config['schema'] . '.rb_per_qci_stats';

        // Verificar que existe la partición para la fecha del archivo
        $this->ensurePartitionExists($timestamp, 'rb_per_qci_stats');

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

        // Preparar índices de encabezados
        $headerIndices = array_flip($headers);

        // Buscar campos no mapeados
        $unmappedFields = [];
        foreach ($headers as $header) {
            if (!isset($fieldMap[$header])) {
                $unmappedFields[] = $header;
            }
        }

        if (!empty($unmappedFields)) {
            $this->logger->warning('Campos no mapeados encontrados en RB Per QCI Stats', [
                'file' => basename($file),
                'unmapped_fields' => $unmappedFields
            ]);
        }

        // Iniciar transacción
        $this->connection->beginTransaction();

        try {
            // Preparar batch
            $batch = [];
            $batchSize = $this->config['rb_per_qci_stats']['batch_size'] ?? 1000;

            // Procesar cada fila
            $rowNum = 0;
            while (($data = fgetcsv($handle)) !== false) {
                $rowNum++;
                $stats['records_total']++;

                // Mapear valores de CSV a columnas de base de datos
                $row = [];
                foreach ($fieldMap as $csvField => $dbField) {
                    $index = $headerIndices[$csvField] ?? null;
                    if ($index !== null && isset($data[$index])) {
                        $row[$dbField] = $data[$index];
                    } else {
                        $row[$dbField] = null;
                    }
                }

                // Determinar y aplicar el tipo correcto a cada campo
                foreach ($row as $field => $value) {
                    // Skip metadata_id y campos que no requieren conversión
                    if ($field === 'metadata_id') {
                        continue;
                    }

                    // Determinar el tipo de campo
                    $fieldType = 'string'; // Default
                    foreach ($this->rbPerQciStatsFieldTypes as $type => $fields) {
                        if (in_array($field, $fields)) {
                            $fieldType = $type;
                            break;
                        }
                    }

                    $row[$field] = $this->sanitizeValue($value, $fieldType);
                }

                // Asegurar campos NOT NULL
                if (empty($row['bsname']) || empty($row['cellnumber']) || empty($row['qciindex'])) {
                    $this->logger->warning('Missing required fields in row', [
                        'file' => basename($file),
                        'row' => $rowNum
                    ]);
                    $stats['records_error']++;
                    continue;
                }

                // Añadir metadata_id y created_at
                $row['metadata_id'] = $metadataId;
                $row['created_at'] = date('Y-m-d H:i:s');

                // Añadir al batch
                $batch[] = $row;

                // Procesar batch si alcanza el tamaño configurado
                if (count($batch) >= $batchSize) {
                    $this->insertBatch($table, $batch);
                    $stats['records_inserted'] += count($batch);
                    $batch = [];
                }
            }

            // Insertar los registros restantes
            if (!empty($batch)) {
                $this->insertBatch($table, $batch);
                $stats['records_inserted'] += count($batch);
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
     * Inserta un lote de registros en la base de datos
     *
     * @param string $table Nombre de la tabla
     * @param array $rows Filas a insertar
     * @return int Número de filas insertadas
     */
    private function insertBatch(string $table, array $rows): int
    {
        if (empty($rows)) {
            return 0;
        }

        try {
            // Obtener los campos del primer registro
            $fields = array_keys($rows[0]);

            // Preparar placeholders para la sentencia SQL
            $valueSets = [];
            $allValues = [];

            foreach ($rows as $row) {
                $rowPlaceholders = [];

                foreach ($fields as $field) {
                    $rowPlaceholders[] = '?';
                    $allValues[] = $row[$field] ?? null;
                }

                $valueSets[] = '(' . implode(', ', $rowPlaceholders) . ')';
            }

            // Construir consulta SQL para inserción múltiple
            $sql = sprintf(
                'INSERT INTO %s (%s) VALUES %s',
                $table,
                implode(', ', $fields),
                implode(', ', $valueSets)
            );

            // Ejecutar consulta
            $this->connection->executeStatement($sql, $allValues);

            return count($rows);

        } catch (Exception $e) {
            $this->logger->error('Error insertando lote', [
                'error' => $e->getMessage(),
                'table' => $table,
                'batch_size' => count($rows)
            ]);

            // Intentar inserción uno por uno si falla el lote
            $insertedCount = 0;
            foreach ($rows as $row) {
                try {
                    $fields = array_keys($row);
                    $placeholders = array_fill(0, count($fields), '?');

                    $sql = sprintf(
                        'INSERT INTO %s (%s) VALUES (%s)',
                        $table,
                        implode(', ', $fields),
                        implode(', ', $placeholders)
                    );

                    $this->connection->executeStatement($sql, array_values($row));
                    $insertedCount++;
                } catch (Exception $innerEx) {
                    $this->logger->error('Error inserción individual', [
                        'error' => $innerEx->getMessage()
                    ]);
                }
            }

            return $insertedCount;
        }
    }

    /**
     * Verifica y crea la partición correspondiente si no existe
     *
     * @param string $timestamp Marca de tiempo para determinar la partición
     * @param string $tableName Nombre de la tabla a particionar
     * @return void
     */
    private function ensurePartitionExists(string $timestamp, string $tableName): void
    {
        try {
            $dt = new \DateTime($timestamp);
            $year = (int)$dt->format('Y');
            $month = (int)$dt->format('m');

            // Ejecutar función para crear partición si no existe
            $sql = "SELECT * FROM airspan_lte.create_month_partition(?, 'airspan_lte', ?, ?)";
            $this->connection->executeQuery($sql, [$tableName, $year, $month]);

            $this->logger->info('Partición verificada/creada', [
                'table' => $tableName,
                'year' => $year,
                'month' => $month
            ]);
        } catch (Exception $e) {
            $this->logger->error('Error verificando/creando partición', [
                'error' => $e->getMessage(),
                'timestamp' => $timestamp,
                'table' => $tableName
            ]);
            throw $e;
        }
    }

    /**
     * Obtiene el tipo de procesador para logs
     *
     * @return string Tipo de procesador
     */
    protected function getProcessorType(): string
    {
        return 'airspan';
    }

    /**
     * Obtiene el patrón de expresión regular para filtrar archivos
     *
     * @return string Patrón regex
     */
    protected function getFilePattern(): string
    {
        return $this->config['file_pattern'] ?? '/^VS-NETSPAN_Stats_\d{8}_\d{4}_\d{4}\.zip$/';
    }

    /**
     * Obtiene el sufijo de directorio para construcción de rutas basadas en fecha
     *
     * @return string Sufijo del directorio
     */
    protected function getDirectorySuffix(): string
    {
        return $this->config['directory_suffix'] ?? '_kpi_airspan';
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
        $files = glob($dateDir . DIRECTORY_SEPARATOR . '*.zip');
        $files = array_filter($files, function($file) {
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
}