<?php

namespace Huawei\Service;

use Doctrine\DBAL\Connection;
use Exception;
use Huawei\Traits\CsvProcessorTrait;
use Huawei\Traits\DirectoryScannerTrait;
use Huawei\Traits\FileMetadataTrait;
use Huawei\Traits\FileProcessorTrait;
use Psr\Log\LoggerInterface;
use RuntimeException;

class LteProcessorService
{
    use FileMetadataTrait, DirectoryScannerTrait {
        DirectoryScannerTrait::isFileAlreadyProcessed as isFileAlreadyProcessedByScanner;
        FileMetadataTrait::isFileAlreadyProcessed insteadof DirectoryScannerTrait;
    }
    use CsvProcessorTrait;
    use FileProcessorTrait;

    private bool $forceProcessing = false;
    private ?string $currentFilePath = null;

    public function __construct(
        private Connection      $connection,
        private array           $config,
        private LoggerInterface $logger
    )
    {
        $this->connection = $connection;

        // Asegurar que la configuración incluya la tabla de metadatos
        $this->config['metadata_table'] = $this->config['metadata_table'] ?? 'lte_files_metadata';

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
     * Procesa un archivo específico
     *
     * @param string $filePath Ruta completa al archivo
     * @return array Estadísticas de procesamiento
     * @throws Exception
     */
    public function processFile(string $filePath): array
    {
        $startTime = microtime(true);
        $filename = basename($filePath);

        // Guardar la ruta actual para referencia en otros métodos
        $this->currentFilePath = $filePath;

        $this->logger->info('Processing file', [
            'type' => $this->getProcessorType(),
            'file' => $filename,
            'full_path' => $filePath
        ]);

        // Estadísticas para este archivo
        $stats = [
            'records_total' => 0,
            'records_inserted' => 0,
            'records_error' => 0,
            'processing_time' => 0
        ];

        // Extraer fecha del directorio padre (e.g., 20241009_kpi_huawei)
        $parentDir = basename(dirname($filePath));
        preg_match('/^(\d{8})_kpi_huawei$/', $parentDir, $matches);
        $directoryDate = $matches[1] ?? null;

        if ($directoryDate) {
            $this->logger->info('Extracted directory date', [
                'directory' => $parentDir,
                'date' => $directoryDate
            ]);
        } else {
            $this->logger->warning('Could not extract date from directory', [
                'directory' => $parentDir
            ]);
        }

        // Verificar si el archivo ya fue procesado - respetar la configuración forceProcessing
        // Ahora pasamos también la fecha del directorio
        if (!$this->forceProcessing && $this->isFileAlreadyProcessed($filename, $directoryDate)) {
            $this->logger->info('File already processed, skipping', [
                'type' => $this->getProcessorType(),
                'file' => $filename,
                'directory_date' => $directoryDate
            ]);
            return $stats;
        }

        // Detectar tipo de archivo
        $fileType = $this->detectFileType($filename);
        if (!$fileType) {
            throw new RuntimeException("Unknown file type: $filename");
        }

        $this->logger->info('Detected file type', [
            'type' => $this->getProcessorType(),
            'file_type' => $fileType
        ]);

        // Usar la fecha extraída o la fecha actual
        $fileDate = $directoryDate ?? date('Ymd');

        // Calcular tamaño del archivo
        $fileSize = filesize($filePath);

        // Registrar metadatos del archivo
        $metadataId = $this->registerFileMetadata($filename, $fileDate, $fileSize);

        try {
            // Procesar según el tipo de archivo
            switch ($fileType) {
                case 'apn_qos':
                    $fileStats = $this->processApnQoSFile($filePath, $metadataId);
                    break;
                case 'prb_used':
                    $fileStats = $this->processPrbUsedFile($filePath, $metadataId);
                    break;
                case 'throughput':
                    $fileStats = $this->processThroughputFile($filePath, $metadataId);
                    break;
                default:
                    throw new RuntimeException("Processing for $fileType not yet implemented");
            }

            // Actualizar estadísticas del archivo
            $stats['records_total'] += $fileStats['records_total'];
            $stats['records_inserted'] += $fileStats['records_inserted'];
            $stats['records_error'] += $fileStats['records_error'];

            // Mover archivo a directorio de procesados
            $this->moveFileToProcessed($filePath);

            // Actualizar metadatos del archivo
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
            // Detectar si es un error de partición
            $isPartitionError = strpos($e->getMessage(), 'partition') !== false;

            // Registrar el error
            $this->logger->error('Error processing file', [
                'type' => $this->getProcessorType(),
                'file' => $filename,
                'is_partition_error' => $isPartitionError,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Actualizar metadatos con error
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

            // Solo mover al directorio de errores si no es un error de partición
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

        $this->logger->createLog('server_insert_complete', [
            'type' => $this->getProcessorType(),
            'metrics' => [
                'records_total' => $stats['records_total'],
                'records_inserted' => $stats['records_inserted'],
                'records_error' => $stats['records_error'],
                'processing_time' => $stats['processing_time']
            ]
        ]);

        return $stats;
    }


    /**
     * Detecta el tipo de archivo basado en el nombre
     *
     * @param string $filename Nombre del archivo
     * @return string|null Tipo de archivo o null si no coincide
     */
    protected function detectFileType(string $filename): ?string
    {
        // Lista explícita de archivos que SÍ queremos procesar
        $allowedFiles = [
            'Chinalco_ApnQoS.csv' => 'apn_qos',
            'Chinalco_PrbUsed.csv' => 'prb_used',
            'Chinalco_Throughput.csv' => 'throughput'
        ];

        // Si el archivo está en la lista de permitidos, retornar su tipo directamente
        if (isset($allowedFiles[$filename])) {
            return $allowedFiles[$filename];
        }

        // Para cualquier otro archivo, simplemente retornar null sin generar error
        $this->logger->debug('Archivo no incluido en la lista de procesamiento', [
            'file' => $filename
        ]);

        return null;
    }


    /**
     * Procesa un archivo CSV de ApnQoS
     *
     * @param string $filePath Ruta al archivo
     * @param int $metadataId ID del registro de metadatos
     * @return array Estadísticas de procesamiento
     * @throws Exception
     */
    protected function processApnQoSFile(string $filePath, int $metadataId): array
    {
        $startTime = microtime(true);
        $stats = [
            'records_total' => 0,
            'records_inserted' => 0,
            'records_error' => 0
        ];

        $this->logger->info('Processing ApnQoS file', [
            'file' => basename($filePath)
        ]);

        // Obtener configuración específica para ApnQoS
        $config = $this->config['apn_qos'] ?? [];
        $schema = $config['schema'] ?? 'huawei_lte';
        $table = $config['table'] ?? 'apn_traffic_data';
        $batchSize = $config['batch_size'] ?? 1000;
        $fieldMap = $config['field_map'] ?? [];

        // Abrir el archivo
        $handle = @fopen($filePath, 'r');
        if ($handle === false) {
            throw new RuntimeException("Could not open file: $filePath");
        }

        try {
            // Variables para controlar el procesamiento del archivo
            $headers = null;
            $dataStarted = false;
            $batch = [];
            $line = 0;
            $recordsFound = false;

            // Analizar el archivo línea por línea
            while (($row = fgets($handle)) !== false) {
                $line++;

                // Limpieza básica
                $row = trim($row);
                if (empty($row)) continue;

                // Buscar la línea "Total X Records" para identificar inicio de datos
                if (preg_match('/^"Total (\d+) Records"$/', $row, $matches)) {
                    $recordsFound = true;
                    $this->logger->debug('Found records indication', [
                        'line' => $line,
                        'total_records' => $matches[1]
                    ]);
                    continue;
                }

                // La línea después de "Total X Records" contiene los encabezados
                if ($recordsFound && $headers === null) {
                    // Parsear encabezados (eliminar comillas y dividir por comas)
                    $headers = str_getcsv($row);
                    $this->logger->debug('Found headers', [
                        'line' => $line,
                        'headers' => $headers
                    ]);
                    continue;
                }

                // Si ya tenemos encabezados, estamos en los datos
                if ($headers !== null) {
                    $dataStarted = true;
                    $data = str_getcsv($row);

                    // Verificar que el número de elementos coincida con los encabezados
                    if (count($data) !== count($headers)) {
                        $this->logger->warning('Mismatched columns', [
                            'line' => $line,
                            'expected' => count($headers),
                            'found' => count($data)
                        ]);
                        $stats['records_error']++;
                        continue;
                    }

                    $stats['records_total']++;

                    try {
                        // Mapear datos a estructura de base de datos
                        $record = [];
                        $apnString = '';  // Variable para almacenar la cadena completa del campo APN

                        foreach ($headers as $index => $header) {
                            if (isset($fieldMap[$header]) && array_key_exists($index, $data)) {
                                $fieldName = $fieldMap[$header];
                                $value = $data[$index];

                                // Procesar tipos específicos
                                switch ($fieldName) {
                                    case 'start_time':
                                        // Convertir fecha/hora
                                        $value = date('Y-m-d H:i:s', strtotime($value));
                                        break;
                                    case 'period_minutes':
                                        // Convertir a número
                                        $value = is_numeric($value) ? (int)$value : 0;
                                        break;
                                    case 'apn_name':
                                        // Guardar la cadena completa para procesarla después
                                        $apnString = $value;

                                        // Extraer solo el valor de APN si tiene el formato esperado
                                        // Formato esperado: "nodeName=ugw, APN=voice-video"
                                        if (preg_match('/APN=([^,]+)/', $value, $matches)) {
                                            $value = trim($matches[1]);
                                        } else {
                                            // Si no podemos extraer el APN, usar el valor completo
                                            $value = trim($value, '"');
                                        }
                                        break;
                                    case 'downlink_traffic_kb':
                                    case 'uplink_traffic_kb':
                                        // Convertir a número
                                        $value = is_numeric($value) ? (int)$value : 0;
                                        break;
                                }

                                $record[$fieldName] = $value;
                            }
                        }

                        // Agregar ID de metadatos
                        $record['file_id'] = $metadataId;

                        // Verificar que tengamos los campos necesarios para la clave única
                        if (empty($record['apn_name'])) {
                            $record['apn_name'] = 'UNKNOWN'; // Valor por defecto si no se puede extraer
                        }

                        // Agregar al lote
                        $batch[] = $record;

                        // Procesar lote cuando alcanza el tamaño configurado
                        if (count($batch) >= $batchSize) {
                            $inserted = $this->insertApnRecordsBatch($batch, $schema, $table);
                            $stats['records_inserted'] += $inserted;
                            $batch = [];
                        }

                    } catch (Exception $e) {
                        $stats['records_error']++;
                        $this->logger->warning('Error processing row', [
                            'line' => $line,
                            'error' => $e->getMessage()
                        ]);
                    }
                }
            }

            // Procesar lote restante
            if (!empty($batch)) {
                $inserted = $this->insertApnRecordsBatch($batch, $schema, $table);
                $stats['records_inserted'] += $inserted;
            }

            // Si no encontramos datos, lanzar error
            if (!$dataStarted) {
                throw new RuntimeException("Could not find data section in file");
            }

        } finally {
            // Cerrar el archivo
            fclose($handle);
        }

        $this->logger->info('ApnQoS file processing completed', [
            'total' => $stats['records_total'],
            'inserted' => $stats['records_inserted'],
            'errors' => $stats['records_error']
        ]);
        $this->logger->createLog('file_processing_complete', [
            'file' => basename($filePath),
            'file_type' => 'apn_qos',
            'metrics' => [
                'records_total' => $stats['records_total'],
                'records_inserted' => $stats['records_inserted'],
                'records_error' => $stats['records_error'],
                'processing_time' => round(microtime(true) - $startTime, 2) . ' segundos'
            ]
        ]);
        return $stats;
    }


    /**
     * Inserta un lote de registros APN en la base de datos
     *
     * @param array $batch Registros a insertar
     * @param string $schema Esquema de la base de datos
     * @param string $table Tabla de destino
     * @return int Número de registros insertados
     * @throws \Doctrine\DBAL\Exception
     */
    protected function insertApnRecordsBatch(array $batch, string $schema, string $table): int
    {
        if (empty($batch)) {
            return 0;
        }

        // Iniciar transacción
        $this->connection->beginTransaction();
        $inserted = 0;

        try {
            foreach ($batch as $record) {
                try {
                    // Asegurar que exista la partición para esta fecha
                    $this->ensurePartitionExists($record['start_time'], 'apn_traffic_data');

                    // Preparar campos y valores
                    $fields = array_keys($record);
                    $placeholders = array_fill(0, count($fields), '?');

                    // Consulta SQL con gestión de conflictos
                    $sql = sprintf(
                        'INSERT INTO %s.%s (%s) VALUES (%s) ON CONFLICT (start_time, ne_name, apn_name) DO UPDATE SET 
                        downlink_traffic_kb = EXCLUDED.downlink_traffic_kb,
                        uplink_traffic_kb = EXCLUDED.uplink_traffic_kb,
                        file_id = EXCLUDED.file_id',
                        $schema,
                        $table,
                        implode(', ', $fields),
                        implode(', ', $placeholders)
                    );

                    // Ejecutar consulta
                    $this->connection->executeStatement($sql, array_values($record));
                    $inserted++;

                } catch (Exception $e) {
                    $this->logger->error('Error inserting record', [
                        'error' => $e->getMessage(),
                        'record' => json_encode($record)
                    ]);
                    // Continuar con el siguiente registro
                }
            }

            // Confirmar transacción
            $this->connection->commit();

        } catch (\Doctrine\DBAL\Exception|Exception $e) {
            // Revertir transacción en caso de error
            $this->connection->rollBack();
            $this->logger->error('Transaction failed', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }

        return $inserted;
    }


    /**
     * Asegura que exista la partición para la fecha especificada
     *
     * @param string $date Fecha en formato Y-m-d H:i:s
     * @param string $table Nombre de la tabla para la que crear la partición
     * @return void
     */
    protected function ensurePartitionExists(string $date, string $table = 'apn_traffic_data'): void
    {
        try {
            $dateObj = new \DateTime($date);
            $year = (int)$dateObj->format('Y');
            $month = (int)$dateObj->format('m');

            // Llamar a la función de base de datos para crear la partición si no existe
            $sql = "SELECT huawei_lte.create_month_partition_if_not_exists('huawei_lte', :table, :year, :month)";
            $this->connection->executeQuery($sql, [
                'table' => $table,
                'year' => $year,
                'month' => $month
            ]);

            $this->logger->debug('Partition check completed', [
                'table' => $table,
                'year' => $year,
                'month' => $month
            ]);

        } catch (Exception $e) {
            $this->logger->warning('Error ensuring partition exists', [
                'date' => $date,
                'table' => $table,
                'error' => $e->getMessage()
            ]);
            // No lanzar excepción para permitir que continúe el procesamiento
        }
    }


    /**
     * Procesa archivos para una fecha específica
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
        $sourceDir = $this->getSourceDirectory();
        $suffix = $this->getDirectorySuffix();
        $dateDir = $sourceDir . DIRECTORY_SEPARATOR . $date . $suffix;

        if (!is_dir($dateDir)) {
            $this->logger->warning('Directory for date not found', [
                'type' => $this->getProcessorType(),
                'date' => $date,
                'directory' => $dateDir
            ]);
            return $stats;
        }

        // Lista explícita de archivos que SÍ queremos procesar
        $allowedFiles = [
            'Chinalco_ApnQoS.csv' => 'apn_qos',
            'Chinalco_PrbUsed.csv' => 'prb_used',
            'Chinalco_Throughput.csv' => 'throughput'
        ];

        // Obtener archivos en el directorio
        $files = glob($dateDir . DIRECTORY_SEPARATOR . 'Chinalco_*.csv');

        // Procesar cada archivo en la lista de permitidos
        foreach ($files as $file) {
            $fileName = basename($file);

            // CAMBIO CLAVE: Procesar SOLO los archivos en la lista de permitidos
            if (!isset($allowedFiles[$fileName])) {
                $stats['files_skipped']++;
                $this->logger->info('Archivo ignorado: no está en la lista de permitidos', [
                    'file' => $fileName
                ]);
                continue; // Saltar este archivo y continuar con el siguiente
            }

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
        $this->logger->createLog('date_processing_complete', [
            'type' => $this->getProcessorType(),
            'date' => $date,
            'files_processed' => $stats['files_processed'],
            'files_skipped' => $stats['files_skipped'],
            'files_error' => $stats['files_error'],
            'records_total' => $stats['records_total'],
            'records_inserted' => $stats['records_inserted'],
            'records_error' => $stats['records_error'],
            'processing_time' => $stats['processing_time']
        ]);
        $this->logger->info('Completed processing files for date', [
            'type' => $this->getProcessorType(),
            'date' => $date,
            'files_processed' => $stats['files_processed'],
            'files_skipped' => $stats['files_skipped'],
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
        $this->logger->createLog('server_processing_complete', [
            'type' => $this->getProcessorType(),
            'metrics' => [
                'files_processed' => $stats['files_processed'],
                'files_error' => $stats['files_error'],
                'records_total' => $stats['records_total'],
                'records_inserted' => $stats['records_inserted'],
                'records_error' => $stats['records_error'],
                'processing_time' => $stats['processing_time']
            ]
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
        return 'huawei_lte';
    }

    /**
     * Obtiene el patrón de expresión regular para filtrar archivos
     *
     * @return string Patrón regex
     */
    protected function getFilePattern(): string
    {
        return $this->config['file_pattern'] ?? '/^Chinalco_.*\.csv$/';
    }

    /**
     * Obtiene el sufijo de directorio para construcción de rutas basadas en fecha
     *
     * @return string Sufijo del directorio
     */
    protected function getDirectorySuffix(): string
    {
        return $this->config['directory_suffix'] ?? '_kpi_huawei';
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
     * Procesa un archivo CSV de PrbUsed
     *
     * @param string $filePath Ruta al archivo
     * @param int $metadataId ID del registro de metadatos
     * @return array Estadísticas de procesamiento
     * @throws Exception
     */
    protected function processPrbUsedFile(string $filePath, int $metadataId): array
    {
        $startTime = microtime(true);
        $stats = [
            'records_total' => 0,
            'records_inserted' => 0,
            'records_error' => 0
        ];

        $this->logger->info('Processing PrbUsed file', [
            'file' => basename($filePath)
        ]);

        // Obtener configuración específica para PrbUsed
        $config = $this->config['prb_used'] ?? [];
        $schema = $config['schema'] ?? 'huawei_lte';
        $table = $config['table'] ?? 'prb_usage_data';
        $batchSize = $config['batch_size'] ?? 1000;
        $fieldMap = $config['field_map'] ?? [];

        // Abrir el archivo
        $handle = @fopen($filePath, 'r');
        if ($handle === false) {
            throw new RuntimeException("Could not open file: $filePath");
        }

        try {
            // Variables para controlar el procesamiento del archivo
            $headers = null;
            $dataStarted = false;
            $batch = [];
            $line = 0;
            $recordsFound = false;

            // Analizar el archivo línea por línea
            while (($row = fgets($handle)) !== false) {
                $line++;

                // Limpieza básica
                $row = trim($row);
                if (empty($row)) continue;

                // Buscar la línea "Total X Records" para identificar inicio de datos
                if (preg_match('/^"Total (\d+) Records"$/', $row, $matches)) {
                    $recordsFound = true;
                    $this->logger->debug('Found records indication', [
                        'line' => $line,
                        'total_records' => $matches[1]
                    ]);
                    continue;
                }

                // La línea después de "Total X Records" contiene los encabezados
                if ($recordsFound && $headers === null) {
                    // Parsear encabezados (eliminar comillas y dividir por comas)
                    $headers = str_getcsv($row);
                    $this->logger->debug('Found headers', [
                        'line' => $line,
                        'headers' => $headers
                    ]);
                    continue;
                }

                // Si ya tenemos encabezados, estamos en los datos
                if ($headers !== null) {
                    $dataStarted = true;
                    $data = str_getcsv($row);

                    // Verificar que el número de elementos coincida con los encabezados
                    if (count($data) !== count($headers)) {
                        $this->logger->warning('Mismatched columns', [
                            'line' => $line,
                            'expected' => count($headers),
                            'found' => count($data)
                        ]);
                        $stats['records_error']++;
                        continue;
                    }

                    $stats['records_total']++;

                    try {
                        // Mapear datos a estructura de base de datos
                        $record = [];
                        $cellString = '';  // Variable para almacenar la cadena completa del campo Cell

                        foreach ($headers as $index => $header) {
                            if (isset($fieldMap[$header]) && array_key_exists($index, $data)) {
                                $fieldName = $fieldMap[$header];
                                $value = $data[$index];

                                // Procesar tipos específicos
                                switch ($fieldName) {
                                    case 'start_time':
                                        // Convertir fecha/hora
                                        $value = date('Y-m-d H:i:s', strtotime($value));
                                        break;
                                    case 'period_minutes':
                                        // Convertir a número
                                        $value = is_numeric($value) ? (int)$value : 0;
                                        break;
                                    case 'cell_id': // El campo que contiene la cadena completa
                                        // Guardar la cadena completa para procesarla después
                                        $cellString = $value;

                                        // No agregar el campo cell_id aún, lo haremos después
                                        continue 2; // Saltar a la siguiente iteración del bucle foreach

                                    case 'local_cell_id':
                                        // Convertir a entero
                                        $value = !empty($value) && is_numeric($value) ? (int)$value : null;
                                        break;

                                    // Campos de tipo float - Manejo especial para valores NIL
                                    case (strpos($fieldName, 'prb_dl_used_avg') === 0):
                                    case (strpos($fieldName, 'prb_ul_used_avg') === 0):
                                        // Convertir a flotante, manejando el caso "NIL"
                                        if ($value === 'NIL' || $value === '"NIL"') {
                                            $value = 0.0;  // O NULL, dependiendo de la preferencia
                                        } else {
                                            $value = is_numeric($value) ? (float)$value : 0.0;
                                        }
                                        break;
                                }
                                $record[$fieldName] = $value;
                            }
                        }

                        // Procesar la cadena de cell_string para extraer los valores
                        // Formato esperado: "eNodeB Function Name=QUILLA, Local Cell ID=0, Cell Name=QUILLA_1, eNodeB ID=1, Cell FDD TDD indication=CELL_TDD"
                        if (!empty($cellString)) {
                            // Extraer valores con expresiones regulares
                            $pattern = '/([^=,]+)=([^,]+)(?:,|$)/';
                            if (preg_match_all($pattern, $cellString, $matches, PREG_SET_ORDER)) {
                                foreach ($matches as $match) {
                                    $key = trim($match[1]);
                                    $val = trim($match[2]);

                                    switch ($key) {
                                        case 'eNodeB Function Name':
                                            $record['cell_id'] = $val;  // Usamos eNodeB Function Name como cell_id
                                            break;
                                        case 'Local Cell ID':
                                            $record['local_cell_id'] = (int)$val;
                                            break;
                                        case 'Cell Name':
                                            $record['cell_name'] = $val;
                                            break;
                                        case 'eNodeB ID':
                                            $record['enb_id'] = $val;
                                            break;
                                    }
                                }
                            } else {
                                // Si no podemos extraer los valores, usar el valor original como cell_id
                                $record['cell_id'] = $cellString;
                            }
                        }

                        // Agregar ID de metadatos
                        $record['file_id'] = $metadataId;

                        // Verificar que tengamos los campos necesarios para la clave única
                        if (!isset($record['cell_id'])) {
                            $record['cell_id'] = 'UNKNOWN'; // Valor por defecto si no se puede extraer
                        }

                        // Agregar al lote
                        $batch[] = $record;

                        // Procesar lote cuando alcanza el tamaño configurado
                        if (count($batch) >= $batchSize) {
                            $inserted = $this->insertPrbRecordsBatch($batch, $schema, $table);
                            $stats['records_inserted'] += $inserted;
                            $batch = [];
                        }

                    } catch (Exception $e) {
                        $stats['records_error']++;
                        $this->logger->warning('Error processing row', [
                            'line' => $line,
                            'error' => $e->getMessage()
                        ]);
                    }
                }
            }

            // Procesar lote restante
            if (!empty($batch)) {
                $inserted = $this->insertPrbRecordsBatch($batch, $schema, $table);
                $stats['records_inserted'] += $inserted;
            }

            // Si no encontramos datos, lanzar error
            if (!$dataStarted) {
                throw new RuntimeException("Could not find data section in file");
            }

        } finally {
            // Cerrar el archivo
            fclose($handle);
        }

        $this->logger->info('PrbUsed file processing completed', [
            'total' => $stats['records_total'],
            'inserted' => $stats['records_inserted'],
            'errors' => $stats['records_error']
        ]);

        $this->logger->createLog('file_processing_complete', [
            'file' => basename($filePath),
            'file_type' => 'prb_used',
            'metrics' => [
                'records_total' => $stats['records_total'],
                'records_inserted' => $stats['records_inserted'],
                'records_error' => $stats['records_error'],
                'processing_time' => round(microtime(true) - $startTime, 2) . ' segundos'
            ]
        ]);


        return $stats;
    }


    /**
     * Inserta un lote de registros PRB en la base de datos
     *
     * @param array $batch Registros a insertar
     * @param string $schema Esquema de la base de datos
     * @param string $table Tabla de destino
     * @return int Número de registros insertados
     * @throws \Doctrine\DBAL\Exception
     */
    protected function insertPrbRecordsBatch(array $batch, string $schema, string $table): int
    {
        if (empty($batch)) {
            return 0;
        }

        // Iniciar transacción
        $this->connection->beginTransaction();
        $inserted = 0;

        try {
            foreach ($batch as $record) {
                try {
                    // Asegurar que exista la partición para esta fecha
                    $this->ensurePartitionExists($record['start_time'], $table);

                    // Preparar campos y valores
                    $fields = array_keys($record);
                    $placeholders = array_fill(0, count($fields), '?');

                    // Consulta SQL con gestión de conflictos
                    $sql = sprintf(
                        'INSERT INTO %s.%s (%s) VALUES (%s) ON CONFLICT (start_time, ne_name, cell_id) DO UPDATE SET 
                    prb_dl_used_avg = EXCLUDED.prb_dl_used_avg,
                    prb_ul_used_avg = EXCLUDED.prb_ul_used_avg,
                    file_id = EXCLUDED.file_id',
                        $schema,
                        $table,
                        implode(', ', $fields),
                        implode(', ', $placeholders)
                    );

                    // Ejecutar consulta
                    $this->connection->executeStatement($sql, array_values($record));
                    $inserted++;

                } catch (Exception $e) {
                    $this->logger->error('Error inserting PRB record', [
                        'error' => $e->getMessage(),
                        'record' => json_encode($record)
                    ]);
                    // Continuar con el siguiente registro
                }
            }

            // Confirmar transacción
            $this->connection->commit();

        } catch (\Doctrine\DBAL\Exception|Exception $e) {
            // Revertir transacción en caso de error
            $this->connection->rollBack();
            $this->logger->error('PRB transaction failed', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }

        return $inserted;
    }


    /**
     * Procesa un archivo CSV de Throughput
     *
     * @param string $filePath Ruta al archivo
     * @param int $metadataId ID del registro de metadatos
     * @return array Estadísticas de procesamiento
     * @throws Exception
     */
    protected function processThroughputFile(string $filePath, int $metadataId): array
    {
        $startTime = microtime(true);
        $stats = [
            'records_total' => 0,
            'records_inserted' => 0,
            'records_error' => 0
        ];

        $this->logger->info('Processing Throughput file', [
            'file' => basename($filePath)
        ]);

        // Obtener configuración específica para Throughput
        $config = $this->config['throughput'] ?? [];
        $schema = $config['schema'] ?? 'huawei_lte';
        $table = $config['table'] ?? 'throughput_data';
        $batchSize = $config['batch_size'] ?? 1000;
        $fieldMap = $config['field_map'] ?? [];

        // Abrir el archivo
        $handle = @fopen($filePath, 'r');
        if ($handle === false) {
            throw new RuntimeException("Could not open file: $filePath");
        }

        try {
            // Variables para controlar el procesamiento del archivo
            $headers = null;
            $dataStarted = false;
            $batch = [];
            $line = 0;
            $recordsFound = false;

            // Analizar el archivo línea por línea
            while (($row = fgets($handle)) !== false) {
                $line++;

                // Limpieza básica
                $row = trim($row);
                if (empty($row)) continue;

                // Buscar la línea "Total X Records" para identificar inicio de datos
                if (preg_match('/^"Total (\d+) Records"$/', $row, $matches)) {
                    $recordsFound = true;
                    $this->logger->debug('Found records indication', [
                        'line' => $line,
                        'total_records' => $matches[1]
                    ]);
                    continue;
                }

                // La línea después de "Total X Records" contiene los encabezados
                if ($recordsFound && $headers === null) {
                    // Parsear encabezados (eliminar comillas y dividir por comas)
                    $headers = str_getcsv($row);
                    $this->logger->debug('Found headers', [
                        'line' => $line,
                        'headers' => $headers
                    ]);
                    continue;
                }

                // Si ya tenemos encabezados, estamos en los datos
                if ($headers !== null) {
                    $dataStarted = true;
                    $data = str_getcsv($row);

                    // Verificar que el número de elementos coincida con los encabezados
                    if (count($data) !== count($headers)) {
                        $this->logger->warning('Mismatched columns', [
                            'line' => $line,
                            'expected' => count($headers),
                            'found' => count($data)
                        ]);
                        $stats['records_error']++;
                        continue;
                    }

                    $stats['records_total']++;

                    try {
                        // Mapear datos a estructura de base de datos
                        $record = [];
                        $cellString = '';  // Variable para almacenar la cadena completa del campo Cell

                        foreach ($headers as $index => $header) {
                            if (isset($fieldMap[$header]) && array_key_exists($index, $data)) {
                                $fieldName = $fieldMap[$header];
                                $value = $data[$index];

                                // Procesar tipos específicos
                                switch ($fieldName) {
                                    case 'starttime': // Cambiado de start_time a starttime
                                        // Convertir fecha/hora
                                        $value = date('Y-m-d H:i:s', strtotime($value));
                                        break;
                                    case 'per': // Cambiado de period_minutes a per
                                        // Convertir a número
                                        $value = is_numeric($value) ? (int)$value : 0;
                                        break;
                                    case 'enb_fn_name': // El campo que contiene la cadena completa
                                        // Guardar la cadena completa para procesarla después
                                        $cellString = $value;

                                        // No agregar el campo enb_fn_name aún, lo haremos después
                                        continue 2; // Saltar a la siguiente iteración del bucle foreach

                                    case 'local_cellid': // Nuevo campo
                                        // Convertir a entero
                                        $value = !empty($value) && is_numeric($value) ? (int)$value : null;
                                        break;
                                    // Todos los campos de throughput (renombrados a thrp_*)
                                    case (strpos($fieldName, 'thrp_') === 0):
                                        // Convertir a entero para campos de bits
                                        // Manejar valores especiales como "NIL"
                                        if ($value === 'NIL' || $value === '"NIL"') {
                                            $value = 0;
                                        } else {
                                            $value = is_numeric($value) ? (int)$value : 0;
                                        }
                                        break;
                                }

                                $record[$fieldName] = $value;
                            }
                        }

                        // Procesar la cadena de cell_string para extraer los valores
                        // Formato esperado: "eNodeB Function Name=QUILLA, Local Cell ID=0, Cell Name=QUILLA_1, eNodeB ID=1, Cell FDD TDD indication=CELL_TDD"
                        if (!empty($cellString)) {
                            // Extraer valores con expresiones regulares
                            $pattern = '/([^=,]+)=([^,]+)(?:,|$)/';
                            if (preg_match_all($pattern, $cellString, $matches, PREG_SET_ORDER)) {
                                foreach ($matches as $match) {
                                    $key = trim($match[1]);
                                    $val = trim($match[2]);

                                    switch ($key) {
                                        case 'eNodeB Function Name':
                                            $record['enb_fn_name'] = $val;
                                            break;
                                        case 'Local Cell ID':
                                            $record['local_cellid'] = (int)$val;
                                            break;
                                        case 'Cell Name':
                                            $record['cellname'] = $val;
                                            break;
                                        case 'eNodeB ID':
                                            $record['enb_id'] = $val;
                                            break;
                                        case 'Cell FDD TDD indication':
                                            $record['cell_indication'] = $val;
                                            break;
                                    }
                                }
                            } else {
                                // Si no podemos extraer los valores, usar el valor original como enb_fn_name
                                $record['enb_fn_name'] = $cellString;
                            }
                        }

                        // Agregar ID de metadatos
                        $record['file_id'] = $metadataId;

                        // Verificar que tengamos los campos necesarios para la clave única
                        if (!isset($record['enb_fn_name'])) {
                            $record['enb_fn_name'] = 'UNKNOWN'; // Valor por defecto si no se puede extraer
                        }

                        // Agregar al lote
                        $batch[] = $record;

                        // Procesar lote cuando alcanza el tamaño configurado
                        if (count($batch) >= $batchSize) {
                            $inserted = $this->insertThroughputRecordsBatch($batch, $schema, $table);
                            $stats['records_inserted'] += $inserted;
                            $batch = [];
                        }

                    } catch (Exception $e) {
                        $stats['records_error']++;
                        $this->logger->warning('Error processing row', [
                            'line' => $line,
                            'error' => $e->getMessage()
                        ]);
                    }
                }
            }

            // Procesar lote restante
            if (!empty($batch)) {
                $inserted = $this->insertThroughputRecordsBatch($batch, $schema, $table);
                $stats['records_inserted'] += $inserted;
            }

            // Si no encontramos datos, lanzar error
            if (!$dataStarted) {
                throw new RuntimeException("Could not find data section in file");
            }

        } finally {
            // Cerrar el archivo
            fclose($handle);
        }

        $this->logger->info('Throughput file processing completed', [
            'total' => $stats['records_total'],
            'inserted' => $stats['records_inserted'],
            'errors' => $stats['records_error']
        ]);
        $this->logger->createLog('file_processing_complete', [
            'file' => basename($filePath),
            'file_type' => 'throughput',
            'metrics' => [
                'records_total' => $stats['records_total'],
                'records_inserted' => $stats['records_inserted'],
                'records_error' => $stats['records_error'],
                'processing_time' => round(microtime(true) - $startTime, 2) . ' segundos'
            ]
        ]);
        return $stats;
    }

    /**
     * Inserta un lote de registros de Throughput en la base de datos
     *
     * @param array $batch Registros a insertar
     * @param string $schema Esquema de la base de datos
     * @param string $table Tabla de destino
     * @return int Número de registros insertados
     * @throws \Doctrine\DBAL\Exception
     */
    protected function insertThroughputRecordsBatch(array $batch, string $schema, string $table): int
    {
        if (empty($batch)) {
            return 0;
        }

        // Iniciar transacción
        $this->connection->beginTransaction();
        $inserted = 0;

        try {
            foreach ($batch as $record) {
                try {
                    // Asegurar que exista la partición para esta fecha
                    // Nota: la columna ahora se llama 'starttime' en lugar de 'start_time'
                    $this->ensurePartitionExists($record['starttime'], $table);

                    // Preparar campos y valores
                    $fields = array_keys($record);
                    $placeholders = array_fill(0, count($fields), '?');

                    // Consulta SQL con gestión de conflictos
                    // Nota: las columnas de unicidad han cambiado a starttime, enb, enb_fn_name
                    $sql = sprintf(
                        'INSERT INTO %s.%s (%s) VALUES (%s) ON CONFLICT (starttime, enb, enb_fn_name) DO UPDATE SET 
                    thrp_dl = EXCLUDED.thrp_dl,
                    thrp_ul = EXCLUDED.thrp_ul,
                    file_id = EXCLUDED.file_id',
                        $schema,
                        $table,
                        implode(', ', $fields),
                        implode(', ', $placeholders)
                    );

                    // Ejecutar consulta
                    $this->connection->executeStatement($sql, array_values($record));
                    $inserted++;

                } catch (Exception $e) {
                    $this->logger->error('Error inserting Throughput record', [
                        'error' => $e->getMessage(),
                        'record' => json_encode($record)
                    ]);
                    // Continuar con el siguiente registro
                }
            }

            // Confirmar transacción
            $this->connection->commit();

        } catch (\Doctrine\DBAL\Exception|Exception $e) {
            // Revertir transacción en caso de error
            $this->connection->rollBack();
            $this->logger->error('Throughput transaction failed', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }

        return $inserted;
    }

    /**
     * Genera un nombre de archivo único concatenando el directorio de fecha con el nombre del archivo
     *
     * @param string $filePath Ruta completa al archivo
     * @return string Nombre único de archivo (formato: YYYYMMDD_kpi_huawei/filename.csv)
     */
    protected function getUniqueFilename(string $filePath): string
    {
        $filename = basename($filePath);
        $parentDir = basename(dirname($filePath));

        // Si el directorio padre tiene el formato esperado (YYYYMMDD_kpi_huawei)
        if (preg_match('/^\d{8}_kpi_huawei$/', $parentDir)) {
            return $parentDir . '/' . $filename;
        }

        // Si no tiene el formato esperado, usar solo el nombre del archivo
        return $filename;
    }


    /**
     * Sobrescribe el método del trait para verificar si un archivo ya fue procesado
     * Usa nombre único que incluye el directorio para evitar duplicados
     *
     * @param string $filename Nombre del archivo o ruta completa
     * @return bool True si el archivo ya fue procesado, false de lo contrario
     */
    protected function isFileAlreadyProcessed(string $filename): bool
    {
        $schema = $this->config['schema'] ?? 'huawei_lte';
        $table = $this->config['metadata_table'] ?? 'lte_files_metadata';

        // Si tenemos una ruta completa, obtener el nombre único
        if ($this->currentFilePath) {
            $uniqueFilename = $this->getUniqueFilename($this->currentFilePath);
        } else {
            // Si solo tenemos el nombre del archivo, usarlo directamente
            $uniqueFilename = $filename;
        }

        $this->logger->debug('Verificando si el archivo ya fue procesado', [
            'file' => $filename,
            'unique_filename' => $uniqueFilename,
            'schema' => $schema,
            'table' => $table
        ]);

        try {
            $sql = "SELECT COUNT(*) FROM {$schema}.{$table} 
                WHERE filename = :filename AND status = 'success'";

            $count = $this->connection->fetchOne($sql, ['filename' => $uniqueFilename]);
            return (int)$count > 0;
        } catch (Exception $e) {
            $this->logger->error('Error verificando estado de procesamiento', [
                'file' => $uniqueFilename,
                'error' => $e->getMessage()
            ]);
            // En caso de error, asumimos que no está procesado para intentar de nuevo
            return false;
        }
    }

    /**
     * Sobrescribe el método isFileAlreadyProcessed del DirectoryScannerTrait
     * para usar nuestra implementación que considera el directorio
     *
     * @param string $filename Nombre del archivo
     * @return bool True si el archivo ya fue procesado
     */
    protected function isFileAlreadyProcessedByScanner(string $filename): bool
    {
        // Para el scanner, permitimos siempre que procese y la verificación real
        // se hará en processFile donde tenemos acceso a la ruta completa
        return false;
    }


    /**
     * Registra los metadatos de un archivo antes de procesarlo
     * Usa nombre único que incluye el directorio para evitar duplicados
     *
     * @param string $filename Nombre del archivo
     * @param string $fileDate Fecha del archivo (formato YYYYMMDD)
     * @param int $fileSize Tamaño del archivo en bytes
     * @param string|null $md5Hash Hash MD5 del archivo (opcional)
     * @return int ID del registro de metadatos
     */
    protected function registerFileMetadata(
        string  $filename,
        string  $fileDate,
        int     $fileSize,
        ?string $md5Hash = null
    ): int
    {
        $schema = $this->config['schema'] ?? 'huawei_lte';
        $table = $this->config['metadata_table'] ?? 'lte_files_metadata';

        // Generar nombre único que incluya el directorio
        $uniqueFilename = $this->getUniqueFilename($this->currentFilePath);

        // Formatear fecha YYYYMMDD a YYYY-MM-DD si es necesario
        if (preg_match('/^\d{8}$/', $fileDate)) {
            $formattedDate = substr($fileDate, 0, 4) . '-' .
                substr($fileDate, 4, 2) . '-' .
                substr($fileDate, 6, 2);
        } else {
            $formattedDate = $fileDate;
        }

        // SQL base para la inserción
        $sql = "INSERT INTO {$schema}.{$table} (filename, file_date, file_size, status";

        // Valores base para la inserción
        $values = "(:filename, :file_date, :file_size, 'processing'";

        // Parámetros para la consulta
        $params = [
            'filename' => $uniqueFilename,  // Usar el nombre único que incluye el directorio
            'file_date' => $formattedDate,
            'file_size' => $fileSize
        ];

        // Añadir MD5 hash si está disponible
        if ($md5Hash !== null) {
            $sql .= ", md5_hash";
            $values .= ", :md5_hash";
            $params['md5_hash'] = $md5Hash;
        }

        // Completar la consulta
        $sql .= ") VALUES " . $values . ") RETURNING id";

        try {
            $id = $this->connection->fetchOne($sql, $params);
            $this->logger->info('File metadata registered', [
                'file' => $uniqueFilename,
                'id' => (int)$id
            ]);
            return (int)$id;
        } catch (Exception $e) {
            $this->logger->error('Error registering file metadata', [
                'file' => $uniqueFilename,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }


}