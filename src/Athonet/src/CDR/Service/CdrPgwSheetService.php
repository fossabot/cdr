<?php

namespace Athonet\CDR\Service;

use Doctrine\DBAL\Connection;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Psr\Log\LoggerInterface;
use Throwable;

class CdrPgwSheetService extends BaseSheetService
{
    public function generateSheet(Worksheet $sheet): void
    {
        $this->load();
        $this->setupSpreadsheet($sheet);
    }

    protected function prepareData(): array
    {
        $data = [];
        foreach ($this->config['servers'] as $server => $config) {
            $this->logger->debug('Preparing PGW data for ' . $server);
            $this->updateConnection($config['params']);
            try {
                $data[$server] = $this->getResume();
            } catch (Throwable $e) {
                $this->logger->error('Error preparing PGW data for ' . $server, [
                    'error' => $e->getMessage(),
                ]);
            }
        }
        return $data;
    }

    private function getResume(): array
    {
        $sql = <<<SQL
            SELECT 
                a.descripcionorigen,
                DATE_TRUNC('hour', fecha_creacion_cdr) as hora,
                COUNT(*) as cantidad,
                SUM(case when estado in (3) then 1 else 0 end) as procesados,
                SUM(a.registros) as csv,
                SUM(a.total_filas_insertadas) as insertados,
                SUM(a.registros) -  SUM(a.total_filas_insertadas) as diferecia
            FROM 
                cdr_procesado a
            WHERE 
                fecha_creacion_cdr >= (CURRENT_TIMESTAMP AT TIME ZONE 'America/Lima')::date - INTERVAL '1 day'
                AND fecha_creacion_cdr < (CURRENT_TIMESTAMP AT TIME ZONE 'America/Lima')::date
            GROUP BY 
                a.descripcionorigen,
                DATE_TRUNC('hour', fecha_creacion_cdr)
            ORDER BY 
                DATE_TRUNC('hour', fecha_creacion_cdr),
                a.descripcionorigen;
        SQL;

        try {
            $this->connection->executeStatement("SET TIME ZONE 'America/Lima'");
            $stmt = $this->connection->prepare($sql);
            return $stmt->executeQuery()->fetchAllAssociative();
        } catch (Throwable $e) {
            $this->logger->error('Error executing PGW query', [
                'error' => $e->getMessage(),
                'sql' => $sql,
            ]);
            return [];
        }
    }

    protected function processData(): void
    {
        foreach ($this->servers as $server) {
            foreach ($this->data[$server] as $record) {
                $hour = date('H:i', strtotime($record['hora']));
                $this->uniqueHours[$hour] = true;

                if (!isset($this->processedData[$hour][$server][$record['descripcionorigen']])) {
                    $this->processedData[$hour][$server][$record['descripcionorigen']] = [
                        'cantidad' => 0,
                        'procesados' => 0,
                        'csv' => 0,
                        'insertados' => 0
                    ];
                }

                $this->processedData[$hour][$server][$record['descripcionorigen']] = [
                    'cantidad' => $record['cantidad'],
                    'procesados' => $record['procesados'],
                    'csv' => $record['csv'],
                    'insertados' => $record['insertados']
                ];
            }
        }
        ksort($this->uniqueHours);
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
            ['A1', 'Reporte de PGW', 'D1'],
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

        // Hour column
        $sheet->setCellValue("{$col}6", 'Hora');
        $this->columnMap['hour'] = $col++;

        // Server columns
        foreach ($this->servers as $server) {
            $startCol = $col;

            $sheet->setCellValue("{$col}6", "Server $server");

            $sheet->setCellValue("{$col}7", 'Archivos');
            $this->columnMap[$server]['files'] = $col++;

            $sheet->setCellValue("{$col}7", 'Procesados');
            $this->columnMap[$server]['processed'] = $col++;

            $sheet->setCellValue("{$col}7", 'Filas');
            $this->columnMap[$server]['rows'] = $col++;

            $sheet->setCellValue("{$col}7", 'Registros');
            $this->columnMap[$server]['records'] = $col++;

            $endCol = chr(ord($col) - 1);
            $sheet->mergeCells("{$startCol}6:{$endCol}6");
        }

        // Comparison columns
        $startCol = $col;
        $sheet->setCellValue("{$col}6", 'Comparaciones');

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
        foreach (array_keys($this->uniqueHours) as $hour) {
            $this->writeDataRow($sheet, $row++, $hour);
        }
        $this->writeTotalsRow($sheet, $row);
    }

    private function writeDataRow(Worksheet $sheet, int $row, string $hour): void
    {
        $hourData = $this->processedData[$hour] ?? [];

        // Write hour
        $sheet->setCellValue($this->columnMap['hour'] . $row, $hour);

        // Write server data
        foreach ($this->servers as $server) {
            $totals = ['cantidad' => 0, 'procesados' => 0, 'csv' => 0, 'insertados' => 0];
            if (isset($hourData[$server])) {
                foreach ($hourData[$server] as $pgwData) {
                    $totals['cantidad'] += $pgwData['cantidad'];
                    $totals['procesados'] += $pgwData['procesados'];
                    $totals['csv'] += $pgwData['csv'];
                    $totals['insertados'] += $pgwData['insertados'];
                }
            }

            $sheet->setCellValue($this->columnMap[$server]['files'] . $row, $totals['cantidad']);
            $sheet->setCellValue($this->columnMap[$server]['processed'] . $row, $totals['procesados']);
            $sheet->setCellValue($this->columnMap[$server]['rows'] . $row, $totals['csv']);
            $sheet->setCellValue($this->columnMap[$server]['records'] . $row, $totals['insertados']);
        }

        // Write comparisons
        foreach ($this->serverComparisons as $comparison) {
            $comparisonKey = 'comparison_' . $comparison[0] . '_' . $comparison[1];
            $comparisonResult = $this->compareServerData($comparison[0], $comparison[1], $hourData);
            $this->writeComparisonCell(
                $sheet,
                $this->columnMap[$comparisonKey] . $row,
                $comparisonResult
            );
        }
    }

    private function compareServerData(string $server1, string $server2, array $hourData): string
    {
        if (!isset($hourData[$server1]) || !isset($hourData[$server2])) {
            return self::NO_DATA_SYMBOL;
        }

        $totals1 = array_reduce($hourData[$server1], function ($carry, $item) {
            $carry['csv'] += $item['csv'];
            $carry['insertados'] += $item['insertados'];
            return $carry;
        }, ['csv' => 0, 'insertados' => 0]);

        $totals2 = array_reduce($hourData[$server2], function ($carry, $item) {
            $carry['csv'] += $item['csv'];
            $carry['insertados'] += $item['insertados'];
            return $carry;
        }, ['csv' => 0, 'insertados' => 0]);

        return ($totals1['csv'] === $totals2['csv'] &&
            $totals1['insertados'] === $totals2['insertados'])
            ? self::MATCH_SYMBOL
            : self::DIFF_SYMBOL;
    }

    private function writeTotalsRow(Worksheet $sheet, int $row): void
    {
        $sheet->setCellValue($this->columnMap['hour'] . $row, 'TOTALES');
        $sheet->getStyle($this->columnMap['hour'] . $row)->getFont()->setBold(true);

        $serverTotals = [];
        foreach ($this->servers as $server) {
            $totals = ['cantidad' => 0, 'procesados' => 0, 'csv' => 0, 'insertados' => 0];
            foreach ($this->processedData as $hourData) {
                if (isset($hourData[$server])) {
                    foreach ($hourData[$server] as $pgwData) {
                        $totals['cantidad'] += $pgwData['cantidad'];
                        $totals['procesados'] += $pgwData['procesados'];
                        $totals['csv'] += $pgwData['csv'];
                        $totals['insertados'] += $pgwData['insertados'];
                    }
                }
            }

            $sheet->setCellValue($this->columnMap[$server]['files'] . $row, $totals['cantidad']);
            $sheet->setCellValue($this->columnMap[$server]['processed'] . $row, $totals['procesados']);
            $sheet->setCellValue($this->columnMap[$server]['rows'] . $row, $totals['csv']);
            $sheet->setCellValue($this->columnMap[$server]['records'] . $row, $totals['insertados']);

            $serverTotals[$server] = [
                'csv' => $totals['csv'],
                'insertados' => $totals['insertados']
            ];
        }

        foreach ($this->serverComparisons as $comparison) {
            $comparisonKey = 'comparison_' . $comparison[0] . '_' . $comparison[1];
            $comparisonResult = ($serverTotals[$comparison[0]]['csv'] === $serverTotals[$comparison[1]]['csv'] &&
                $serverTotals[$comparison[0]]['insertados'] === $serverTotals[$comparison[1]]['insertados'])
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