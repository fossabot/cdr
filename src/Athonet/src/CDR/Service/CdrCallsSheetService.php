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

class CdrCallsSheetService extends BaseSheetService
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
            $this->logger->debug('Preparing calls data for ' . $server);
            $this->updateConnection($config['params']);
            try {
                $data[$server] = $this->getCallStats();
            } catch (Throwable $e) {
                $this->logger->error('Error preparing calls data for ' . $server, [
                    'error' => $e->getMessage(),
                ]);
            }
        }
        return $data;
    }

    private function getCallStats(): array
    {
        $sql = <<<SQL
            SELECT 
                DATE_TRUNC('hour', calldate) as hora,
                COUNT(*) as cantidad
            FROM 
                cdr_calls 
            WHERE 
                calldate >= (CURRENT_TIMESTAMP AT TIME ZONE 'America/Lima')::date - INTERVAL '1 day'
                AND calldate < (CURRENT_TIMESTAMP AT TIME ZONE 'America/Lima')::date
            GROUP BY 
                DATE_TRUNC('hour', calldate)
            ORDER BY 
                hora;
        SQL;

        try {
            $this->connection->executeStatement("SET TIME ZONE 'America/Lima'");
            $stmt = $this->connection->prepare($sql);
            return $stmt->executeQuery()->fetchAllAssociative();
        } catch (Throwable $e) {
            $this->logger->error('Error executing calls query', [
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
                $this->processedData[$hour][$server] = $record['cantidad'];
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
            ['A1', 'Reporte de Llamadas', 'D1'],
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
        $this->columnMap['hour'] = $col;
        $sheet->setCellValue("{$col}6", 'Hora');
        $col++;

        foreach ($this->servers as $server) {
            $this->columnMap[$server] = $col;
            $sheet->setCellValue("{$col}6", "Server $server");
            $col++;
        }

        foreach ($this->serverComparisons as $comparison) {
            $comparisonKey = "compare_{$comparison[0]}_{$comparison[1]}";
            $this->columnMap[$comparisonKey] = $col;
            $sheet->setCellValue("{$col}6", sprintf('%s vs %s', $comparison[0], $comparison[1]));
            $col++;
        }
    }

    private function writeData(Worksheet $sheet): void
    {
        $row = 7;
        foreach (array_keys($this->uniqueHours) as $hour) {
            $this->writeDataRow($sheet, $row++, $hour);
        }
        $this->writeTotalsRow($sheet, $row);
    }

    private function writeDataRow(Worksheet $sheet, int $row, string $hour): void
    {
        $sheet->setCellValue($this->columnMap['hour'] . $row, $hour);

        foreach ($this->servers as $server) {
            $cantidad = $this->processedData[$hour][$server] ?? 0;
            $sheet->setCellValue($this->columnMap[$server] . $row, $cantidad);
        }

        foreach ($this->serverComparisons as $comparison) {
            $comparisonKey = "compare_{$comparison[0]}_{$comparison[1]}";
            $value1 = $this->processedData[$hour][$comparison[0]] ?? null;
            $value2 = $this->processedData[$hour][$comparison[1]] ?? null;

            $comparisonResult = $this->compareValues($value1, $value2);
            $this->writeComparisonCell(
                $sheet,
                $this->columnMap[$comparisonKey] . $row,
                $comparisonResult
            );
        }
    }

    private function compareValues(?int $value1, ?int $value2): string
    {
        if ($value1 === null || $value2 === null) {
            return self::NO_DATA_SYMBOL;
        }
        return ($value1 === $value2) ? self::MATCH_SYMBOL : self::DIFF_SYMBOL;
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

    private function writeTotalsRow(Worksheet $sheet, int $row): void
    {
        $sheet->setCellValue($this->columnMap['hour'] . $row, 'TOTALES');
        $sheet->getStyle($this->columnMap['hour'] . $row)->getFont()->setBold(true);

        $totals = array_fill_keys($this->servers, 0);
        foreach ($this->processedData as $hourData) {
            foreach ($this->servers as $server) {
                $totals[$server] += $hourData[$server] ?? 0;
            }
        }

        foreach ($this->servers as $server) {
            $sheet->setCellValue($this->columnMap[$server] . $row, $totals[$server]);
        }

        foreach ($this->serverComparisons as $comparison) {
            $comparisonKey = "compare_{$comparison[0]}_{$comparison[1]}";
            $comparisonResult = ($totals[$comparison[0]] === $totals[$comparison[1]])
                ? self::MATCH_SYMBOL
                : self::DIFF_SYMBOL;

            $this->writeComparisonCell(
                $sheet,
                $this->columnMap[$comparisonKey] . $row,
                $comparisonResult
            );
        }
    }

    private function applyFormatting(Worksheet $sheet): void
    {
        $lastCol = end($this->columnMap);
        $lastRow = $sheet->getHighestRow();

        $headerStyle = [
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E0E0E0']
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN]
            ]
        ];

        $sheet->getStyle("A6:{$lastCol}6")->applyFromArray($headerStyle);
        $sheet->getStyle("A7:{$lastCol}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN]
            ]
        ]);

        foreach ($this->columnMap as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }
}