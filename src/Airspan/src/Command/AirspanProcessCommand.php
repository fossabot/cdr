<?php

namespace Airspan\Command;

use Airspan\Service\AirspanProcessorService;
use Exception;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class AirspanProcessCommand extends Command
{
    private AirspanProcessorService $processor;
    private LoggerInterface $logger;

    public function __construct(AirspanProcessorService $processor, LoggerInterface $logger)
    {
        parent::__construct('airspan:lte:process');
        $this->processor = $processor;
        $this->logger = $logger;
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Process Airspan LTE KPI files')
            ->setHelp('This command processes Airspan LTE KPI ZIP files and inserts them into the database')
            ->addOption(
                'date',
                'd',
                InputOption::VALUE_OPTIONAL,
                'Process files for a specific date (format: YYYYMMDD)'
            )
            ->addOption(
                'file',
                'f',
                InputOption::VALUE_OPTIONAL,
                'Process a specific file'
            )
            ->addOption(
                'scan-days',
                's',
                InputOption::VALUE_OPTIONAL,
                'Number of days to scan back when looking for pending files',
                7
            )
            ->addOption(
                'force',
                null,
                InputOption::VALUE_NONE,
                'Force processing even if files were already processed'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $date = $input->getOption('date');
        $file = $input->getOption('file');
        $scanDays = (int)$input->getOption('scan-days');
        $force = $input->getOption('force');

        try {
            $output->writeln('<info>Starting Airspan LTE KPI processing</info>');

            // Set force processing option if requested
            if ($force) {
                $this->processor->setForceProcessing(true);
                $output->writeln('<comment>Force processing enabled - will reprocess already processed files</comment>');
            }

            // Different processing paths based on input options
            if ($file) {
                // Process a single specified file
                $output->writeln(sprintf('Processing file: %s', $file));
                $stats = $this->processor->processFile($file);
                $files = 1;
            } elseif ($date) {
                // Process all files for a specific date
                $output->writeln(sprintf('Processing files for date: %s', $date));
                $stats = $this->processor->processFilesForDate($date);
                $files = $stats['files_processed'];
            } else {
                // Scan and process all pending files within the scan days range
                $output->writeln(sprintf('Scanning for pending files (last %d days)', $scanDays));
                $stats = $this->processor->scanAndProcessPendingFiles($scanDays);
                $files = $stats['files_processed'];
            }

            // Output processing summary
            $output->writeln('<info>Processing completed successfully</info>');
            $output->writeln(sprintf('Files processed: %d', $files));
            $output->writeln(sprintf('Records processed: %d', $stats['records_total'] ?? 0));
            $output->writeln(sprintf('Records inserted: %d', $stats['records_inserted'] ?? 0));
            $output->writeln(sprintf('Records failed: %d', $stats['records_error'] ?? 0));
            $output->writeln(sprintf('Processing time: %.2f seconds', $stats['processing_time'] ?? 0));

            return Command::SUCCESS;
        } catch (Exception $e) {
            $output->writeln(sprintf('<error>Error: %s</error>', $e->getMessage()));
            $this->logger->error('Command execution failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return Command::FAILURE;
        }
    }
}