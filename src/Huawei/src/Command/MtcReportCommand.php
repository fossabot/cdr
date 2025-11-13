<?php

namespace Huawei\Command;

use Huawei\Service\MtcReportService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Input\InputOption;
use Throwable;

class MtcReportCommand extends Command
{
    public function __construct(
        protected MtcReportService       $service,
        private readonly LoggerInterface $logger,
        private readonly array           $config
    )
    {
        parent::__construct('huawei:lte:mtc-report');
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Genera el reporte mensual para el MTC')
            ->setHelp('Este comando genera un reporte Excel con los datos de tráfico máximo por celda para el MTC')
            ->addOption(
                'year',
                'y',
                InputOption::VALUE_OPTIONAL,
                'Año del reporte (YYYY)',
                date('Y')
            )
            ->addOption(
                'month',
                'm',
                InputOption::VALUE_OPTIONAL,
                'Mes del reporte (1-12)',
                ((int)date('m') - 1 > 0 ? (int)date('m') - 1 : 12)
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Generación de Reporte MTC de Tráfico Máximo');

        try {
            // Obtener año y mes de las opciones
            $year = (int)$input->getOption('year');
            $month = (int)$input->getOption('month');

            $io->section(sprintf('Generando reporte para %s/%s', $month, $year));

            // Generar el reporte
            $io->info('Actualizando vistas materializadas y generando reporte...');
            $reportPath = $this->service->generate($year, $month);

            $io->success(sprintf('Reporte generado exitosamente: %s', basename($reportPath)));

            // Verificar integridad
            $io->info('Verificando integridad del reporte...');
            $stats = $this->service->verifyReportIntegrity($year, $month);

            $io->table(
                ['Métrica', 'Valor'],
                [
                    ['Celdas esperadas', $stats['total_expected_cells']],
                    ['Celdas reportadas', $stats['total_reported_cells']],
                    ['Celdas faltantes', $stats['missing_cells']],
                    ['Porcentaje de cobertura', $stats['coverage_percentage'] . '%'],
                ]
            );

            // Comprobar cobertura
            if ($stats['coverage_percentage'] < 90) {
                $io->caution('ADVERTENCIA: La cobertura del reporte es menor al 90%');
            }

            // Enviar correo si está configurado
            if (!empty($this->config['mtc_report']['send_email']) && $this->config['mtc_report']['send_email'] === true) {
                $io->info('Enviando reporte por correo electrónico...');

                // Usar el servicio de reporte para enviar el correo
                $result = $this->service->sendReportByEmail($reportPath, [], $year, $month);

                if ($result) {
                    $io->success('Reporte enviado por correo exitosamente');
                } else {
                    $io->error('No se pudo enviar el reporte por correo');
                }
            }

            return Command::SUCCESS;

        } catch (Throwable $e) {
            $io->error([
                'Error al generar el reporte MTC',
                $e->getMessage()
            ]);

            $this->logger->error('Error en generación de reporte MTC', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return Command::FAILURE;
        }
    }
}