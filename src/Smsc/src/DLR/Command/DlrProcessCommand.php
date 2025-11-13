<?php

namespace Smsc\DLR\Command;


use Exception;
use Psr\Log\LoggerInterface;
use Smsc\DLR\Service\DlrProcessorService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class DlrProcessCommand extends Command
{
    private DlrProcessorService $processor;
    private LoggerInterface $logger;

    public function __construct(DlrProcessorService $processor, LoggerInterface $logger)
    {
        parent::__construct('dolphin:dlr:process');
        $this->processor = $processor;
        $this->logger = $logger;
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Procesa archivos DLR CSV')
            ->setHelp('Este comando procesa archivos CSV de DLR (tanto nuevos registros como actualizaciones) y los inserta/actualiza en la base de datos')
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
            )
            ->addOption(
                'type',
                't',
                InputOption::VALUE_OPTIONAL,
                'Tipo de archivos a procesar: "insert", "update", o "all" (por defecto: all)',
                'all'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $date = $input->getOption('date');
        $file = $input->getOption('file');
        $scanDays = (int)$input->getOption('scan-days');
        $force = $input->getOption('force');
        $type = $input->getOption('type');

        try {
            $output->writeln('<info>Iniciando procesamiento de archivos DLR</info>');

            // Validar opción de tipo
            if (!in_array($type, ['insert', 'update', 'all'])) {
                $output->writeln('<error>Tipo inválido. Use: insert, update, o all</error>');
                return Command::INVALID;
            }

            if ($force) {
                $this->processor->setForceProcessing(true);
                $output->writeln('<comment>Modo forzado activado - se reprocesarán archivos ya procesados</comment>');
            }

            if ($type !== 'all') {
                $output->writeln(sprintf('<comment>Procesando solo archivos de tipo: %s</comment>', $type));
            }

            if ($file) {
                $output->writeln(sprintf('Procesando archivo: %s', $file));

                // Validar tipo de archivo si se especificó
                if (!$this->validateFileType($file, $type)) {
                    $output->writeln('<error>El archivo no coincide con el tipo especificado</error>');
                    return Command::INVALID;
                }

                $stats = $this->processor->processFile($file);
                $files = 1;
            } elseif ($date) {
                $output->writeln(sprintf('Procesando archivos para la fecha: %s', $date));
                $stats = $this->processor->processFilesForDate($date);
                $files = $stats['files_processed'];
            } else {
                $output->writeln(sprintf('Escaneando archivos DLR pendientes (últimos %d días)', $scanDays));
                $stats = $this->processor->scanAndProcessPendingFiles($scanDays);
                $files = $stats['files_processed'];
            }

            $this->displayResults($output, $stats, $files);

            return Command::SUCCESS;
        } catch (Exception $e) {
            $output->writeln(sprintf('<error>Error: %s</error>', $e->getMessage()));
            $this->logger->error('Falló la ejecución del comando DLR', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return Command::FAILURE;
        }
    }

    private function validateFileType(string $file, string $type): bool
    {
        if ($type === 'all') {
            return true;
        }

        $filename = basename($file);
        $isUpdateFile = str_contains($filename, 'dlr-updates-');

        return ($type === 'update' && $isUpdateFile) || ($type === 'insert' && !$isUpdateFile);
    }

    private function displayResults(OutputInterface $output, array $stats, int $files): void
    {
        $output->writeln('<info>Procesamiento completado con éxito</info>');
        $output->writeln('');

        // Información de archivos
        $output->writeln('<comment>Resumen de archivos:</comment>');
        $output->writeln(sprintf('  Archivos procesados: <info>%d</info>', $files));

        if (isset($stats['files_error']) && $stats['files_error'] > 0) {
            $output->writeln(sprintf('  Archivos con error: <error>%d</error>', $stats['files_error']));
        }

        $output->writeln('');

        // Información de registros
        $output->writeln('<comment>Resumen de registros:</comment>');
        $output->writeln(sprintf('  Registros procesados: <info>%d</info>', $stats['records_total'] ?? 0));

        if (isset($stats['records_inserted']) && $stats['records_inserted'] > 0) {
            $output->writeln(sprintf('  Registros insertados: <info>%d</info>', $stats['records_inserted']));
        }

        if (isset($stats['records_updated']) && $stats['records_updated'] > 0) {
            $output->writeln(sprintf('  Registros actualizados: <info>%d</info>', $stats['records_updated']));
        }

        if (isset($stats['records_error']) && $stats['records_error'] > 0) {
            $output->writeln(sprintf('  Registros con error: <error>%d</error>', $stats['records_error']));
        }

        $output->writeln('');

        // Información de rendimiento
        $output->writeln('<comment>Rendimiento:</comment>');
        $output->writeln(sprintf('  Tiempo de procesamiento: <info>%.2f segundos</info>', $stats['processing_time'] ?? 0));

        if (($stats['records_total'] ?? 0) > 0 && ($stats['processing_time'] ?? 0) > 0) {
            $recordsPerSecond = round(($stats['records_total'] ?? 0) / ($stats['processing_time'] ?? 1), 2);
            $output->writeln(sprintf('  Velocidad: <info>%s registros/segundo</info>', $recordsPerSecond));
        }

        $output->writeln('');

        // Mostrar breakdown de operaciones si hay ambos tipos
        if (isset($stats['records_inserted']) && isset($stats['records_updated']) &&
            $stats['records_inserted'] > 0 && $stats['records_updated'] > 0) {
            $output->writeln('<comment>Desglose de operaciones:</comment>');
            $total = $stats['records_inserted'] + $stats['records_updated'];
            $insertPercent = round(($stats['records_inserted'] / $total) * 100, 1);
            $updatePercent = round(($stats['records_updated'] / $total) * 100, 1);

            $output->writeln(sprintf('  Inserciones: <info>%d</info> (%s%%)', $stats['records_inserted'], $insertPercent));
            $output->writeln(sprintf('  Actualizaciones: <info>%d</info> (%s%%)', $stats['records_updated'], $updatePercent));
        }

        // Mostrar alertas si hay errores
        if (isset($stats['records_error']) && $stats['records_error'] > 0) {
            $errorPercent = round((($stats['records_error'] ?? 0) / ($stats['records_total'] ?? 1)) * 100, 2);
            $output->writeln('');
            $output->writeln(sprintf('<error>⚠️  Atención: %d registros fallaron (%s%% del total)</error>',
                $stats['records_error'], $errorPercent));
            $output->writeln('<error>   Revisar logs para más detalles</error>');
        }

        // Mensaje de éxito final
        if (($stats['files_error'] ?? 0) === 0 && ($stats['records_error'] ?? 0) === 0) {
            $output->writeln('<info>✅ Procesamiento completado sin errores</info>');
        } elseif (($stats['files_error'] ?? 0) === 0) {
            $output->writeln('<comment>⚠️  Procesamiento completado con algunos errores en registros</comment>');
        } else {
            $output->writeln('<error>❌ Procesamiento completado con errores</error>');
        }
    }
}