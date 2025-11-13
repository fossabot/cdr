<?php

namespace Athonet\CDR\Command;

use Athonet\CDR\Entity\CdrProcesado;
use Athonet\CDR\Service\{CdrBatchProcessor, CdrFileProcessor};
use Core\Service\MonologLogService;
use Doctrine\ORM\EntityManagerInterface;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Process\Process;
use Throwable;

final class ProcessCdrCommand extends Command
{
    private const int DEFAULT_BATCH_SIZE = 100;
    private const int DEFAULT_RETRY_ATTEMPTS = 3;
    private const int MAX_PARALLEL_PROCESSES = 4;
    protected static string $defaultName = 'dolphin:cdr:process';
    private CdrFileProcessor $fileProcessor;
    private bool $shouldStop = false;

    public function __construct(
        private readonly MonologLogService      $logger,
        private readonly EntityManagerInterface $entityManager,
        private readonly CdrBatchProcessor      $batchProcessor,
        private readonly array                  $pgwServers,
        private readonly string                 $baseDir,
        private readonly array                  $processingConfig
    )
    {
        parent::__construct();
        $this->fileProcessor = new CdrFileProcessor($logger, $this->entityManager);
        pcntl_signal(SIGINT, function () {
            $this->shouldStop = true;
            $this->logger->createLog(
                'process_interrupted',
                ['message' => 'Received interrupt signal, finishing current batch...'],
                200,
                'info'
            );
        });
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Process CDR files from PGW directories with parallel processing support.')
            ->addOption(
                'dry-run',
                null,
                InputOption::VALUE_NONE,
                'Run without making changes.'
            )
            ->addOption(
                'batch-size',
                'b',
                InputOption::VALUE_REQUIRED,
                'Number of files to process in each batch.',
                $this->processingConfig['batch_size'] ?? self::DEFAULT_BATCH_SIZE
            )
            ->addOption(
                'retry-count',
                'r',
                InputOption::VALUE_REQUIRED,
                'Number of retry attempts for failed files.',
                $this->processingConfig['retry_attempts'] ?? self::DEFAULT_RETRY_ATTEMPTS
            )
            ->addOption(
                'parallel',
                'p',
                InputOption::VALUE_REQUIRED,
                'Number of parallel processes to use (max 4).',
                1
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $startTime = microtime(true);
        $metrics = $this->initializeMetrics();
        gc_enable();
        gc_collect_cycles();
        ini_set('memory_limit', '1024M');
        try {
            $this->validateOptions($input);

            $this->logger->createLog('process_start', [
                'dry_run' => $input->getOption('dry-run'),
                'batch_size' => $input->getOption('batch-size'),
                'retry_count' => $input->getOption('retry-count'),
                'parallel_processes' => $input->getOption('parallel'),
                'servers' => array_keys($this->pgwServers)
            ]);

            // Process servers in parallel if requested
            if ($input->getOption('parallel') > 1) {
                $metrics = $this->processServersInParallel($input, $output, $metrics);
            } else {
                foreach ($this->pgwServers as $pgwName => $pgwIp) {
                    if ($this->shouldStop) {
                        break;
                    }

                    $metrics = $this->processPgwServer(
                        $pgwName,
                        $pgwIp,
                        $input,
                        $output,
                        $metrics
                    );
                }
            }

            $metrics['execution_time'] = round(microtime(true) - $startTime, 2);
            $this->logResults($metrics);

            return Command::SUCCESS;
        } catch (Throwable $e) {
            $this->logger->logException($e, ['metrics' => $metrics]);

            if ($output->isVerbose()) {
                throw $e;
            }

            return Command::FAILURE;
        }
    }

    private function initializeMetrics(): array
    {
        return [
            'total_files' => 0,
            'error_files' => 0,
            'processed_files' => 0,
            'skipped_files' => 0,
            'error_servers' => 0,
            'execution_time' => 0.0,
        ];
    }

    private function validateOptions(InputInterface $input): void
    {
        $batchSize = (int)$input->getOption('batch-size');
        $retryCount = (int)$input->getOption('retry-count');
        $parallel = (int)$input->getOption('parallel');

        if ($batchSize <= 0 || $retryCount <= 0) {
            throw new RuntimeException('Batch size and retry count must be positive integers.');
        }

        if ($parallel < 1 || $parallel > self::MAX_PARALLEL_PROCESSES) {
            throw new RuntimeException(
                sprintf('Parallel processes must be between 1 and %d.', self::MAX_PARALLEL_PROCESSES)
            );
        }
    }

    private function processServersInParallel(
        InputInterface  $input,
        OutputInterface $output,
        array           $metrics
    ): array
    {
        $processes = [];
        $maxProcesses = min((int)$input->getOption('parallel'), self::MAX_PARALLEL_PROCESSES);

        foreach ($this->pgwServers as $pgwName => $pgwIp) {
            $process = new Process([
                PHP_BINARY,
                $_SERVER['SCRIPT_NAME'],
                'dolphin:cdr:process',
                '--server=' . $pgwName,
                '--batch-size=' . $input->getOption('batch-size'),
                '--retry-count=' . $input->getOption('retry-count')
            ]);

            $process->start();
            $processes[$pgwName] = $process;

            // Limit concurrent processes
            if (count($processes) >= $maxProcesses) {
                $this->waitForProcesses($processes, $metrics);
                $processes = [];
            }
        }

        // Wait for remaining processes
        $this->waitForProcesses($processes, $metrics);

        return $metrics;
    }

    private function waitForProcesses(array &$processes, array &$metrics): void
    {
        foreach ($processes as $pgwName => $process) {
            $process->wait();

            if (!$process->isSuccessful()) {
                $this->logger->createLog(
                    'parallel_process_error',
                    [
                        'pgw' => $pgwName,
                        'error' => $process->getErrorOutput()
                    ],
                    500,
                    'error'
                );
                $metrics['error_servers']++;
            } else {
                // Parse metrics from process output
                $output = json_decode($process->getOutput(), true);
                if ($output && isset($output['metrics'])) {
                    $metrics = $this->mergeMetrics($metrics, $output['metrics']);
                }
            }
        }
    }

    private function mergeMetrics(array $current, array $new): array
    {
        $metrics = $current;
        foreach ($new as $key => $value) {
            if (isset($metrics[$key]) && is_numeric($value)) {
                $metrics[$key] += $value;
            }
        }
        return $metrics;
    }

    private function processPgwServer(
        string          $pgwName,
        string          $pgwIp,
        InputInterface  $input,
        OutputInterface $output,
        array           $metrics
    ): array
    {
        $cdrDir = $this->baseDir . $pgwName . '/';

        if (!is_dir($cdrDir)) {
            $this->logger->createLog(
                'directory_not_found',
                [
                    'directory' => $cdrDir,
                    'pgw' => $pgwName
                ],
                404,
                'error'
            );
            return $metrics;
        }
        clearstatcache();
        $cutoffTime = time() - (48 * 60 * 60); // 30 minutos atrás
        $files = array_filter(
            array_diff(scandir($cdrDir), ['.', '..']),
            function ($file) use ($cdrDir, $cutoffTime) {
                return filemtime($cdrDir . '/' . $file) > $cutoffTime;
            }
        );


        if (empty($files)) {
            $this->logger->createLog(
                'no_files_found',
                [
                    'directory' => $cdrDir,
                    'pgw' => $pgwName
                ]
            );
            return $metrics;
        }

        $metrics['total_files'] += count($files);
        $progressBar = $this->createProgressBar($output, count($files));
        $batchSize = (int)$input->getOption('batch-size');
        $isDryRun = (bool)$input->getOption('dry-run');
        $batch = [];

        foreach ($files as $file) {
            if ($this->shouldStop) {
                break;
            }

            try {
                if ($this->shouldProcessFile($file)) {
                    if (!$isDryRun) {
                        $filepath = $cdrDir . $file;
                        clearstatcache();
                        // Validate file before processing
                        $this->fileProcessor->validateFile($filepath);
                        $createdDate = $this->fileProcessor->extractDateFromFilename($file, $filepath);
                        $batch[] = [
                            'filepath' => $filepath,
                            'filename' => $file,
                            'pgwName' => $pgwName,
                            'pgwIp' => $pgwIp,
                            'created' => $createdDate
                        ];

                        // Process batch if it reaches the configured size
                        if (count($batch) >= $batchSize) {
                            $this->batchProcessor->processBatch(
                                $batch,
                                (int)$input->getOption('retry-count')
                            );
                            $metrics['processed_files'] += count($batch);
                            $batch = [];
                        }
                    }

                    $metrics['processed_files']++;
                } else {
                    $metrics['skipped_files']++;
                }
            } catch (Throwable $e) {
                $metrics['error_files']++;
                $this->logger->logException($e, [
                    'file' => $file,
                    'pgw' => $pgwName,
                    'action' => 'process_file'
                ]);
            }

            $progressBar->advance();

            // Update progress details
            if ($output->isVerbose()) {
                $output->writeln(sprintf(
                    ' Processing %s: %d processed, %d skipped, %d errors',
                    $pgwName,
                    $metrics['processed_files'],
                    $metrics['skipped_files'],
                    $metrics['error_files']
                ));
            }
        }

        // Process remaining files in the batch
        if (!empty($batch) && !$isDryRun) {
            try {
                $this->batchProcessor->processBatch(
                    $batch,
                    (int)$input->getOption('retry-count')
                );
                $metrics['processed_files'] += count($batch);
            } catch (Throwable $e) {
                $metrics['error_files'] += count($batch);
                $this->logger->logException($e, [
                    'pgw' => $pgwName,
                    'batch_size' => count($batch),
                    'action' => 'process_final_batch'
                ]);
            }
        }

        $progressBar->finish();
        $output->writeln('');

        // Log server processing completion
        $this->logger->createLog(
            'server_processing_complete',
            [
                'pgw' => $pgwName,
                'metrics' => [
                    'total_files' => count($files),
                    'processed' => $metrics['processed_files'],
                    'skipped' => $metrics['skipped_files'],
                    'errors' => $metrics['error_files']
                ]
            ]
        );

        return $metrics;
    }

    private function createProgressBar(OutputInterface $output, int $max): ProgressBar
    {
        $progressBar = new ProgressBar($output, $max);
        $progressBar->setFormat(
            ' %current%/%max% [%bar%] %percent:3s%% %elapsed:6s%/%estimated:-6s% %memory:6s%'
        );
        return $progressBar;
    }

    private function shouldProcessFile(string $filename): bool
    {
        // First check if the file has already been processed
        $existingRecord = $this->entityManager
            ->getRepository(CdrProcesado::class)
            ->findOneBy(['descripcioncdr' => $filename]);

        return ($existingRecord === null);
    }

    private function logResults(array $metrics): void
    {
        $this->logger->createLog('process_complete', [
            'metrics' => $metrics,
            'memory_usage' => memory_get_peak_usage(true),
            'memory_limit' => ini_get('memory_limit')
        ]);
    }
}