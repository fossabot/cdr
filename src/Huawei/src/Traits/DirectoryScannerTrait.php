<?php

namespace Huawei\Traits;

use Exception;

/**
 * Trait DirectoryScannerTrait
 *
 * Proporciona funcionalidad para escanear directorios en busca de archivos pendientes de procesar
 * basándose en patrones configurables y verificando contra registros de metadatos.
 *
 * @package Core\Traits
 */
trait DirectoryScannerTrait
{
    /**
     * Escanea el sistema de archivos en busca de archivos pendientes de procesar
     *
     * @param int $daysBack Número de días hacia atrás para buscar (para directorios con fechas)
     * @param string|null $specificDate Fecha específica en formato YYYYMMDD para limitar la búsqueda
     * @return array Lista de rutas completas a archivos pendientes de procesar
     */
    public function scanForPendingFiles(int $daysBack = 7, ?string $specificDate = null): array
    {
        $pendingFiles = [];
        $baseDirectory = $this->config['source_directory'] ?? null;

        if (!$baseDirectory || !is_dir($baseDirectory)) {
            $this->logger->warning('Directorio base no disponible', [
                'directory' => $baseDirectory,
                'type' => $this->getProcessorType()
            ]);
            return $pendingFiles;
        }

        // Si se proporciona una fecha específica, usar solo ese directorio
        if ($specificDate) {
            // Verificar si hay un patrón de directorio o sufijo configurado
            $dirPattern = $this->config['directory_pattern'] ?? null;
            $dirSuffix = $this->getDirectorySuffix();

            if ($dirPattern) {
                // Construir el directorio basado en la expresión regular del pattern
                // Aquí manejamos casos como /^\d{8}_CDR_eAPP$/ reemplazando con la fecha específica
                $dateDir = $baseDirectory . DIRECTORY_SEPARATOR . $specificDate . $dirSuffix;
                if (is_dir($dateDir)) {
                    $dateFiles = $this->findPendingFilesInDirectory($dateDir);
                    $pendingFiles = array_merge($pendingFiles, $dateFiles);
                }
            } else {
                // Sin patrón específico, buscar archivos directamente en el directorio base
                // que correspondan con la fecha proporcionada
                $pendingFiles = $this->findPendingFilesInDirectory($baseDirectory, $specificDate);
            }
        } else {
            // Sin fecha específica, escanear el directorio base primero
            $baseDirectoryFiles = $this->findPendingFilesInDirectory($baseDirectory);
            $pendingFiles = array_merge($pendingFiles, $baseDirectoryFiles);

            // Si está configurado para buscar en subdirectorios de fecha
            if (isset($this->config['scan_date_subdirectories']) && $this->config['scan_date_subdirectories']) {
                // Escanear subdirectorios por fechas
                $pendingFiles = array_merge(
                    $pendingFiles,
                    $this->scanDateSubdirectories($baseDirectory, $daysBack)
                );
            }
        }

        // Ordenar archivos: primero INSERT, después UPDATE
        $insertFiles = [];
        $updateFiles = [];

        foreach ($pendingFiles as $file) {
            $modTime = filemtime($file);
            if ($modTime !== false && (time() - $modTime) < 65) {
                // Saltar archivos modificados hace menos de 70 segundos
                $this->logger->debug('Archivo omitido por margen de seguridad', [
                    'file' => $file,
                    'seconds_old' => time() - $modTime
                ]);
                continue;
            }


            $filename = basename($file);
            if (str_contains($filename, 'updat')) {
                $updateFiles[] = $file;
            } else {
                $insertFiles[] = $file;
            }
        }

        // Combinar en el orden correcto: inserts primero, updates después
        $orderedFiles = array_merge($insertFiles, $updateFiles);

        $this->logger->createLog('completed_directory_scan', [
            'type' => $this->getProcessorType(),
            'files_found' => count($orderedFiles),
            'insert_files' => count($insertFiles),
            'update_files' => count($updateFiles)
        ]);

        return $orderedFiles;
    }

    /**
     * Obtiene el tipo de procesador para mensajes de log
     *
     * @return string Identificador del tipo de procesador
     */
    protected function getProcessorType(): string
    {
        return 'generic_scanner';
    }

    /**
     * Obtiene el sufijo de directorio para directorios con formato de fecha
     *
     * @return string Sufijo del directorio
     */
    protected function getDirectorySuffix(): string
    {
        return $this->config['directory_suffix'] ?? '';
    }

    /**
     * Encuentra archivos pendientes de procesar en un directorio específico
     *
     * @param string $directory Directorio a escanear
     * @param string|null $dateFilter Filtrar archivos por fecha en el nombre (YYYYMMDD)
     * @return array Lista de archivos pendientes
     */
    protected function findPendingFilesInDirectory(string $directory, ?string $dateFilter = null): array
    {
        $pendingFiles = [];
        $filePattern = $this->getFilePattern();

        if (!is_dir($directory)) {
            $this->logger->warning('Directorio no existente', [
                'directory' => $directory
            ]);
            return $pendingFiles;
        }

        // Determinar si necesitamos extraer primero archivos comprimidos
        $archivePattern = $this->config['archive_pattern'] ?? null;

        // Primero procesar archivos comprimidos si está configurado
        if ($archivePattern && method_exists($this, 'extractArchives')) {
            $this->extractArchives($directory, $archivePattern);
        }

        foreach (scandir($directory) as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $filePath = $directory . DIRECTORY_SEPARATOR . $file;

            if (is_file($filePath) && preg_match($filePattern, $file)) {
                // Si se proporciona filtro de fecha, verificar que el archivo contenga esa fecha
                if ($dateFilter && !$this->fileMatchesDateFilter($file, $dateFilter)) {
                    continue;
                }

                // Verificar si el archivo ya fue procesado exitosamente
                if (!$this->isFileAlreadyProcessed($file)) {
                    $pendingFiles[] = $filePath;
                } else {
                    $this->logger->debug('Archivo ya procesado, omitiendo', [
                        'file' => $file
                    ]);
                }
            }
        }

        $this->logger->info('Archivos pendientes encontrados', [
            'directory' => $directory,
            'count' => count($pendingFiles)
        ]);

        return $pendingFiles;
    }

    /**
     * Obtiene el patrón de expresión regular para filtrar archivos
     *
     * @return string Patrón regex para archivos
     */
    protected function getFilePattern(): string
    {
        return $this->config['file_pattern'] ?? '/\.(csv|txt|dat)$/';
    }

    /**
     * Verifica si un archivo coincide con un filtro de fecha específico
     *
     * @param string $filename Nombre del archivo
     * @param string $dateFilter Fecha en formato YYYYMMDD
     * @return bool True si coincide con el filtro
     */
    protected function fileMatchesDateFilter(string $filename, string $dateFilter): bool
    {
        $datePattern = $this->config['file_date_pattern'] ?? '/(\d{8})/';

        if (preg_match($datePattern, $filename, $matches)) {
            return $matches[1] === $dateFilter;
        }

        // Si no hay coincidencia de patrón de fecha o no se configura
        // usar verificación simple de contención
        return strpos($filename, $dateFilter) !== false;
    }

    /**
     * Verifica si un archivo ya ha sido procesado exitosamente
     * Este método debe ser implementado en otro trait o en la clase
     *
     * @param string $filename Nombre del archivo
     * @return bool True si el archivo ya fue procesado
     */
    protected function isFileAlreadyProcessed(string $filename): bool
    {
        // Esta implementación debe ser sobrescrita por otro trait o la clase
        // que implemente este trait o implementarse en FileMetadataTrait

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
     * Escanea subdirectorios con formato de fecha
     *
     * @param string $baseDirectory Directorio base
     * @param int $daysBack Número de días hacia atrás para buscar
     * @return array Lista de archivos pendientes
     */
    protected function scanDateSubdirectories(string $baseDirectory, int $daysBack): array
    {
        $pendingFiles = [];
        $dirPattern = $this->config['directory_pattern'] ?? '/^\d{8}.*$/';
        $dirSuffix = $this->getDirectorySuffix();

        // Buscar directorios por formato de fecha
        for ($i = 0; $i < $daysBack; $i++) {
            $dateStr = date('Ymd', strtotime("-{$i} days"));
            $targetDir = $baseDirectory . DIRECTORY_SEPARATOR . $dateStr . $dirSuffix;

            if (is_dir($targetDir)) {
                $this->logger->debug('Escaneando directorio de fecha', [
                    'directory' => $targetDir
                ]);

                $dateDirectoryFiles = $this->findPendingFilesInDirectory($targetDir);
                $pendingFiles = array_merge($pendingFiles, $dateDirectoryFiles);
            }
        }

        // Buscar también subdirectorios que coincidan con el patrón
        if (isset($this->config['scan_all_subdirs']) && $this->config['scan_all_subdirs']) {
            foreach (scandir($baseDirectory) as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }

                $path = $baseDirectory . DIRECTORY_SEPARATOR . $item;

                if (is_dir($path) && preg_match($dirPattern, $item)) {
                    $this->logger->debug('Escaneando subdirectorio que coincide con patrón', [
                        'directory' => $path,
                        'pattern' => $dirPattern
                    ]);

                    $subDirFiles = $this->findPendingFilesInDirectory($path);
                    $pendingFiles = array_merge($pendingFiles, $subDirFiles);
                }
            }
        }

        return $pendingFiles;
    }
}