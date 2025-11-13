<?php

namespace Athonet\CDR\Service;

use Doctrine\DBAL\Connection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Psr\Log\LoggerInterface;
use RuntimeException;

readonly class CdrConsolidatedReportService
{
    public function __construct(
        private Connection      $connection,
        private array           $config,
        private LoggerInterface $logger
    ) {
        if (empty($config['servers']) || !is_array($config['servers'])) {
            throw new RuntimeException('No server configuration provided');
        }
    }

    public function generate(): string
    {
        $spreadsheet = new Spreadsheet();

        // Generate SMS report sheet
        $smsService = new CdrSmscSheetService($this->connection, $this->config, $this->logger);
        $smsSheet = $spreadsheet->getActiveSheet();
        $smsSheet->setTitle('SMS Report');
        $smsService->generateSheet($smsSheet);

        // Generate Calls report sheet
        $callsService = new CdrCallsSheetService($this->connection, $this->config, $this->logger);
        $callsSheet = $spreadsheet->createSheet();
        $callsSheet->setTitle('Calls Report');
        $callsService->generateSheet($callsSheet);

        // Generate PGW report sheet
        $pgwService = new CdrPgwSheetService($this->connection, $this->config, $this->logger);
        $pgwSheet = $spreadsheet->createSheet();
        $pgwSheet->setTitle('PGW Report');
        $pgwService->generateSheet($pgwSheet);


        ///
        ///
        // Generar hoja de reporte por tipo de CDR
        $typeService = new CdrTypeSheetService($this->connection, $this->config, $this->logger);
        $typeSheet = $spreadsheet->createSheet();
        $typeSheet->setTitle('CDR Types');
        $typeService->generateSheet($typeSheet);

        // Generar hoja de reporte mensual
        $monthlyService = new CdrMonthlySheetService($this->connection, $this->config, $this->logger);
        $monthlySheet = $spreadsheet->createSheet();
        $monthlySheet->setTitle('Monthly Summary');
        $monthlyService->generateSheet($monthlySheet);

        // Set first sheet as active
        $spreadsheet->setActiveSheetIndex(0);

        return $this->saveFile($spreadsheet);
    }

    private function saveFile(Spreadsheet $spreadsheet): string
    {
        $dir = $this->config['report_path'];

        if (!is_dir($dir)) {
            if (!mkdir($dir, 0755, true)) {
                throw new RuntimeException("Failed to create directory: {$dir}");
            }
        }

        $writer = new Xlsx($spreadsheet);
        $filename = sprintf('Consolidated_CDR_Report_%s.xlsx', date('Ymd'));
        $fullPath = $dir . '/' . $filename;
        $writer->save($fullPath);

        return $fullPath;
    }
}