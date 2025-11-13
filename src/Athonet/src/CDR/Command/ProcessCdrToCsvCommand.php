<?php

namespace Athonet\CDR\Command;

use Athonet\CDR\Interface\Repository\CdrProcesadoRepositoryInterface;
use Athonet\CDR\Service\CdrFileProcessor;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

class ProcessCdrToCsvCommand extends Command
{
    private const string CDR_BASE_PATH = '/usr/local/DATA/CDR/';
    private CdrFileProcessor $processor;

    public function __construct(
        private readonly EntityManagerInterface          $entityManager,
        private readonly CdrProcesadoRepositoryInterface $repository,
        private readonly LoggerInterface                 $logger
    )
    {
        $this->processor = new CdrFileProcessor($logger, $this->entityManager);
        parent::__construct('dolphin:cdr:convert-csv');
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Process CDR files and convert them to CSV format')
            ->setHelp('This command processes pending CDR files and converts them to CSV format');
    }

    /**
     * @throws Throwable
     */

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Starting CDR to CSV conversion process');
        try {
            $pendingFiles = $this->repository->findByEstado(0, 20);

            if (empty($pendingFiles)) {
                $io->info('No pending files to process');
                return Command::SUCCESS;
            }

            $io->progressStart(count($pendingFiles));
            $processed = 0;
            $errors = 0;

            foreach ($pendingFiles as $cdrFile) {

                try {
                    $filepath = self::CDR_BASE_PATH . $cdrFile->getDescripcionOrigen() . '/' . $cdrFile->getDescripcionCdr();
                    $results = $this->processor->processFile($filepath);
                    // Actualizar estado y fecha de conversión
                    $cdrFile->setEstado(1);
                    $cdrFile->setFechaConversionCsv(new DateTime());
                    // Calcular totales
                    $totalLineas = 0;
                    if (!empty($results)) {
                        $totalLineas = array_sum(array_column($results, 'line_count'));
                        $cdrFile->setRegistros($totalLineas);

                        // Log para Zabbix con detalles de cada CSV generado
                        foreach ($results as $csvResult) {
                            $this->logger->info('metrics', [
                                'message_id' => 'cdr.conversion',
                                'status_code' => 200,
                                'data' => [
                                    'cdr_file' => $cdrFile->getDescripcionCdr(),
                                    'csv_file' => basename($csvResult['csv_path']),
                                    'type' => $csvResult['type'],
                                    'lines' => $csvResult['line_count']
                                ]
                            ]);
                        }

                        // Log resumen para Zabbix
                        $this->logger->info('metrics', [
                            'message_id' => 'cdr.summary',
                            'status_code' => 200,
                            'data' => [
                                'cdr_file' => $cdrFile->getDescripcionCdr(),
                                'total_csvs' => count($results),
                                'total_lines' => $totalLineas
                            ]
                        ]);
                    }

                    $this->entityManager->persist($cdrFile);
                    $processed++;

                    $this->logger->info('File processed successfully', [
                        'file' => $cdrFile->getDescripcionCdr(),
                        'total_csvs' => count($results),
                        'total_lines' => $totalLineas,
                        'results' => $results
                    ]);
                } catch (Throwable $e) {
                    $io->info($e->getMessage());
                    $io->error($e->getTraceAsString());
                    $errors++;
                    $cdrFile->setEstado(4);
                    $this->entityManager->persist($cdrFile);

                    $this->logger->error('Error processing file', [
                        'file' => $cdrFile->getDescripcionCdr(),
                        'error' => $e->getMessage()
                    ]);

                    // Log error para Zabbix
                    $this->logger->info('metrics', [
                        'message_id' => 'cdr.error',
                        'status_code' => 500,
                        'data' => [
                            'cdr_file' => $cdrFile->getDescripcionCdr(),
                            'error' => 1
                        ]
                    ]);
                }
                usleep(10);
                $this->entityManager->flush();
                $io->progressAdvance();
            }

            $io->progressFinish();

            $io->success(sprintf(
                'Processing completed: %d files processed, %d errors',
                $processed,
                $errors
            ));


            return $errors > 0 ? Command::FAILURE : Command::SUCCESS;
        } catch (Throwable $e) {
            $this->logger->critical('Critical error in command execution', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            $io->error([
                'A critical error occurred during execution:',
                $e->getMessage()
            ]);

            return Command::FAILURE;
        }
    }

}