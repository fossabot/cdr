<?php

namespace Smsc\SMS\Command;

use Exception;
use Psr\Log\LoggerInterface;
use Smsc\SMS\Service\SmscProcessorService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class SmscProcessCommand extends Command
{
    private SmscProcessorService $processor;
    private LoggerInterface $logger;

    public function __construct(SmscProcessorService $processor, LoggerInterface $logger)
    {
        parent::__construct('dolphin:smsc:process');
        $this->processor = $processor;
        $this->logger = $logger;
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Procesa archivos CDR SMSC')
            ->setHelp('Este comando procesa archivos CSV de SMSC y los inserta en la base de datos')
            ->addOption(
                'date',
                'd',
                InputOption::VALUE_OPTIONAL,
                'Procesar archivos para una fecha específica (formato: YYYYMMDD)'
            )
            ->addOption(
                'file',
                'f',
                InputOption::VALUE_OPTIONAL,
                'Procesar un archivo específico'
            )
            ->addOption(
                'scan-days',
                's',
                InputOption::VALUE_OPTIONAL,
                'Número de días para escanear hacia atrás',
                7
            )
            ->addOption(
                'force',
                null,
                InputOption::VALUE_NONE,
                'Forzar procesamiento de archivos ya procesados'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $date = $input->getOption('date');
        $file = $input->getOption('file');
        $scanDays = (int)$input->getOption('scan-days');
        $force = $input->getOption('force');

        try {
            $output->writeln('<info>Iniciando procesamiento de archivos SMSC</info>');

            if ($force) {
                $this->processor->setForceProcessing(true);
                $output->writeln('<comment>Modo forzado activado - se reprocesarán archivos ya procesados</comment>');
            }

            if ($file) {
                $output->writeln(sprintf('Procesando archivo: %s', $file));
                $stats = $this->processor->processFile($file);
                $files = 1;
            } elseif ($date) {
                $output->writeln(sprintf('Procesando archivos para la fecha: %s', $date));
                $stats = $this->processor->processFilesForDate($date);
                $files = $stats['files_processed'];
            } else {
                $output->writeln(sprintf('Escaneando archivos pendientes (últimos %d días)', $scanDays));
                $stats = $this->processor->scanAndProcessPendingFiles($scanDays);
                $files = $stats['files_processed'];
            }

            $output->writeln('<info>Procesamiento completado con éxito</info>');
            $output->writeln(sprintf('Archivos procesados: %d', $files));
            $output->writeln(sprintf('Registros procesados: %d', $stats['records_total'] ?? 0));
            $output->writeln(sprintf('Registros insertados: %d', $stats['records_inserted'] ?? 0));
            $output->writeln(sprintf('Registros con error: %d', $stats['records_error'] ?? 0));
            $output->writeln(sprintf('Tiempo de procesamiento: %.2f segundos', $stats['processing_time'] ?? 0));

            return Command::SUCCESS;
        } catch (Exception $e) {
            $output->writeln(sprintf('<error>Error: %s</error>', $e->getMessage()));
            $this->logger->error('Falló la ejecución del comando', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return Command::FAILURE;
        }
    }
}