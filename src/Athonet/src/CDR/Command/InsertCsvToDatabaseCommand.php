<?php

namespace Athonet\CDR\Command;

use Athonet\CDR\Interface\Repository\CdrProcesadoRepositoryInterface;
use Athonet\CDR\Service\CsvDatabaseProcessor;
use DateTime;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

class InsertCsvToDatabaseCommand extends Command
{
    private const string FEED_DIR = '/usr/local/DATA/FEED/';
    private Connection $connection;

    public function __construct(

        private readonly EntityManagerInterface          $entityManager,
        private readonly CdrProcesadoRepositoryInterface $repository,
        private readonly LoggerInterface                 $logger,
    )
    {
        parent::__construct('dolphin:cdr:insert-csv');
        $this->connection = $this->entityManager->getConnection();

    }

    protected function configure(): void
    {
        $this
            ->setDescription('Insert processed CSV files into the database')
            ->setHelp('This command processes CSV files and inserts their data into the database');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $startTime = microtime(true);
        $io = new SymfonyStyle($input, $output);
        $io->title('Starting CSV database insertion process');

        try {
            $stats = $this->processFiles($io);
            $this->logSummaryMetrics($stats, $startTime);
            $this->displayResults($io, $stats);
            return $stats['errors'] > 0 ? Command::FAILURE : Command::SUCCESS;
        } catch (Throwable $e) {
            $this->handleCriticalError($e, $io);
            return Command::FAILURE;
        }
    }

    private function processFiles(SymfonyStyle $io): array
    {
        $pendingFiles = $this->repository->findByEstado(1, 500);
        if (empty($pendingFiles)) {
            $io->info('No pending files to process');
            return ['processed' => 0, 'errors' => 0, 'totalRecords' => 0];
        }
        $processor = new CsvDatabaseProcessor(
            $this->connection,
            $this->logger
        );


        $io->progressStart(count($pendingFiles));
        $stats = ['processed' => 0, 'errors' => 0, 'totalRecords' => 0];
        foreach ($pendingFiles as $cdrFile) {
            // Añadir logging más detallado
            // $io->note("Procesando archivo: " . $cdrFile->getDescripcionCdr());
            try {
                $fileStats = $this->processSingleFile($cdrFile, $processor, $io);
                // Depuración de las estadísticas de cada archivo
                $stats['processed'] += $fileStats['processed'];
                $stats['errors'] += $fileStats['errors'];
                $stats['totalRecords'] += $fileStats['records'];
                $io->progressAdvance();
            } catch (Throwable $e) {
                $io->error("Error procesando archivo: " . $e->getMessage());
                $stats['errors']++;
            }
        }

        $io->progressFinish();

        // Depuración final de estadísticas


        return $stats;
    }

    // En InsertCsvToDatabaseCommand.php
    private function processSingleFile($cdrFile, CsvDatabaseProcessor $processor, SymfonyStyle $io): array
    {
        try {
            $csvFiles = $this->findAssociatedCsvFiles($cdrFile->getDescripcionCdr());

            if (empty($csvFiles)) {
                $io->info("No CSV files found for CDR {$cdrFile->getDescripcionCdr()}");
                throw new RuntimeException("No CSV files found for CDR {$cdrFile->getDescripcionCdr()}");
            }
            $this->updateFileStatus($cdrFile, 2);
            $totalStats = $this->processAssociatedCsvFiles($csvFiles, $cdrFile, $processor);
            // Iniciando inserción
            $this->updateFileCompletion($cdrFile, $totalStats);
            // CAMBIO CLAVE: Devolver valores basados en las estadísticas reales
            return [
                'processed' => 1,  // Archivo procesado
                'errors' => $totalStats['errors'] > 0 ? 1 : 0,
                'records' => $totalStats['processed_rows']
            ];

        } catch (Throwable $e) {
            $this->logger->error('Error completo en procesamiento de archivo', [
                'file' => $cdrFile->getDescripcionCdr(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            $this->handleFileError($cdrFile, $e);
            return ['processed' => 0, 'errors' => 1, 'records' => 0];
        }
    }

    private function findAssociatedCsvFiles(string $cdrFilename): array
    {
        $basePattern = pathinfo($cdrFilename, PATHINFO_FILENAME);

        // Define los patrones para archivos normales y reparados
        $patterns = [
            self::FEED_DIR . $basePattern . '_GPRSChargingDataTypes_*Record.csv',
            self::FEED_DIR . $basePattern . '_GPRSChargingDataTypes_*Record.repaired.csv'
        ];

        $allCsvFiles = [];
        clearstatcache();
        foreach ($patterns as $pattern) {
            $foundFiles = glob($pattern);
            if ($foundFiles !== false) {
                $allCsvFiles = array_merge($allCsvFiles, $foundFiles);
            }
        }

        // Eliminar duplicados si existieran
        $allCsvFiles = array_unique($allCsvFiles);

        // Ordenar los archivos para asegurar un orden consistente
        sort($allCsvFiles);

        $this->logger->debug('Searching for CSV files', [
            'cdr_file' => $cdrFilename,
            'search_patterns' => $patterns,
            'found_files' => $allCsvFiles,
            'total_files' => count($allCsvFiles)
        ]);

        return $allCsvFiles;
    }

    private function updateFileStatus($cdrFile, int $status): void
    {
        $cdrFile->setEstado($status);
        if ($status === 2) {
            $cdrFile->setFechaInicioProceso(new DateTime());
        }
        $this->entityManager->persist($cdrFile);
        $this->entityManager->flush();
    }

    /**
     * @throws Throwable
     */
    private function processAssociatedCsvFiles(array $csvFiles, $cdrFile, CsvDatabaseProcessor $processor): array
    {
        $totalStats = ['total_rows' => 0, 'processed_rows' => 0, 'duplicate_rows' => 0, 'errors' => 0];
        foreach ($csvFiles as $csvPath) {
            $metadata = [
                'type' => $this->determineCsvType(basename($csvPath)),
                'original_file' => $cdrFile->getDescripcionCdr(),
                'csv_file' => basename($csvPath)
            ];
            $stats = $processor->processCsvFile($csvPath, $metadata);
            $this->accumulateStats($totalStats, $stats);
            $this->logCsvProcessing($cdrFile, $csvPath, $stats);
        }

        return $totalStats;
    }

    private function determineCsvType(string $csvFilename): string
    {
        if (str_contains($csvFilename, '_PGWRecord')) {
            return 'PGW';
        }

        if (str_contains($csvFilename, '_SGWRecord')) {
            return 'SGW';
        }

        return (stripos($csvFilename, 'pgw') !== false) ? 'PGW' : 'SGW';
    }

    private function accumulateStats(array &$totalStats, array $stats): void
    {
        $totalStats['total_rows'] += $stats['total_rows'];
        $totalStats['processed_rows'] += $stats['processed_rows'];
        $totalStats['duplicate_rows'] += $stats['duplicate_rows'];
        $totalStats['errors'] += $stats['errors'];
    }

    private function logCsvProcessing($cdrFile, string $csvPath, array $stats): void
    {
        $this->logger->info('CSV file processed', [
            'cdr_file' => $cdrFile->getDescripcionCdr(),
            'csv_file' => basename($csvPath),
            'stats' => $stats
        ]);

        $this->logger->info('zabbix.metric', [
            'group' => 'cdr.insertion',
            'metrics' => [
                'cdr_csv_total_rows' => $stats['total_rows'],
                'cdr_csv_processed_rows' => $stats['processed_rows'],
                'cdr_csv_errors' => $stats['errors'],
                'cdr_csv_processing_time' => $stats['processing_time'] ?? 0
            ],
            'tags' => [
                'cdr_file' => $cdrFile->getDescripcionCdr(),
                'csv_file' => basename($csvPath),
                'status' => $stats['errors'] > 0 ? 'error' : 'success'
            ]
        ]);
    }

    private function updateFileCompletion($cdrFile, array $totalStats): void
    {
        // Depuración para entender las estadísticas
        $this->logger->debug('Estadísticas para actualización de archivo', [
            'total_rows' => $totalStats['total_rows'] ?? 0,
            'processed_rows' => $totalStats['processed_rows'] ?? 0,
            'duplicate' => $totalStats['duplicate_rows'] ?? 0,
            'errors' => $totalStats['errors'] ?? 0
        ]);

        // Establecer estado basado en errores
        // Si hay errores o no se procesaron filas, marcar como fallido (estado 5)
        $estado = ($totalStats['errors'] > 0 ||
            ($totalStats['processed_rows'] ?? 0) == 0) ? 5 : 3;

        $cdrFile->setEstado($estado);
        $cdrFile->setTotalFilasInsertadas($totalStats['processed_rows'] ?? 0);
        $cdrFile->setTotalFilasCsv($totalStats['total_rows'] ?? 0);
        $cdrFile->setFechaFinProceso(new DateTime());

        try {
            $this->entityManager->persist($cdrFile);
            $this->entityManager->flush();
        } catch (Throwable $e) {
            $this->logger->error('Error actualizando estado del archivo', [
                'file' => $cdrFile->getDescripcionCdr(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    private function handleFileError($cdrFile, Throwable $e): void
    {
        $this->updateFileStatus($cdrFile, 5);
        $this->logger->error('Error processing file', [
            'file' => $cdrFile->getDescripcionCdr(),
            'error' => $e->getMessage()
        ]);
    }

    private function logSummaryMetrics(array $stats, float $startTime): void
    {
        $this->logger->info('zabbix.metric', [
            'group' => 'cdr.insertion.summary',
            'metrics' => [
                'cdr_files_processed' => $stats['processed'],
                'cdr_files_with_errors' => $stats['errors'],
                'cdr_total_records_inserted' => $stats['totalRecords'],
                'cdr_processing_success_rate' => $stats['processed'] > 0
                    ? (($stats['processed'] - $stats['errors']) / $stats['processed']) * 100
                    : 0,
                'cdr_batch_execution_time' => microtime(true) - $startTime
            ],
            'tags' => [
                'batch_id' => uniqid('batch_'),
                'status' => $stats['errors'] > 0 ? 'partial' : 'success',
                'timestamp' => (new DateTime())->format('Y-m-d H:i:s')
            ]
        ]);
    }

    private function displayResults(SymfonyStyle $io, array $stats): void
    {
        $io->success(sprintf(
            'Processing completed: %d files processed, %d records inserted, %d duplicates, %d errors',
            $stats['processed'],
            $stats['totalRecords'],
            $stats['duplicate_rows'] ?? 0,
            $stats['errors']
        ));
    }

    private function handleCriticalError(Throwable $e, SymfonyStyle $io): void
    {
        $this->logger->critical('Critical error in command execution', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);

        $io->error([
            'A critical error occurred during execution:',
            $e->getMessage()
        ]);
    }
}