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

class DlrFilesMetadataSheetService extends BaseSheetService
{
    private const float SUCCESS_RATE_EXCELLENT = 95.0;
    private const float SUCCESS_RATE_GOOD = 85.0;
    private const float TIME_TOLERANCE = 0.5;
    private const float RATE_TOLERANCE = 5.0;

    public function generateSheet(Worksheet $sheet): void
    {
        $this->load();
        $this->setupSpreadsheet($sheet);
    }

    protected function prepareData(): array
    {
        $data = [];
        foreach ($this->config['servers'] as $server => $config) {
            $this->logger->debug('Preparing DLR metadata for ' . $server);
            $this->updateConnection($config['params']);
            try {
                $data[$server] = $this->getDlrMetadataStats();
            } catch (Throwable $e) {
                $this->logger->error('Error preparing DLR metadata for ' . $server, [
                    'error' => $e->getMessage(),
                ]);
                $data[$server] = [];
            }
        }
        return $data;
    }

    private function getDlrMetadataStats(): array
    {
        $sql = <<<SQL
            SELECT 
                DATE_TRUNC('hour', processed_at) as hora,
                COUNT(*) as total_archivos,
                COUNT(CASE WHEN status = 'success' THEN 1 END) as archivos_exitosos,
                COUNT(CASE WHEN status = 'error' THEN 1 END) as archivos_error,
                SUM(records_total) as total_registros,
                SUM(records_inserted) as registros_insertados,
                AVG(processing_time_seconds) as tiempo_promedio,
                COUNT(CASE WHEN filename LIKE 'dlr-updates-%' THEN 1 END) as archivos_updates,
                COUNT(CASE WHEN filename LIKE 'dlr-[0-9]%' AND filename NOT LIKE 'dlr-updates-%' THEN 1 END) as archivos_nuevos,
                ROUND(
                    COUNT(CASE WHEN status = 'success' THEN 1 END) * 100.0 / 
                    NULLIF(COUNT(CASE WHEN status IN ('success', 'error') THEN 1 END), 0), 
                    2
                ) as tasa_exito,
                AVG(CASE WHEN processing_time_seconds > 0 THEN records_total / processing_time_seconds END) as eficiencia_dlr
            FROM 
                dlr_files_metadata 
            WHERE 
                processed_at >= (CURRENT_TIMESTAMP AT TIME ZONE 'America/Lima')::date - INTERVAL '1 day'
                AND processed_at < (CURRENT_TIMESTAMP AT TIME ZONE 'America/Lima')::date
                AND status IN ('success', 'error')
            GROUP BY 
                DATE_TRUNC('hour', processed_at)
            ORDER BY 
                hora;
        SQL;

        try {
            $this->connection->executeStatement("SET TIME ZONE 'America/Lima'");
            $stmt = $this->connection->prepare($sql);
            return $stmt->executeQuery()->fetchAllAssociative();
        } catch (Throwable $e) {
            $this->logger->error('Error executing DLR metadata query', [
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

                $totalArchivos = (int)$record['total_archivos'];
                $archivosUpdates = (int)($record['archivos_updates'] ?? 0);

                $this->processedData[$hour][$server] = [
                    // Métricas básicas (heredadas)
                    'total_archivos' => $totalArchivos,
                    'archivos_exitosos' => (int)$record['archivos_exitosos'],
                    'archivos_error' => (int)$record['archivos_error'],
                    'total_registros' => (int)($record['total_registros'] ?? 0),
                    'registros_insertados' => (int)($record['registros_insertados'] ?? 0),
                    'tiempo_promedio' => round((float)($record['tiempo_promedio'] ?? 0), 2),
                    'tasa_exito' => round((float)($record['tasa_exito'] ?? 0), 2),

                    // Métricas específicas DLR
                    'archivos_updates' => $archivosUpdates,
                    'archivos_nuevos' => (int)($record['archivos_nuevos'] ?? 0),
                    'eficiencia_dlr' => round((float)($record['eficiencia_dlr'] ?? 0), 2),
                    'ratio_updates' => $totalArchivos > 0 ? round(($archivosUpdates / $totalArchivos) * 100, 2) : 0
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
            ['A1', 'Reporte de Procesamiento DLR - Delivery Reports', 'I1'],
            ['A2', 'Período de Análisis'],
            ['B2', 'Desde:'],
            ['C2', $this->startDate],
            ['B3', 'Hasta:'],
            ['C3', $this->endDate],
            ['A4', 'Generado:'],
            ['B4', date('Y-m-d H:i:s')],
            ['A5', 'Métricas: Archivos DLR, Updates vs Nuevos, Eficiencia de delivery reports']
        ];

        foreach ($headerData as $data) {
            $sheet->setCellValue($data[0], $data[1]);
            if (isset($data[2])) {
                $sheet->mergeCells($data[0] . ':' . $data[2]);
            }
        }

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A2:B5')->getFont()->setBold(true);
    }

    private function writeTableHeaders(Worksheet $sheet): void
    {
        $col = 'A';
        $this->columnMap['hour'] = $col;
        $sheet->setCellValue("{$col}7", 'Hora');
        $col++;

        foreach ($this->servers as $server) {
            // Total archivos
            $this->columnMap["{$server}_files"] = $col;
            $sheet->setCellValue("{$col}7", "{$server} Total");
            $col++;

            // Archivos nuevos
            $this->columnMap["{$server}_nuevos"] = $col;
            $sheet->setCellValue("{$col}7", "{$server} Nuevos");
            $col++;

            // Archivos updates
            $this->columnMap["{$server}_updates"] = $col;
            $sheet->setCellValue("{$col}7", "{$server} Updates");
            $col++;

            // Tasa de éxito
            $this->columnMap["{$server}_success"] = $col;
            $sheet->setCellValue("{$col}7", "{$server} Éxito%");
            $col++;

            // Tiempo promedio
            $this->columnMap["{$server}_time"] = $col;
            $sheet->setCellValue("{$col}7", "{$server} Tiempo(s)");
            $col++;

            // Eficiencia DLR
            $this->columnMap["{$server}_efficiency"] = $col;
            $sheet->setCellValue("{$col}7", "{$server} Efic.DLR");
            $col++;
        }

        // Columnas de comparación
        foreach ($this->serverComparisons as $comparison) {
            $comparisonKey = "compare_{$comparison[0]}_{$comparison[1]}";
            $this->columnMap[$comparisonKey] = $col;
            $sheet->setCellValue("{$col}7", sprintf('%s vs %s', $comparison[0], $comparison[1]));
            $col++;
        }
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
        $sheet->setCellValue($this->columnMap['hour'] . $row, $hour);

        foreach ($this->servers as $server) {
            $data = $this->processedData[$hour][$server] ?? null;

            if ($data) {
                // Total archivos
                $sheet->setCellValue($this->columnMap["{$server}_files"] . $row, $data['total_archivos']);

                // Archivos nuevos
                $sheet->setCellValue($this->columnMap["{$server}_nuevos"] . $row, $data['archivos_nuevos']);

                // Archivos updates
                $sheet->setCellValue($this->columnMap["{$server}_updates"] . $row, $data['archivos_updates']);

                // Tasa de éxito con formato de color
                $successRate = $data['tasa_exito'];
                $sheet->setCellValue($this->columnMap["{$server}_success"] . $row, $successRate . '%');
                $this->applySuccessRateColor($sheet, $this->columnMap["{$server}_success"] . $row, $successRate);

                // Tiempo promedio
                $sheet->setCellValue($this->columnMap["{$server}_time"] . $row, $data['tiempo_promedio']);

                // Eficiencia DLR
                $sheet->setCellValue($this->columnMap["{$server}_efficiency"] . $row, $data['eficiencia_dlr']);
            } else {
                // Sin datos
                $sheet->setCellValue($this->columnMap["{$server}_files"] . $row, 0);
                $sheet->setCellValue($this->columnMap["{$server}_nuevos"] . $row, 0);
                $sheet->setCellValue($this->columnMap["{$server}_updates"] . $row, 0);
                $sheet->setCellValue($this->columnMap["{$server}_success"] . $row, '-');
                $sheet->setCellValue($this->columnMap["{$server}_time"] . $row, '-');
                $sheet->setCellValue($this->columnMap["{$server}_efficiency"] . $row, '-');
            }
        }

        // Comparaciones entre servidores
        foreach ($this->serverComparisons as $comparison) {
            $comparisonKey = "compare_{$comparison[0]}_{$comparison[1]}";
            $data1 = $this->processedData[$hour][$comparison[0]] ?? null;
            $data2 = $this->processedData[$hour][$comparison[1]] ?? null;

            $comparisonResult = $this->compareServerData($data1, $data2);
            $this->writeComparisonCell(
                $sheet,
                $this->columnMap[$comparisonKey] . $row,
                $comparisonResult
            );
        }
    }

    private function compareServerData(?array $data1, ?array $data2): string
    {
        if ($data1 === null || $data2 === null) {
            return self::NO_DATA_SYMBOL;
        }

        // Comparar archivos procesados (exacto)
        $filesMatch = $data1['total_archivos'] === $data2['total_archivos'];

        // Comparar tasa de éxito (con tolerancia)
        $rateMatch = abs($data1['tasa_exito'] - $data2['tasa_exito']) <= self::RATE_TOLERANCE;

        // Comparar tiempo promedio (con tolerancia)
        $timeMatch = abs($data1['tiempo_promedio'] - $data2['tiempo_promedio']) <= self::TIME_TOLERANCE;

        // Si la mayoría de métricas coinciden, consideramos que coinciden
        $matches = array_sum([$filesMatch, $rateMatch, $timeMatch]);

        return $matches >= 2 ? self::MATCH_SYMBOL : self::DIFF_SYMBOL;
    }

    private function applySuccessRateColor(Worksheet $sheet, string $cell, float $rate): void
    {
        $style = $sheet->getStyle($cell);

        if ($rate >= self::SUCCESS_RATE_EXCELLENT) {
            $style->getFont()->setColor(new Color('00AA00')); // Verde oscuro
        } elseif ($rate >= self::SUCCESS_RATE_GOOD) {
            $style->getFont()->setColor(new Color('FF8C00')); // Naranja
        } else {
            $style->getFont()->setColor(new Color('CC0000')); // Rojo
        }
    }

    private function writeComparisonCell(Worksheet $sheet, string $cell, string $comparisonResult): void
    {
        $sheet->setCellValue($cell, $comparisonResult);
        $style = $sheet->getStyle($cell);

        switch ($comparisonResult) {
            case self::MATCH_SYMBOL:
                $style->getFont()->setColor(new Color('00AA00'))->setBold(true);
                break;
            case self::DIFF_SYMBOL:
                $style->getFont()->setColor(new Color('CC0000'))->setBold(true);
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

        $totals = [];
        foreach ($this->servers as $server) {
            $totals[$server] = [
                'total_archivos' => 0,
                'archivos_exitosos' => 0,
                'archivos_error' => 0,
                'archivos_nuevos' => 0,
                'archivos_updates' => 0,
                'tiempo_total' => 0,
                'eficiencia_total' => 0,
                'count_time' => 0,
                'count_efficiency' => 0
            ];
        }

        // Calcular totales
        foreach ($this->processedData as $hourData) {
            foreach ($this->servers as $server) {
                if (isset($hourData[$server])) {
                    $data = $hourData[$server];
                    $totals[$server]['total_archivos'] += $data['total_archivos'];
                    $totals[$server]['archivos_exitosos'] += $data['archivos_exitosos'];
                    $totals[$server]['archivos_error'] += $data['archivos_error'];
                    $totals[$server]['archivos_nuevos'] += $data['archivos_nuevos'];
                    $totals[$server]['archivos_updates'] += $data['archivos_updates'];

                    if ($data['tiempo_promedio'] > 0) {
                        $totals[$server]['tiempo_total'] += $data['tiempo_promedio'];
                        $totals[$server]['count_time']++;
                    }

                    if ($data['eficiencia_dlr'] > 0) {
                        $totals[$server]['eficiencia_total'] += $data['eficiencia_dlr'];
                        $totals[$server]['count_efficiency']++;
                    }
                }
            }
        }

        // Escribir totales
        foreach ($this->servers as $server) {
            $total = $totals[$server];

            // Total archivos
            $sheet->setCellValue($this->columnMap["{$server}_files"] . $row, $total['total_archivos']);

            // Total nuevos
            $sheet->setCellValue($this->columnMap["{$server}_nuevos"] . $row, $total['archivos_nuevos']);

            // Total updates
            $sheet->setCellValue($this->columnMap["{$server}_updates"] . $row, $total['archivos_updates']);

            // Tasa de éxito total
            $totalProcessed = $total['archivos_exitosos'] + $total['archivos_error'];
            $successRate = $totalProcessed > 0 ? round(($total['archivos_exitosos'] / $totalProcessed) * 100, 2) : 0;
            $sheet->setCellValue($this->columnMap["{$server}_success"] . $row, $successRate . '%');
            $this->applySuccessRateColor($sheet, $this->columnMap["{$server}_success"] . $row, $successRate);

            // Tiempo promedio total
            $avgTime = $total['count_time'] > 0 ? round($total['tiempo_total'] / $total['count_time'], 2) : 0;
            $sheet->setCellValue($this->columnMap["{$server}_time"] . $row, $avgTime);

            // Eficiencia promedio total
            $avgEfficiency = $total['count_efficiency'] > 0 ? round($total['eficiencia_total'] / $total['count_efficiency'], 2) : 0;
            $sheet->setCellValue($this->columnMap["{$server}_efficiency"] . $row, $avgEfficiency);
        }

        // Comparaciones de totales
        foreach ($this->serverComparisons as $comparison) {
            $comparisonKey = "compare_{$comparison[0]}_{$comparison[1]}";
            $total1 = $totals[$comparison[0]];
            $total2 = $totals[$comparison[1]];

            $filesMatch = $total1['total_archivos'] === $total2['total_archivos'];
            $comparisonResult = $filesMatch ? self::MATCH_SYMBOL : self::DIFF_SYMBOL;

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

        // Estilo de encabezados
        $headerStyle = [
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'D0D0D0']
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN]
            ],
            'font' => [
                'bold' => true,
                'size' => 10
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ]
        ];

        $sheet->getStyle("A7:{$lastCol}7")->applyFromArray($headerStyle);

        // Estilo de datos
        $dataStyle = [
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN]
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ]
        ];

        $sheet->getStyle("A8:{$lastCol}{$lastRow}")->applyFromArray($dataStyle);

        // Estilo de fila de totales
        $sheet->getStyle("A{$lastRow}:{$lastCol}{$lastRow}")->getFont()->setBold(true);
        $sheet->getStyle("A{$lastRow}:{$lastCol}{$lastRow}")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('F0F0F0');

        // Auto-dimensionar columnas
        foreach ($this->columnMap as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Ajustar altura de filas
        for ($i = 7; $i <= $lastRow; $i++) {
            $sheet->getRowDimension($i)->setRowHeight(20);
        }
    }
}