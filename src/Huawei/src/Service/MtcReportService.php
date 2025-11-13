<?php

namespace Huawei\Service;

use Doctrine\DBAL\Connection;
use Exception;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Core\Service\EmailService;

class MtcReportService
{
    private ?string $reportPath = null;
    private array $months = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
    ];
    private ?EmailService $emailService = null;

    public function __construct(
        private Connection      $connection,
        private array           $config,
        private LoggerInterface $logger

    )
    {
        if (empty($this->config['report_directory'])) {
            throw new RuntimeException('No report directory configuration provided');
        }

        // Crear el directorio si no existe
        if (!is_dir($this->config['report_directory'])) {
            mkdir($this->config['report_directory'], 0755, true);
        }
    }

    /**
     * Genera el reporte del MTC para el mes y año especificados
     *
     * @param int|null $year Año (null para usar el año actual)
     * @param int|null $month Mes (null para usar el mes anterior)
     * @return string Ruta al archivo generado
     * @throws Exception
     */
    public function generate(?int $year = null, ?int $month = null): string
    {
        $startTime = microtime(true);

        // Determinar año y mes si no se especificaron
        if ($year === null) {
            $year = (int)date('Y');
        }

        if ($month === null) {
            $month = (int)date('m') - 1;
            // Si es enero, ajustar al año anterior, diciembre
            if ($month <= 0) {
                $month = 12;
                $year--;
            }
        }

        $this->logger->info('Iniciando generación de reporte MTC', [
            'año' => $year,
            'mes' => $month,
            'mes_nombre' => $this->months[$month] ?? 'Desconocido'
        ]);

        // Refrescar las vistas materializadas en orden
        $this->refreshMaterializedViews();

        // Obtener los datos del reporte
        $reportData = $this->getReportData($year, $month);

        if (empty($reportData)) {
            $this->logger->warning('No se encontraron datos para el periodo especificado', [
                'año' => $year,
                'mes' => $month
            ]);
        }

        // Generar el archivo Excel
        $filePath = $this->createExcelReport($reportData, $year, $month);

        $processingTime = round(microtime(true) - $startTime, 2);
        $this->logger->info('Reporte MTC generado exitosamente', [
            'archivo' => basename($filePath),
            'tiempo' => $processingTime . ' segundos',
            'registros' => count($reportData)
        ]);

        // Guardar información en el log para métricas
        if (method_exists($this->logger, 'createLog')) {
            $this->logger->createLog('mtc_report_generated', [
                'año' => $year,
                'mes' => $month,
                'registros' => count($reportData),
                'tiempo_procesamiento' => $processingTime,
                'archivo' => basename($filePath)
            ]);
        }

        return $filePath;
    }

    /**
     * Refresca las vistas materializadas en el orden correcto
     *
     * @return void
     * @throws Exception
     */
    private function refreshMaterializedViews(): void
    {
        $startTime = microtime(true);
        $this->logger->info('Iniciando actualización de vistas materializadas');

        try {
            // Paso 1: Actualizar mv_hourly_cell_throughput
            $this->logger->info('Actualizando vista mv_hourly_cell_throughput');
            $this->connection->executeStatement('REFRESH MATERIALIZED VIEW huawei_lte.mv_hourly_cell_throughput');

            // Paso 2: Actualizar mv_daily_cell_max_throughput
            $this->logger->info('Actualizando vista mv_daily_cell_max_throughput');
            $this->connection->executeStatement('REFRESH MATERIALIZED VIEW huawei_lte.mv_daily_cell_max_throughput');

            // Paso 3: Actualizar mv_monthly_mtc_report
            $this->logger->info('Actualizando vista mv_monthly_mtc_report');
            $this->connection->executeStatement('REFRESH MATERIALIZED VIEW huawei_lte.mv_monthly_mtc_report');

            $totalTime = round(microtime(true) - $startTime, 2);
            $this->logger->info('Vistas materializadas actualizadas correctamente', [
                'tiempo_total' => $totalTime . ' segundos'
            ]);

        } catch (Exception $e) {
            $this->logger->error('Error al actualizar vistas materializadas', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw new RuntimeException('No se pudieron actualizar las vistas materializadas: ' . $e->getMessage());
        }
    }

    /**
     * Obtiene los datos del reporte desde la vista materializada
     * Si no hay datos en la vista materializada, realiza una consulta directa
     *
     * @param int $year Año del reporte
     * @param int $month Mes del reporte
     * @return array Datos del reporte
     * @throws Exception
     */

    private function getReportData(int $year, int $month): array
    {
        try {
            // Consulta con LEFT JOINs
            $sql = "SELECT
                a.anno,
                a.mes,
                a.dia,
                a.ne_name AS estacion,
                a.cell_id,
                a.hora_max,
                a.thrp_bits,
                a.thrp_bps,
                a.thrp_mbps,
                b.distrito,
                b.area,
                c.rango,
                d.bw,
                d.freq,
                b.provincia,
                b.enb_id,
                b.cell_id AS physical_cell_id
            FROM
                huawei_lte.mv_daily_cell_max_throughput a
            LEFT JOIN
                omr.enb_thru_ubi b ON a.cell_id::character varying::text = b.celda::text
            LEFT JOIN
                omr.enb_thru_rango c ON a.anno = c.anno::double precision AND a.mes = c.mes::double precision
            LEFT JOIN
                omr.enb_thru_bw d ON c.rango = d.rango AND a.cell_id::character varying::text = d.celda::text
            WHERE
                a.anno = :year AND a.mes = :month
            ORDER BY
                a.anno, a.mes, a.dia, a.cell_id";

            $params = [
                'year' => $year,
                'month' => $month
            ];

            $result = $this->connection->fetchAllAssociative($sql, $params);

            $this->logger->info('Datos obtenidos para el reporte', [
                'año' => $year,
                'mes' => $month,
                'registros' => count($result)
            ]);

            return $result;

        } catch (Exception $e) {
            $this->logger->error('Error al obtener datos del reporte', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }






    /**
     * Crea el archivo Excel con los datos del reporte
     *
     * @param array $data Datos del reporte
     * @param int $year Año del reporte
     * @param int $month Mes del reporte
     * @return string Ruta al archivo generado
     * @throws Exception
     */
    private function createExcelReport(array $data, int $year, int $month): string
    {
        $monthName = $this->months[$month] ?? 'Unknown';
        $fileName = "Reporte_MTC_Throughput_{$year}_{$month}.xlsx";
        $filePath = $this->config['report_directory'] . DIRECTORY_SEPARATOR . $fileName;

        // Crear una nueva instancia de Spreadsheet
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Tráfico Máximo Mensual');

        // Configurar encabezados
        $headers = [
            'A1' => 'ESTACIÓN',
            'B1' => 'CELDA',
            'C1' => 'DÍA',
            'D1' => 'HORA',
            'E1' => 'TRÁFICO MÁXIMO (Mbps)',
            'F1' => 'DISTRITO',
            'G1' => 'PROVINCIA',
            'H1' => 'ÁREA (Km2)',
            'I1' => 'BW (MHz)',
            'J1' => 'FRECUENCIA (MHz)'
        ];

        // Establecer encabezados y estilo
        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        // Estilo para encabezados
        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4472C4'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                ],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];

        $sheet->getStyle('A1:J1')->applyFromArray($headerStyle);

        // Autoajustar ancho de columnas
        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Añadir datos
        $row = 2;
        foreach ($data as $record) {
            $sheet->setCellValue('A' . $row, $record['estacion']);
            $sheet->setCellValue('B' . $row, $record['cell_id']);
            $sheet->setCellValue('C' . $row, $record['dia']);
            $sheet->setCellValue('D' . $row, $record['hora_max']);
            $sheet->setCellValue('E' . $row, $record['thrp_mbps']);
            $sheet->setCellValue('F' . $row, $record['distrito']);
            $sheet->setCellValue('G' . $row, $record['provincia']);
            $sheet->setCellValue('H' . $row, $record['area']);
            $sheet->setCellValue('I' . $row, $record['bw']);
            $sheet->setCellValue('J' . $row, $record['freq']);

            $row++;
        }

        // Dar formato a valores numéricos
        $sheet->getStyle('E2:E' . ($row - 1))->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
        $sheet->getStyle('H2:H' . ($row - 1))->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);

        // Estilo para datos
        $dataStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                ],
            ],
        ];

        $sheet->getStyle('A2:J' . ($row - 1))->applyFromArray($dataStyle);

        // Alternar colores de fila
        for ($i = 2; $i < $row; $i++) {
            if ($i % 2 == 0) {
                $sheet->getStyle('A' . $i . ':J' . $i)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('E9EFF8');
            }
        }

        // Filtros y panel congelado
        $sheet->setAutoFilter('A1:J1');
        $sheet->freezePane('A2');

        // Agregar información del período
        $sheet->setCellValue('A' . ($row + 1), "Reporte generado para: {$monthName} {$year}");
        $sheet->setCellValue('A' . ($row + 2), "Fecha de generación: " . date('Y-m-d H:i:s'));

        // Crear el archivo Excel
        $writer = new Xlsx($spreadsheet);
        $writer->save($filePath);

        $this->logger->info('Archivo Excel creado correctamente', [
            'ruta' => $filePath,
            'filas' => $row - 1
        ]);

        // Guardar la ruta para referencia
        $this->reportPath = $filePath;

        return $filePath;
    }

    /**
     * Verifica la integridad del reporte generado
     *
     * @param int $year Año del reporte
     * @param int $month Mes del reporte
     * @return array Estadísticas de verificación
     */
    public function verifyReportIntegrity(int $year, int $month): array
    {
        $this->logger->info('Verificando integridad del reporte', [
            'año' => $year,
            'mes' => $month
        ]);

        $stats = [
            'total_expected_cells' => 0,
            'total_reported_cells' => 0,
            'missing_cells' => 0,
            'coverage_percentage' => 0
        ];

        try {
            // 1. Obtener el número total de celdas esperadas
            $sqlExpected = "SELECT COUNT(DISTINCT celda) AS total FROM omr.enb_thru_ubi";
            $stats['total_expected_cells'] = (int)$this->connection->fetchOne($sqlExpected);

            // 2. Contar celdas en el reporte generado
            // Modificado para usar la misma lógica que getReportData()
            // para asegurar que verificamos el mismo conjunto de datos
            $sqlReported = "SELECT COUNT(DISTINCT cell_id) AS total 
                             FROM (
                                 SELECT cell_id FROM huawei_lte.mv_monthly_mtc_report 
                                 WHERE anno = :year AND mes = :month
                                 UNION
                                 SELECT a.cell_id 
                                 FROM huawei_lte.mv_daily_cell_max_throughput a
                                 JOIN omr.enb_thru_ubi b ON CAST(a.cell_id AS text) = b.celda
                                 JOIN omr.enb_thru_rango c ON a.anno = c.anno AND a.mes = c.mes
                                 JOIN omr.enb_thru_bw d ON c.rango = d.rango AND CAST(a.cell_id AS text) = d.celda
                                 WHERE a.anno = :year AND a.mes = :month
                             ) AS combined_cells";

            $stats['total_reported_cells'] = (int)$this->connection->fetchOne(
                $sqlReported,
                ['year' => $year, 'month' => $month]
            );

            // 3. Calcular celdas faltantes y porcentaje de cobertura
            $stats['missing_cells'] = $stats['total_expected_cells'] - $stats['total_reported_cells'];

            if ($stats['total_expected_cells'] > 0) {
                $stats['coverage_percentage'] = round(
                    ($stats['total_reported_cells'] / $stats['total_expected_cells']) * 100,
                    2
                );
            }

            $this->logger->info('Verificación de integridad completada', $stats);

            // Verificar si la cobertura es menor a un umbral de advertencia (90%)
            if ($stats['coverage_percentage'] < 90) {
                $this->logger->warning('La cobertura del reporte es menor al 90%', [
                    'cobertura' => $stats['coverage_percentage'] . '%',
                    'celdas_faltantes' => $stats['missing_cells']
                ]);
            }

        } catch (Exception $e) {
            $this->logger->error('Error al verificar integridad del reporte', [
                'error' => $e->getMessage()
            ]);
        }

        return $stats;
    }

    /**
     * Envía el reporte por correo electrónico
     *
     * @param string|null $reportPath Ruta al archivo de reporte
     * @param array $recipients Destinatarios del correo
     * @param int $year Año del reporte
     * @param int $month Mes del reporte
     * @return bool Éxito del envío
     */
    public function sendReportByEmail(?string $reportPath = null, array $recipients = [], int $year = null, int $month = null): bool
    {
        // Usar el último reporte generado si no se especifica una ruta
        $filePath = $reportPath ?? $this->reportPath;

        if (empty($filePath) || !file_exists($filePath)) {
            $this->logger->error('No se pudo enviar el reporte por correo: archivo no encontrado', [
                'ruta' => $filePath
            ]);
            return false;
        }

        // Si no se proporcionaron destinatarios, usar la configuración por defecto
        if (empty($recipients)) {
            $recipients = $this->config['report_recipients'] ?? ['noc@dolphin.pe'];
        }

        if (empty($recipients)) {
            $this->logger->warning('No se especificaron destinatarios para el correo');
            return false;
        }

        // Preparar datos del correo
        $monthName = $this->months[$month] ?? 'Unknown';
        $fileName = basename($filePath);

        $subject = "Reporte MTC de Tráfico Máximo - {$monthName} {$year}";
        $body = "Adjunto encontrará el reporte de tráfico máximo para el MTC correspondiente a {$monthName} {$year}.\n\n";
        $body .= "Este reporte ha sido generado automáticamente, por favor no responda a este correo.\n\n";
        $body .= "Fecha de generación: " . date('Y-m-d H:i:s');

        $this->logger->info('Preparando envío de reporte por correo', [
            'destinatarios' => implode(', ', $recipients),
            'archivo' => $fileName
        ]);

        try {
            $emailService = new EmailService($this->logger, $this->config);

            $emailService->sendMultiple(
                $recipients,
                $subject,
                $body,
                [$filePath]
            );

            $this->logger->info('Reporte enviado por correo exitosamente', [
                'destinatarios' => count($recipients)
            ]);

            return true;
        } catch (Exception $e) {
            $this->logger->error('Error al enviar el reporte por correo', [
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Genera el nombre formateado del mes
     *
     * @param int $month Número de mes (1-12)
     * @return string Nombre del mes
     */
    private function getMonthName(int $month): string
    {
        return $this->months[$month] ?? 'Desconocido';
    }
}