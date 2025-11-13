<?php

namespace Huawei\Traits;

use Exception;

/**
 * Trait FileMetadataTrait
 *
 * Provee funcionalidad común para la gestión de metadatos de archivos procesados.
 * Compatible con la estructura estandarizada de tablas de metadatos.
 */
trait FileMetadataTrait
{
    /**
     * Verifica si un archivo ya ha sido procesado exitosamente
     *
     * @param string $filename Nombre del archivo
     * @return bool True si el archivo ya fue procesado, false de lo contrario
     */
    protected function isFileAlreadyProcessed(string $filename): bool
    {
        $schema = $this->config['schema'] ?? 'public';
        $table = $this->config['metadata_table'] ?? 'metadata_files';

        $sql = "SELECT COUNT(*) FROM {$schema}.{$table} 
                WHERE filename = :filename AND status = 'success'";

        try {
            $count = $this->connection->fetchOne($sql, ['filename' => $filename]);
            return (int)$count > 0;
        } catch (Exception $e) {
            $this->logger->error('Error checking processed status', [
                'file' => $filename,
                'error' => $e->getMessage()
            ]);
            // En caso de error, asumimos que no está procesado para intentar de nuevo
            return false;
        }
    }

    /**
     * Registra los metadatos de un archivo antes de procesarlo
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
        $schema = $this->config['schema'] ?? 'public';
        $table = $this->config['metadata_table'] ?? 'metadata_files';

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
            'filename' => $filename,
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
                'file' => $filename,
                'id' => (int)$id
            ]);
            return (int)$id;
        } catch (Exception $e) {
            $this->logger->error('Error registering file metadata', [
                'file' => $filename,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Actualiza los metadatos del archivo después del procesamiento
     *
     * @param int $id ID del registro de metadatos
     * @param string $status Estado de procesamiento ('success', 'error', etc.)
     * @param int $recordsTotal Total de registros en el archivo
     * @param int $recordsInserted Registros insertados exitosamente
     * @param int $recordsError Registros con error
     * @param float $processingTime Tiempo de procesamiento en segundos
     * @param string|null $errorMessage Mensaje de error (si hubo alguno)
     */
    protected function updateFileMetadata(
        int     $id,
        string  $status,
        int     $recordsTotal,
        int     $recordsInserted,
        int     $recordsError,
        float   $processingTime,
        ?string $errorMessage = null
    ): void
    {
        $schema = $this->config['schema'] ?? 'public';
        $table = $this->config['metadata_table'] ?? 'metadata_files';

        $sql = "UPDATE {$schema}.{$table} SET 
                status = :status, 
                records_total = :records_total,
                records_inserted = :records_inserted,
                records_error = :records_error,
                processing_time_seconds = :processing_time,
                error_message = :error_message
                WHERE id = :id";

        $params = [
            'id' => $id,
            'status' => $status,
            'records_total' => $recordsTotal,
            'records_inserted' => $recordsInserted,
            'records_error' => $recordsError,
            'processing_time' => $processingTime,
            'error_message' => $errorMessage
        ];

        try {
            $this->connection->executeStatement($sql, $params);

            $this->logger->info('File metadata updated', [
                'id' => $id,
                'status' => $status,
                'records_total' => $recordsTotal,
                'records_inserted' => $recordsInserted,
                'processing_time' => $processingTime
            ]);
        } catch (Exception $e) {
            $this->logger->error('Error updating file metadata', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);
        }
    }
}