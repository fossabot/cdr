<?php

namespace Athonet\CDR\Service;

use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

class CdrTypeSheetService extends BaseSheetService
{
    protected array $uniqueCdrTypes = [];
    protected string $reportDate;

    public function generateSheet(Worksheet $sheet): void
    {
        $this->load();
        $this->setupSpreadsheet($sheet);
    }

    protected function prepareData(): array
    {
        $data = [];
        foreach ($this->config['servers'] as $server => $config) {
            $this->logger->debug('Preparando datos CDR para ' . $server);
            $this->updateConnection($config['params']);
            try {
                $data[$server] = $this->getCdrTypeStats();
            } catch (Throwable $e) {
                $this->logger->error('Error preparando datos CDR para ' . $server, [
                    'error' => $e->getMessage(),
                ]);
            }
        }
        return $data;
    }

    private function getCdrTypeStats(): array
    {
        // Adaptamos esta consulta según la estructura de tablas de metadatos
        $sql = <<<SQL
            WITH schema_data AS (
                SELECT 
                    'Airspan LTE' as cdr_type,
                    COUNT(*) as files_count,
                    SUM(records_total) as records_total,
                    SUM(records_inserted) as records_inserted,
                    SUM(processing_time_seconds) as processing_time_seconds,
                    SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
                    SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as error_count
                FROM 
                    airspan_lte.metadata_files 
                WHERE 
                    file_date >= (CURRENT_TIMESTAMP AT TIME ZONE 'America/Lima')::date - INTERVAL '1 day'
                    AND file_date < (CURRENT_TIMESTAMP AT TIME ZONE 'America/Lima')::date
                UNION ALL
                SELECT 
                    'Huawei LTE' as cdr_type,
                    COUNT(*) as files_count,
                    SUM(records_total) as records_total,
                    SUM(records_inserted) as records_inserted,
                    SUM(processing_time_seconds) as processing_time_seconds,
                    SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
                    SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as error_count
                FROM 
                    huawei_lte.lte_files_metadata
                WHERE 
                    file_date >= (CURRENT_TIMESTAMP AT TIME ZONE 'America/Lima')::date - INTERVAL '1 day'
                    AND file_date < (CURRENT_TIMESTAMP AT TIME ZONE 'America/Lima')::date
                UNION ALL
                SELECT 
                    'Huawei MCPtt' as cdr_type,
                    COUNT(*) as files_count,
                    SUM(records_total) as records_total,
                    SUM(records_inserted) as records_inserted,
                    SUM(processing_time_seconds) as processing_time_seconds,
                    SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
                    SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as error_count
                FROM 
                    mcptt_cdr.mcptt_files_metadata 
                WHERE 
                    file_date >= (CURRENT_TIMESTAMP AT TIME ZONE 'America/Lima')::date - INTERVAL '1 day'
                    AND file_date < (CURRENT_TIMESTAMP AT TIME ZONE 'America/Lima')::date
                UNION ALL
                SELECT 
                    'Huawei OSS' as cdr_type,
                    COUNT(*) as files_count,
                    SUM(records_total) as records_total,
                    SUM(records_inserted) as records_inserted,
                    SUM(processing_time_seconds) as processing_time_seconds,
                    SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
                    SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as error_count
                FROM 
                    huawei_oss.metadata_files 
                WHERE 
                    file_date >= (CURRENT_TIMESTAMP AT TIME ZONE 'America/Lima')::date - INTERVAL '1 day'
                    AND file_date < (CURRENT_TIMESTAMP AT TIME ZONE 'America/Lima')::date
            )
            SELECT 
                cdr_type,
                files_count,
                records_total,
                records_inserted,
                processing_time_seconds,
                success_count,
                error_count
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
            $this->logger->error('Error ejecutando consulta de tipos CDR', [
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
                        'error_count' => 0
                    ];
                }

                $this->processedData[$cdrType][$server] = [
                    'files_count' => $record['files_count'],
                    'records_total' => $record['records_total'],
                    'records_inserted' => $record['records_inserted'],
                    'processing_time_seconds' => $record['processing_time_seconds'],
                    'success_count' => $record['success_count'],
                    'error_count' => $record['error_count']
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
        $this->applyFormatting($sheet);
    }

    private function writeReportHeader(Worksheet $sheet): void
    {
        $headerData = [
            ['A1', 'Reporte Consolidado por Tipo de CDR', 'H1'],
            ['A2', 'Período de Análisis'],
            ['B2', 'Desde:'],
            ['C2', $this->startDate],
            ['B3', 'Hasta:'],
            ['C3', $this->endDate],
            ['A4', 'Generado:'],
            ['B4', date('Y-m-d H:i:s')]
        ];

        foreach ($headerData as $data) {
            $sheet->setCellValue($data[0], $data[1]);
            if (isset($data[2])) {
                $sheet->mergeCells($data[0] . ':' . $data[2]);
            }
        }

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A2:B4')->getFont()->setBold(true);
    }

    private function writeTableHeaders(Worksheet $sheet): void
    {
        $col = 'A';
        $row = 6;

        // Columna Tipo CDR
        $sheet->setCellValue("{$col}6", 'Tipo CDR');
        $this->columnMap['cdr_type'] = $col++;

        // Columnas para cada servidor
        foreach ($this->servers as $server) {
            $startCol = $col;

            $sheet->setCellValue("{$col}6", "Servidor $server");

            $sheet->setCellValue("{$col}7", 'Archivos');
            $this->columnMap[$server]['files'] = $col++;

            $sheet->setCellValue("{$col}7", 'Registros');
            $this->columnMap[$server]['records'] = $col++;

            $sheet->setCellValue("{$col}7", 'Inserciones');
            $this->columnMap[$server]['inserted'] = $col++;

            $sheet->setCellValue("{$col}7", 'Tiempo(s)');
            $this->columnMap[$server]['time'] = $col++;

            $endCol = chr(ord($col) - 1);
            $sheet->mergeCells("{$startCol}6:{$endCol}6");
        }

        // Columnas de comparación
        $startCol = $col;
        $sheet->setCellValue("{$col}6", 'Consistencia');

        foreach ($this->serverComparisons as $comparison) {
            $columnHeader = sprintf('%s vs %s', $comparison[0], $comparison[1]);
            $sheet->setCellValue("{$col}7", $columnHeader);
            $this->columnMap['comparison_' . $comparison[0] . '_' . $comparison[1]] = $col++;
        }

        $endCol = chr(ord($col) - 1);
        $sheet->mergeCells("{$startCol}6:{$endCol}6");
    }

    private function writeData(Worksheet $sheet): void
    {
        $row = 8;

        foreach ($this->uniqueCdrTypes as $cdrType) {
            $this->writeDataRow($sheet, $row++, $cdrType);
        }

        $this->writeTotalsRow($sheet, $row);
    }

    private function writeDataRow(Worksheet $sheet, int $row, string $cdrType): void
    {
        // Escribir tipo de CDR
        $sheet->setCellValue($this->columnMap['cdr_type'] . $row, $cdrType);

        // Escribir datos de cada servidor
        foreach ($this->servers as $server) {
            $data = $this->processedData[$cdrType][$server] ?? [
                'files_count' => 0,
                'records_total' => 0,
                'records_inserted' => 0,
                'processing_time_seconds' => 0
            ];

            $sheet->setCellValue($this->columnMap[$server]['files'] . $row, $data['files_count']);
            $sheet->setCellValue($this->columnMap[$server]['records'] . $row, $data['records_total']);
            $sheet->setCellValue($this->columnMap[$server]['inserted'] . $row, $data['records_inserted']);
            $sheet->setCellValue($this->columnMap[$server]['time'] . $row, round($data['processing_time_seconds'], 1));
        }

        // Escribir comparaciones
        foreach ($this->serverComparisons as $comparison) {
            $comparisonKey = 'comparison_' . $comparison[0] . '_' . $comparison[1];
            $comparisonResult = $this->compareServerData($comparison[0], $comparison[1], $cdrType);
            $this->writeComparisonCell(
                $sheet,
                $this->columnMap[$comparisonKey] . $row,
                $comparisonResult
            );
        }
    }

    private function compareServerData(string $server1, string $server2, string $cdrType): string
    {
        if (!isset($this->processedData[$cdrType][$server1]) || !isset($this->processedData[$cdrType][$server2])) {
            return self::NO_DATA_SYMBOL;
        }

        $data1 = $this->processedData[$cdrType][$server1];
        $data2 = $this->processedData[$cdrType][$server2];

        // Comparamos registros totales y registros insertados
        if ($data1['records_total'] === $data2['records_total'] &&
            $data1['records_inserted'] === $data2['records_inserted']) {
            return self::MATCH_SYMBOL;
        }

        return self::DIFF_SYMBOL;
    }

    private function writeTotalsRow(Worksheet $sheet, int $row): void
    {
        $sheet->setCellValue($this->columnMap['cdr_type'] . $row, 'TOTALES');
        $sheet->getStyle($this->columnMap['cdr_type'] . $row)->getFont()->setBold(true);

        $serverTotals = [];

        // Calcular totales por servidor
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

            $sheet->setCellValue($this->columnMap[$server]['files'] . $row, $totals['files_count']);
            $sheet->setCellValue($this->columnMap[$server]['records'] . $row, $totals['records_total']);
            $sheet->setCellValue($this->columnMap[$server]['inserted'] . $row, $totals['records_inserted']);
            $sheet->setCellValue($this->columnMap[$server]['time'] . $row, round($totals['processing_time_seconds'], 1));

            $serverTotals[$server] = $totals;
        }

        // Escribir comparaciones de totales
        foreach ($this->serverComparisons as $comparison) {
            $comparisonKey = 'comparison_' . $comparison[0] . '_' . $comparison[1];
            $data1 = $serverTotals[$comparison[0]];
            $data2 = $serverTotals[$comparison[1]];

            $comparisonResult = ($data1['records_total'] === $data2['records_total'] &&
                $data1['records_inserted'] === $data2['records_inserted'])
                ? self::MATCH_SYMBOL
                : self::DIFF_SYMBOL;

            $this->writeComparisonCell(
                $sheet,
                $this->columnMap[$comparisonKey] . $row,
                $comparisonResult
            );
        }
    }

    private function writeComparisonCell(Worksheet $sheet, string $cell, string $comparisonResult): void
    {
        $sheet->setCellValue($cell, $comparisonResult);
        $style = $sheet->getStyle($cell);

        switch ($comparisonResult) {
            case self::MATCH_SYMBOL:
                $style->getFont()->setColor(new Color('00FF00'));
                break;
            case self::DIFF_SYMBOL:
                $style->getFont()->setColor(new Color('FF0000'));
                break;
            case self::NO_DATA_SYMBOL:
                $style->getFont()->setColor(new Color('808080'));
                break;
        }
    }

    private function applyFormatting(Worksheet $sheet): void
    {
        $lastComparison = end($this->serverComparisons);
        $lastCol = $this->columnMap['comparison_' . $lastComparison[0] . '_' . $lastComparison[1]];
        $lastRow = $sheet->getHighestRow();

        $headerStyle = [
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E0E0E0']
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN]
            ]
        ];

        $sheet->getStyle("A6:{$lastCol}7")->applyFromArray($headerStyle);
        $sheet->getStyle("A8:{$lastCol}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN]
            ]
        ]);

        foreach (range('A', $lastCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }
}