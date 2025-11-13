<?php

namespace Athonet\CDR\Service;

use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;


class CdrMonthlySheetService extends BaseSheetService
{
    protected array $uniqueCdrTypes = [];
    protected string $yearMonth;

    public function generateSheet(Worksheet $sheet): void
    {
        // Configuramos el mes actual para el reporte
        $this->yearMonth = date('Y-m');
        $this->load();
        $this->setupSpreadsheet($sheet);
    }

    protected function prepareData(): array
    {
        $data = [];
        foreach ($this->config['servers'] as $server => $config) {
            $this->logger->debug('Preparando datos mensuales CDR para ' . $server);
            $this->updateConnection($config['params']);
            try {
                $data[$server] = $this->getMonthlyCdrStats();
            } catch (Throwable $e) {
                $this->logger->error('Error preparando datos mensuales CDR para ' . $server, [
                    'error' => $e->getMessage(),
                ]);
            }
        }
        return $data;
    }

    private function getMonthlyCdrStats(): array
    {
        // Adaptamos esta consulta para estadísticas mensuales
        $sql = <<<SQL
            WITH schema_data AS (
                SELECT 
                    'Airspan LTE' as cdr_type,
                    COUNT(*) as files_count,
                    SUM(records_total) as records_total,
                    SUM(records_inserted) as records_inserted,
                    SUM(processing_time_seconds) as processing_time_seconds,
                    SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
                    SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as error_count,
                    COUNT(DISTINCT DATE(file_date)) as days_count
                FROM 
                    airspan_lte.metadata_files 
                WHERE 
                    DATE_TRUNC('month', file_date) = DATE_TRUNC('month', CURRENT_DATE)
                UNION ALL
                SELECT 
                    'Huawei LTE' as cdr_type,
                    COUNT(*) as files_count,
                    SUM(records_total) as records_total,
                    SUM(records_inserted) as records_inserted,
                    SUM(processing_time_seconds) as processing_time_seconds,
                    SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
                    SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as error_count,
                    COUNT(DISTINCT DATE(file_date)) as days_count
                FROM 
                    huawei_lte.lte_files_metadata
                WHERE 
                    DATE_TRUNC('month', file_date) = DATE_TRUNC('month', CURRENT_DATE)
                UNION ALL
                SELECT 
                    'Huawei MCPtt' as cdr_type,
                    COUNT(*) as files_count,
                    SUM(records_total) as records_total,
                    SUM(records_inserted) as records_inserted,
                    SUM(processing_time_seconds) as processing_time_seconds,
                    SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
                    SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as error_count,
                    COUNT(DISTINCT DATE(file_date)) as days_count
                FROM 
                    mcptt_cdr.mcptt_files_metadata 
                WHERE 
                    DATE_TRUNC('month', file_date) = DATE_TRUNC('month', CURRENT_DATE)
                UNION ALL
                SELECT 
                    'Huawei OSS' as cdr_type,
                    COUNT(*) as files_count,
                    SUM(records_total) as records_total,
                    SUM(records_inserted) as records_inserted,
                    SUM(processing_time_seconds) as processing_time_seconds,
                    SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
                    SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as error_count,
                    COUNT(DISTINCT DATE(file_date)) as days_count
                FROM 
                    huawei_oss.metadata_files 
                WHERE 
                    DATE_TRUNC('month', file_date) = DATE_TRUNC('month', CURRENT_DATE)
            )
            SELECT 
                cdr_type,
                files_count,
                records_total,
                records_inserted,
                processing_time_seconds,
                success_count,
                error_count,
                days_count
            FROM 
                schema_data
            ORDER BY 
                cdr_type;
        SQL;

        try {
            $this->connection->executeStatement("SET TIME ZONE 'America/Lima'");
            $stmt = $this->connection->prepare($sql);
            return $stmt->executeQuery()->fetchAllAssociative();
        } catch (Throwable $e) {
            $this->logger->error('Error ejecutando consulta mensual de tipos CDR', [
                'error' => $e->getMessage(),
                'sql' => $sql,
            ]);
            return [];
        }
    }

    protected function processData(): void
    {
        $cdrTypes = [];

        // Identificar todos los tipos de CDR únicos
        foreach ($this->servers as $server) {
            foreach ($this->data[$server] as $record) {
                $cdrTypes[$record['cdr_type']] = true;
            }
        }

        // Ordenar tipos de CDR
        ksort($cdrTypes);
        $this->uniqueCdrTypes = array_keys($cdrTypes);

        // Procesar los datos
        foreach ($this->servers as $server) {
            foreach ($this->data[$server] as $record) {
                $cdrType = $record['cdr_type'];

                if (!isset($this->processedData[$cdrType][$server])) {
                    $this->processedData[$cdrType][$server] = [
                        'files_count' => 0,
                        'records_total' => 0,
                        'records_inserted' => 0,
                        'processing_time_seconds' => 0,
                        'success_count' => 0,
                        'error_count' => 0,
                        'days_count' => 0,
                        'anomalies' => 0
                    ];
                }

                // Si hay diferencia entre registros totales e insertados, contamos como anomalía
                $anomalies = 0;
                if ($record['records_total'] > $record['records_inserted']) {
                    $anomalies = 1;
                }
                if ($record['error_count'] > 0) {
                    $anomalies = 1;
                }

                $this->processedData[$cdrType][$server] = [
                    'files_count' => $record['files_count'],
                    'records_total' => $record['records_total'],
                    'records_inserted' => $record['records_inserted'],
                    'processing_time_seconds' => $record['processing_time_seconds'],
                    'success_count' => $record['success_count'],
                    'error_count' => $record['error_count'],
                    'days_count' => $record['days_count'],
                    'anomalies' => $anomalies
                ];
            }
        }
    }

    private function setupSpreadsheet(Worksheet $sheet): void
    {
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);

        $this->writeReportHeader($sheet);
        $this->writeTableHeaders($sheet);
        $this->writeData($sheet);
        $this->writeServerPerformance($sheet);
        $this->writeAnomaliesSection($sheet);
        $this->applyFormatting($sheet);
    }

    private function writeReportHeader(Worksheet $sheet): void
    {
        $month = date('F Y');

        $headerData = [
            ['A1', "Reporte Mensual Consolidado - CDR - $month", 'H1'],
            ['A2', 'Generado:'],
            ['B2', date('Y-m-d H:i:s')]
        ];

        foreach ($headerData as $data) {
            $sheet->setCellValue($data[0], $data[1]);
            if (isset($data[2])) {
                $sheet->mergeCells($data[0] . ':' . $data[2]);
            }
        }

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A2')->getFont()->setBold(true);
    }

    private function writeTableHeaders(Worksheet $sheet): void
    {
        $sheet->setCellValue('A4', 'Resumen Mensual por Tipo CDR');
        $sheet->getStyle('A4')->getFont()->setBold(true)->setSize(12);

        $headers = ['Tipo CDR', 'Total Archivos', 'Total Registros', 'Promedio Tiempo(s)', 'Anomalías'];
        for ($i = 0; $i < count($headers); $i++) {
            $col = chr(65 + $i);
            $sheet->setCellValue("{$col}6", $headers[$i]);
        }
    }

    private function writeData(Worksheet $sheet): void
    {
        $row = 7;

        foreach ($this->uniqueCdrTypes as $cdrType) {
            $totals = $this->calculateCdrTypeTotals($cdrType);

            $sheet->setCellValue("A{$row}", $cdrType);
            $sheet->setCellValue("B{$row}", $totals['files_count']);
            $sheet->setCellValue("C{$row}", $totals['records_total']);
            $sheet->setCellValue("D{$row}", round($totals['avg_time'], 1));
            $sheet->setCellValue("E{$row}", $totals['anomalies']);

            $row++;
        }

        // Fila de totales
        $sheet->setCellValue("A{$row}", 'TOTAL');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true);

        $grandTotals = $this->calculateGrandTotals();
        $sheet->setCellValue("B{$row}", $grandTotals['files_count']);
        $sheet->setCellValue("C{$row}", $grandTotals['records_total']);
        $sheet->setCellValue("D{$row}", round($grandTotals['avg_time'], 1));
        $sheet->setCellValue("E{$row}", $grandTotals['anomalies']);

        $sheet->getStyle("A{$row}:E{$row}")->getFont()->setBold(true);
    }

    private function calculateCdrTypeTotals(string $cdrType): array
    {
        $totals = [
            'files_count' => 0,
            'records_total' => 0,
            'records_inserted' => 0,
            'processing_time_seconds' => 0,
            'avg_time' => 0,
            'anomalies' => 0
        ];

        $serversWithData = 0;

        foreach ($this->servers as $server) {
            if (isset($this->processedData[$cdrType][$server])) {
                $data = $this->processedData[$cdrType][$server];
                $totals['files_count'] += $data['files_count'];
                $totals['records_total'] += $data['records_total'];
                $totals['records_inserted'] += $data['records_inserted'];
                $totals['processing_time_seconds'] += $data['processing_time_seconds'];
                $totals['anomalies'] += $data['anomalies'];
                $serversWithData++;
            }
        }

        // Calcular el tiempo promedio entre todos los servidores que tienen datos
        if ($serversWithData > 0 && $totals['files_count'] > 0) {
            $totals['avg_time'] = $totals['processing_time_seconds'] / $totals['files_count'];
        }

        return $totals;
    }

    private function calculateGrandTotals(): array
    {
        $grandTotals = [
            'files_count' => 0,
            'records_total' => 0,
            'records_inserted' => 0,
            'processing_time_seconds' => 0,
            'avg_time' => 0,
            'anomalies' => 0
        ];

        foreach ($this->uniqueCdrTypes as $cdrType) {
            $typeTotals = $this->calculateCdrTypeTotals($cdrType);
            $grandTotals['files_count'] += $typeTotals['files_count'];
            $grandTotals['records_total'] += $typeTotals['records_total'];
            $grandTotals['records_inserted'] += $typeTotals['records_inserted'];
            $grandTotals['processing_time_seconds'] += $typeTotals['processing_time_seconds'];
            $grandTotals['anomalies'] += $typeTotals['anomalies'];
        }

        if ($grandTotals['files_count'] > 0) {
            $grandTotals['avg_time'] = $grandTotals['processing_time_seconds'] / $grandTotals['files_count'];
        }

        return $grandTotals;
    }

    private function writeServerPerformance(Worksheet $sheet): void
    {
        $row = $sheet->getHighestRow() + 2;

        $sheet->setCellValue("A{$row}", 'Rendimiento por Servidor');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(12);
        $row += 2;

        // Encabezados
        $sheet->setCellValue("A{$row}", 'Servidor');
        $sheet->setCellValue("B{$row}", 'Total Archivos');
        $sheet->setCellValue("C{$row}", 'Total Registros');
        $sheet->setCellValue("D{$row}", 'Tiempo Total (min)');
        $sheet->setCellValue("E{$row}", 'Eficiencia (reg/s)');
        $row++;

        // Datos por servidor
        foreach ($this->servers as $server) {
            $totals = [
                'files_count' => 0,
                'records_total' => 0,
                'records_inserted' => 0,
                'processing_time_seconds' => 0
            ];

            foreach ($this->uniqueCdrTypes as $cdrType) {
                if (isset($this->processedData[$cdrType][$server])) {
                    $data = $this->processedData[$cdrType][$server];
                    $totals['files_count'] += $data['files_count'];
                    $totals['records_total'] += $data['records_total'];
                    $totals['records_inserted'] += $data['records_inserted'];
                    $totals['processing_time_seconds'] += $data['processing_time_seconds'];
                }
            }

            $timeMinutes = round($totals['processing_time_seconds'] / 60, 1);
            $efficiency = ($totals['processing_time_seconds'] > 0)
                ? round($totals['records_inserted'] / $totals['processing_time_seconds'], 2)
                : 0;

            $sheet->setCellValue("A{$row}", "Servidor $server");
            $sheet->setCellValue("B{$row}", $totals['files_count']);
            $sheet->setCellValue("C{$row}", $totals['records_inserted']);
            $sheet->setCellValue("D{$row}", $timeMinutes);
            $sheet->setCellValue("E{$row}", $efficiency);

            $row++;
        }
    }

    private function writeAnomaliesSection(Worksheet $sheet): void
    {
        $row = $sheet->getHighestRow() + 2;

        $sheet->setCellValue("A{$row}", 'Anomalías Detectadas');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(12);
        $row += 1;

        // Comprobar si hay anomalías
        $hasAnomalies = false;
        foreach ($this->servers as $server) {
            foreach ($this->uniqueCdrTypes as $cdrType) {
                if (isset($this->processedData[$cdrType][$server]) &&
                    $this->processedData[$cdrType][$server]['anomalies'] > 0) {
                    $hasAnomalies = true;
                    break 2;
                }
            }
        }

        if (!$hasAnomalies) {
            $sheet->setCellValue("A{$row}", '- No se detectaron anomalías en el período analizado');
            $sheet->setCellValue("A" . ($row + 1), '- Tasa de éxito de procesamiento: 100%');
            return;
        }

        // Listar anomalías
        foreach ($this->servers as $server) {
            foreach ($this->uniqueCdrTypes as $cdrType) {
                if (isset($this->processedData[$cdrType][$server]) &&
                    $this->processedData[$cdrType][$server]['anomalies'] > 0) {

                    $data = $this->processedData[$cdrType][$server];

                    if ($data['error_count'] > 0) {
                        $sheet->setCellValue("A{$row}", "- Servidor $server: $cdrType - {$data['error_count']} archivos con error");
                        $row++;
                    }

                    if ($data['records_total'] > $data['records_inserted']) {
                        $diff = $data['records_total'] - $data['records_inserted'];
                        $sheet->setCellValue("A{$row}", "- Servidor $server: $cdrType - Discrepancia de $diff registros");
                        $row++;
                    }
                }
            }
        }

        // Calcular tasa de éxito global
        $grandTotals = $this->calculateGrandTotals();
        $successRate = 0;
        if ($grandTotals['records_total'] > 0) {
            $successRate = round(($grandTotals['records_inserted'] / $grandTotals['records_total']) * 100, 2);
        }

        $sheet->setCellValue("A{$row}", "- Tasa de éxito de procesamiento: $successRate%");
    }

    private function applyFormatting(Worksheet $sheet): void
    {
        // Estilo para encabezados de tabla
        $headerStyle = [
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E0E0E0']
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN]
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER
            ]
        ];

        // Aplicar estilo a encabezados
        $sheet->getStyle('A6:E6')->applyFromArray($headerStyle);

        // Buscar la tabla de rendimiento por servidor
        $startRow = 7;
        $endRow = 7;
        for ($i = 7; $i <= $sheet->getHighestRow(); $i++) {
            $value = $sheet->getCell("A{$i}")->getValue();
            if ($value == 'Rendimiento por Servidor') {
                $startRow = $i + 2; // Saltar el encabezado
                break;
            }
            $endRow = $i;
        }

        // Aplicar bordes a la tabla principal
        $sheet->getStyle("A7:E{$endRow}")->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN]
            ]
        ]);

        // Aplicar estilo a la tabla de rendimiento
        $sheet->getStyle("A{$startRow}:E{$startRow}")->applyFromArray($headerStyle);

        // Buscar el fin de la tabla de rendimiento
        $endServerRow = $startRow;
        for ($i = $startRow + 1; $i <= $sheet->getHighestRow(); $i++) {
            $value = $sheet->getCell("A{$i}")->getValue();
            if (empty($value) || $value == 'Anomalías Detectadas') {
                break;
            }
            $endServerRow = $i;
        }

        // Aplicar bordes a la tabla de rendimiento
        $sheet->getStyle("A" . ($startRow + 1) . ":E{$endServerRow}")->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN]
            ]
        ]);

        // Ajustar anchos de columna
        foreach (range('A', 'E') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }
}