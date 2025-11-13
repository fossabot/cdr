<?php

namespace Huawei\Traits;

use Exception;
use RuntimeException;

/**
 * Trait FileProcessorTrait
 *
 * Provee funcionalidad común para el procesamiento de archivos.
 * Incluye manejo de directorios, movimiento de archivos y escaneo de archivos por procesar.
 */
trait FileProcessorTrait
{
    /**
     * Procesa archivos para una fecha específica o todos los disponibles
     *
     * @param string|null $date Fecha en formato YYYYMMDD (opcional)
     * @return array Estadísticas de procesamiento
     */
    public function processFiles(?string $date = null): array
    {
        $startTime = microtime(true);
        $sourceDir = $this->config['source_directory'];

        // Si se proporciona fecha, agregar al path según el formato específico
        if ($date) {
            $dirSuffix = $this->getDirectorySuffix();
            $sourceDir .= DIRECTORY_SEPARATOR . $date . $dirSuffix;
        }

        $this->logger->info('Iniciando procesamiento de archivos', [
            'directory' => $sourceDir,
            'date' => $date,
            'type' => $this->getProcessorType()
        ]);

        // Verificar/crear particiones si el método está disponible
        if (method_exists($this, 'ensurePartitionsExist')) {
            $this->ensurePartitionsExist();
        }

        // Estadísticas de procesamiento
        $stats = [
            'files_processed' => 0,
            'files_error' => 0,
            'records_total' => 0,
            'records_inserted' => 0,
            'records_error' => 0,
            'processing_time' => 0
        ];

        // Obtener lista de archivos a procesar
        $files = $this->getFilesToProcess($sourceDir);

        foreach ($files as $file) {
            try {
                $fileStats = $this->processFile($file);

                // Actualizar estadísticas globales
                $stats['files_processed']++;
                $stats['records_total'] += $fileStats['records_total'];
                $stats['records_inserted'] += $fileStats['records_inserted'];
                $stats['records_error'] += $fileStats['records_error'];

            } catch (Exception $e) {
                $stats['files_error']++;
                $this->logger->error('Error al procesar archivo', [
                    'file' => basename($file),
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }

        // Calcular tiempo total de procesamiento
        $stats['processing_time'] = round(microtime(true) - $startTime, 2);

        $this->logger->createLog('server_processing_complete', [
            'type' => $this->getProcessorType(),
            'metrics' => ['files_processed' => $stats['files_processed'],
                'files_error' => $stats['files_error'],
                'records_total' => $stats['records_total'],
                'records_inserted' => $stats['records_inserted'],
                'records_error' => $stats['records_error'],
                'processing_time' => $stats['processing_time']]
        ]);


        return $stats;
    }

    /**
     * Obtiene el sufijo de directorio para construcción de rutas basadas en fecha
     *
     * @return string Sufijo del directorio
     */
    protected function getDirectorySuffix(): string
    {
        // Las clases que implementen el trait deben sobrescribir este método
        // Por defecto, no se agrega sufijo
        return '';
    }

    /**
     * Obtiene el tipo de procesador para logs
     *
     * @return string Tipo de procesador
     */
    protected function getProcessorType(): string
    {
        // Las clases que implementen el trait deben sobrescribir este método
        // Para identificar mejor los mensajes de log
        return 'generic';
    }

    /**
     * Obtiene la lista de archivos a procesar en un directorio
     *
     * @param string $directory Directorio a escanear
     * @return array Lista de rutas completas a archivos
     */
    protected function getFilesToProcess(string $directory): array
    {
        $files = [];
        $pattern = $this->getFilePattern();

        if (!is_dir($directory)) {
            $this->logger->warning('El directorio no existe', ['directory' => $directory]);
            return $files;
        }

        foreach (scandir($directory) as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $filePath = $directory . DIRECTORY_SEPARATOR . $file;

            if (is_file($filePath) && preg_match($pattern, $file)) {
                $files[] = $filePath;
            }
        }

        $this->logger->info('Archivos encontrados para procesar', [
            'count' => count($files),
            'directory' => $directory,
            'pattern' => $pattern
        ]);

        return $files;
    }

    /**
     * Obtiene el patrón de expresión regular para filtrar archivos
     *
     * @return string Patrón regex
     */
    protected function getFilePattern(): string
    {
        // Por defecto, usar el patrón de la configuración o un patrón genérico
        return $this->config['file_pattern'] ?? '/\.(csv|txt|dat)$/';
    }

    /**
     * Mueve un archivo al directorio de procesados
     *
     * @param string $filePath Ruta completa al archivo
     * @throws RuntimeException si no se puede mover el archivo
     */
    protected function moveFileToProcessed(string $filePath): void
    {
        $processedDir = $this->config['processed_directory'] ?? dirname($filePath) . DIRECTORY_SEPARATOR . 'processed';

        // Crear directorio si no existe
        if (!is_dir($processedDir) && !mkdir($processedDir, 0755, true)) {
            throw new RuntimeException("No se pudo crear el directorio de procesados: {$processedDir}");
        }

        $targetPath = $processedDir . DIRECTORY_SEPARATOR . basename($filePath);

        if (!rename($filePath, $targetPath)) {
            throw new RuntimeException("No se pudo mover el archivo al directorio de procesados: {$filePath}");
        }

        $this->logger->debug('Archivo movido a directorio de procesados', [
            'file' => basename($filePath),
            'target_dir' => $processedDir
        ]);
    }

    /**
     * Mueve un archivo al directorio de errores
     *
     * @param string $filePath Ruta completa al archivo
     * @throws RuntimeException si no se puede mover el archivo
     */
    protected function moveFileToError(string $filePath): void
    {
        $errorDir = $this->config['error_directory'] ?? dirname($filePath) . DIRECTORY_SEPARATOR . 'error';

        // Crear directorio si no existe
        if (!is_dir($errorDir) && !mkdir($errorDir, 0755, true)) {
            throw new RuntimeException("No se pudo crear el directorio de errores: {$errorDir}");
        }

        $targetPath = $errorDir . DIRECTORY_SEPARATOR . basename($filePath);

        if (!rename($filePath, $targetPath)) {
            throw new RuntimeException("No se pudo mover el archivo al directorio de errores: {$filePath}");
        }

        $this->logger->debug('Archivo movido a directorio de errores', [
            'file' => basename($filePath),
            'target_dir' => $errorDir
        ]);
    }
}