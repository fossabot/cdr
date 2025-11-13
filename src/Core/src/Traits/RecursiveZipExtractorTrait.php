<?php

declare(strict_types=1);

namespace Core\Traits;

use FilesystemIterator;
use Psr\Log\LoggerInterface;
use ZipArchive;

trait RecursiveZipExtractorTrait
{
    /**
     * Extrae recursivamente archivos ZIP y procesa los CSV que coinciden con los patrones
     *
     * @param string $filePath Ruta al archivo ZIP
     * @param array $csvPatterns Patrones para filtrar CSV (ej. ['vLteRbStatsCsv_', 'vLteRbPerQciStatsCsv_'])
     * @param callable $processCsvCallback Función para procesar cada CSV encontrado
     * @param int $maxDepth Profundidad máxima de recursión para evitar bucles infinitos
     * @param int $currentDepth Profundidad actual (no establecer manualmente)
     * @return array Estadísticas de procesamiento ['processed' => X, 'errors' => Y]
     */
    protected function extractAndProcessRecursively(
        string $filePath,
        array $csvPatterns,
        callable $processCsvCallback,
        int $maxDepth = 5,
        int $currentDepth = 0
    ): array {
        // Añadido: Log inicial del proceso de extracción
        $this->logger->debug("Iniciando extracción recursiva", [
            'file' => basename($filePath),
            'depth' => $currentDepth,
            'max_depth' => $maxDepth,
            'patterns' => $csvPatterns
        ]);

        if ($currentDepth >= $maxDepth) {
            $this->logger->warning("Máxima profundidad de recursión alcanzada ({$maxDepth}) para {$filePath}");
            return ['processed' => 0, 'errors' => 1];
        }

        // Crear directorio temporal para esta extracción
        $tempDir = sys_get_temp_dir() . '/airspan_' . uniqid();
        if (!mkdir($tempDir, 0755, true)) {
            $this->logger->error("No se pudo crear directorio temporal: {$tempDir}");
            return ['processed' => 0, 'errors' => 1];
        }

        $stats = ['processed' => 0, 'errors' => 0, 'all_files' => []]; // Añadido: Lista para tracking

        try {
            // Abrir archivo ZIP
            $zip = new ZipArchive();
            $result = $zip->open($filePath);

            if ($result !== true) {
                $this->logger->error("No se pudo abrir el archivo ZIP: {$filePath} (Código: {$result})");
                return ['processed' => 0, 'errors' => 1];
            }

            // Añadido: Log del número de archivos en el ZIP
            $this->logger->debug("ZIP abierto correctamente", [
                'file' => basename($filePath),
                'num_files' => $zip->numFiles
            ]);

            // Registrar todos los nombres de archivos en el ZIP para depuración
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stats['all_files'][] = $zip->getNameIndex($i);
            }

            // Añadido: Log de todos los archivos encontrados en el ZIP
            $this->logger->debug("Archivos encontrados en el ZIP", [
                'file' => basename($filePath),
                'files' => $stats['all_files']
            ]);

            // Extraer todos los archivos
            $zip->extractTo($tempDir);
            $zip->close();

            // Procesar cada archivo extraído
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($tempDir, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );

            // Añadido: Contadores para archivos
            $csvCount = 0;
            $zipCount = 0;
            $matchedCsvCount = 0;

            foreach ($files as $file) {
                $path = $file->getRealPath();
                $filename = $file->getFilename();

                // Verificar si es un ZIP para procesar recursivamente
                if ($this->isZipFile($filename)) {
                    $zipCount++;
                    // Añadido: Log de ZIP anidado encontrado
                    $this->logger->debug("ZIP anidado encontrado", [
                        'parent_zip' => basename($filePath),
                        'nested_zip' => $filename,
                        'depth' => $currentDepth
                    ]);

                    $subStats = $this->extractAndProcessRecursively(
                        $path,
                        $csvPatterns,
                        $processCsvCallback,
                        $maxDepth,
                        $currentDepth + 1
                    );

                    $stats['processed'] += $subStats['processed'];
                    $stats['errors'] += $subStats['errors'];
                }
                // Verificar si es un CSV que coincide con algún patrón
                elseif (str_ends_with(strtolower($filename), '.csv')) {
                    $csvCount++;

                    if ($this->matchesCsvPatterns($filename, $csvPatterns)) {
                        $matchedCsvCount++;
                        // Añadido: Log de CSV que coincide con patrón
                        $this->logger->debug("CSV coincide con patrón", [
                            'file' => $filename,
                            'patterns' => array_filter($csvPatterns, fn($pattern) => str_starts_with($filename, $pattern))
                        ]);

                        try {
                            call_user_func($processCsvCallback, $path);
                            $stats['processed']++;
                        } catch (\Throwable $e) {
                            $this->logger->error("Error procesando CSV {$filename}: " . $e->getMessage(), [
                                'trace' => $e->getTraceAsString()
                            ]);
                            $stats['errors']++;
                        }
                    } else {
                        // Añadido: Log de CSV que NO coincide con patrón
                        $this->logger->debug("CSV no coincide con patrones", [
                            'file' => $filename,
                            'patterns' => $csvPatterns
                        ]);
                    }
                }
            }

            // Añadido: Log de estadísticas de archivos encontrados
            $this->logger->debug("Estadísticas de archivos procesados", [
                'file' => basename($filePath),
                'depth' => $currentDepth,
                'total_csv_files' => $csvCount,
                'matched_csv_files' => $matchedCsvCount,
                'zip_files' => $zipCount
            ]);

        } catch (\Throwable $e) {
            $this->logger->error("Error procesando ZIP {$filePath}: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            $stats['errors']++;
        } finally {
            // Limpiar directorio temporal
            $this->cleanupTempDir($tempDir);
        }

        // Añadido: Log de resumen del procesamiento
        $this->logger->debug("Finalizada extracción recursiva", [
            'file' => basename($filePath),
            'depth' => $currentDepth,
            'processed' => $stats['processed'],
            'errors' => $stats['errors']
        ]);

        return $stats;
    }

    /**
     * Determina si un archivo es ZIP basado en su extensión
     */
    protected function isZipFile(string $filename): bool
    {
        return (
            str_ends_with(strtolower($filename), '.zip') ||
            str_ends_with(strtolower($filename), '.csv.zip')
        );
    }

    /**
     * Verifica si el nombre del archivo coincide con alguno de los patrones
     */
    protected function matchesCsvPatterns(string $filename, array $patterns): bool
    {
        if (!str_ends_with(strtolower($filename), '.csv')) {
            return false;
        }

        foreach ($patterns as $pattern) {
            if (str_starts_with($filename, $pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Limpia un directorio temporal y sus contenidos
     */
    protected function cleanupTempDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($files as $file) {
            if ($file->isDir()) {
                rmdir($file->getRealPath());
            } else {
                unlink($file->getRealPath());
            }
        }

        rmdir($dir);
    }
}