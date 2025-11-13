<?php

namespace Huawei\Traits;

use DateTime;
use Exception;
use RuntimeException;

trait CsvProcessorTrait
{
    /**
     * Procesa un archivo CSV con inserción por lotes
     *
     * @param string $csvFile Ruta al archivo CSV
     * @param array $fieldMap Mapeo entre campos CSV y columnas de base de datos
     * @param int|null $metadataId ID de referencia a la tabla de metadatos (opcional)
     * @return array Estadísticas de procesamiento
     */
    protected function processCsvFile(string $csvFile, array $fieldMap, ?int $metadataId = null): array
    {
        $startTime = microtime(true);
        $csvFilename = basename($csvFile);

        $this->logger->info('Procesando archivo CSV', [
            'file' => $csvFilename
        ]);

        // Estadísticas de procesamiento
        $stats = [
            'records_total' => 0,
            'records_inserted' => 0,
            'records_error' => 0,
            'processing_time' => 0
        ];

        // Abrir el archivo CSV
        $handle = fopen($csvFile, 'r');
        if ($handle === false) {
            throw new RuntimeException("No se pudo abrir el archivo: $csvFile");
        }

        // Leer la fila de encabezado
        $headers = fgetcsv($handle);
        if ($headers === false) {
            fclose($handle);
            throw new RuntimeException("Archivo CSV vacío o inválido: $csvFile");
        }

        // Preparar procesamiento por lotes
        $batch = [];
        $batchSize = $this->config['batch_size'] ?? 1000;

        // Procesar filas de datos
        while (($row = fgetcsv($handle)) !== false) {
            $stats['records_total']++;

            try {
                // Mapear fila CSV a registro de base de datos
                $record = $this->mapCsvRowToRecord($headers, $row, $fieldMap, $metadataId);

                // Añadir al lote
                $batch[] = $record;

                // Insertar cuando se alcance el tamaño del lote
                if (count($batch) >= $batchSize) {
                    $this->insertBatch($batch);
                    $stats['records_inserted'] += count($batch);
                    $batch = [];

                    // Registrar progreso en intervalos
                    if ($stats['records_total'] % ($batchSize * 5) === 0) {
                        $this->logger->info('Progreso de procesamiento', [
                            'file' => $csvFilename,
                            'processed' => $stats['records_total'],
                            'inserted' => $stats['records_inserted']
                        ]);
                    }
                }
            } catch (Exception $e) {
                $stats['records_error']++;
                $this->logger->warning('Error procesando fila', [
                    'file' => $csvFilename,
                    'row' => $stats['records_total'],
                    'error' => $e->getMessage()
                ]);
            }
        }

        // Insertar registros restantes
        if (!empty($batch)) {
            try {
                $this->insertBatch($batch);
                $stats['records_inserted'] += count($batch);
            } catch (Exception $e) {
                $stats['records_error'] += count($batch);
                $this->logger->error('Error en inserción final del lote', [
                    'file' => $csvFilename,
                    'error' => $e->getMessage()
                ]);
            }
        }

        fclose($handle);

        // Calcular tiempo de procesamiento
        $stats['processing_time'] = round(microtime(true) - $startTime, 2);

        // Registrar estadísticas finales
        $this->logger->createLog('file_processing_complete', [
            'file' => $csvFilename,
            'metrics' => ['records_total' => $stats['records_total'],
                'records_inserted' => $stats['records_inserted'],
                'records_error' => $stats['records_error'],
                'processing_time' => $stats['processing_time'] . ' segundos']
        ]);


        return $stats;
    }

    /**
     * Mapea una fila CSV a un registro de base de datos usando un mapa de campos
     *
     * @param array $headers Encabezados del CSV
     * @param array $row Fila de datos del CSV
     * @param array $fieldMap Mapeo de campos CSV a columnas de BD
     * @param int|null $metadataId ID de referencia a metadatos
     * @return array Registro mapeado listo para inserción
     */
    protected function mapCsvRowToRecord(
        array $headers,
        array $row,
        array $fieldMap,
        ?int  $metadataId = null
    ): array
    {
        $record = [];

        // Mapear valores del CSV a columnas de base de datos
        foreach ($headers as $index => $header) {
            if (isset($fieldMap[$header]) && array_key_exists($index, $row)) {
                $fieldName = $fieldMap[$header];
                $value = $row[$index];

                // Convertir campos especiales según su tipo
                switch (true) {
                    // Conversión de timestamps
                    case strpos($fieldName, 'date') !== false ||
                        strpos($fieldName, 'time') !== false:
                        $value = !empty($value) ? $this->parseDate($value) : null;
                        break;

                    // Conversión de enteros
                    case strpos($fieldName, 'id') !== false ||
                        strpos($fieldName, 'count') !== false ||
                        strpos($fieldName, 'number') !== false:
                        $value = !empty($value) ? (int)$value : null;
                        break;

                    // Conversión de flotantes
                    case strpos($fieldName, 'rate') !== false ||
                        strpos($fieldName, 'amount') !== false:
                        $value = !empty($value) ? (float)$value : null;
                        break;
                }

                $record[$fieldName] = $value;
            }
        }

        // Añadir ID de referencia a metadatos si se proporciona
        if ($metadataId !== null) {
            $metadataField = $this->config['metadata_reference_field'] ?? 'file_id';
            $record[$metadataField] = $metadataId;
        }

        return $record;
    }

    /**
     * Convierte una cadena de fecha al formato de base de datos
     *
     * @param string $dateStr Cadena de fecha a convertir
     * @return string|null Fecha formateada o null si no se puede convertir
     */
    protected function parseDate(string $dateStr): ?string
    {
        try {
            $format = $this->config['date_format'] ?? 'Y-m-d H:i:s';
            $date = new DateTime($dateStr);
            return $date->format($format);
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Inserta un lote de registros en la base de datos
     *
     * @param array $batch Lote de registros a insertar
     * @throws Exception si ocurre un error durante la inserción
     */
    protected function insertBatch(array $batch): void
    {
        if (empty($batch)) {
            return;
        }

        $schema = $this->config['schema'] ?? 'public';
        $table = $this->config['table'] ?? 'data';

        // Obtener nombres de columnas del primer registro
        $columns = array_keys($batch[0]);
        $columnsSql = implode(', ', $columns);

        // Crear marcadores de posición
        $placeholders = [];
        foreach ($columns as $column) {
            $placeholders[] = ':' . $column;
        }
        $placeholdersSql = implode(', ', $placeholders);

        $sql = "INSERT INTO {$schema}.{$table} ({$columnsSql}) VALUES ({$placeholdersSql})";

        $this->connection->beginTransaction();

        try {
            $stmt = $this->connection->prepare($sql);

            foreach ($batch as $record) {
                // Sanitizar valores nulos o vacíos
                foreach ($record as $key => $value) {
                    if ($value === '') {
                        $record[$key] = null;
                    }
                }

                $this->connection->executeStatement($sql, $record);
            }

            $this->connection->commit();

            // Registrar inserción exitosa
            $this->logger->debug('Lote insertado correctamente', [
                'count' => count($batch),
                'table' => "{$schema}.{$table}"
            ]);
        } catch (Exception $e) {
            $this->connection->rollBack();

            // Registrar error de inserción
            $this->logger->error('Error insertando lote', [
                'count' => count($batch),
                'table' => "{$schema}.{$table}",
                'error' => $e->getMessage()
            ]);

            // Verificar si es un error de partición
            if (strpos($e->getMessage(), 'partition') !== false) {
                $this->logger->error('Error de partición detectado', [
                    'hint' => 'La partición puede no existir para este rango de fechas'
                ]);
            }

            throw $e;
        }
    }
}