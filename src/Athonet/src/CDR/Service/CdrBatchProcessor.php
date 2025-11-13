<?php

namespace Athonet\CDR\Service;

use Athonet\CDR\Entity\CdrProcesado;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Psr\Log\LoggerInterface;

class CdrBatchProcessor
{
    private array $pgwMetrics = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface        $logger
    )
    {
    }

    public function processBatch(array $batch, int $retryCount): void
    {
        $pending = array_filter($batch, function ($item) {
            return !$this->verifyFileExists($item['pgwName'], $item['filename']);
        });

        if (empty($pending)) {
            $this->logger->info('CDR Files already processed', [
                'batch_size' => count($batch),
                'pgw_list' => array_unique(array_column($batch, 'pgwName')),
                'operation' => 'batch_check'
            ]);
            return;
        }

        $processed = [];
        $failed = [];
        $retries = 0;

        do {
            $currentBatch = array_diff_key($pending, array_flip(array_column($processed, 'filename')));

            foreach ($currentBatch as $item) {
                try {
                    $startTime = microtime(true);
                    $cdrProcesado = $this->createCdrProcesado($item);
                    $this->entityManager->persist($cdrProcesado);
                    $processed[] = $item;

                    $processingTime = microtime(true) - $startTime;
                    $this->updatePgwMetrics($item['pgwName'], [
                        'inserted' => 1,
                        'processing_time' => $processingTime
                    ]);

                    $this->logger->info('CDR File processed successfully', [
                        'pgw' => $item['pgwName'],
                        'filename' => $item['filename'],
                        'processing_time' => round($processingTime, 3),
                        'operation' => 'file_processing'
                    ]);

                } catch (Exception $e) {
                    $this->logger->warning('CDR File processing error', [
                        'pgw' => $item['pgwName'],
                        'filename' => $item['filename'],
                        'attempt' => $retries + 1,
                        'error' => $e->getMessage(),
                        'operation' => 'file_processing_error'
                    ]);
                    $failed[] = $item;

                    $this->updatePgwMetrics($item['pgwName'], [
                        'failed' => 1
                    ]);
                }
            }

            try {
                if (!empty($processed)) {
                    $this->entityManager->flush();
                    $this->entityManager->clear();
                }

                $pending = $failed;
                $failed = [];

            } catch (Exception $e) {
                $this->logger->error('CDR Batch flush error', [
                    'pgw_list' => array_unique(array_column($currentBatch, 'pgwName')),
                    'error' => $e->getMessage(),
                    'operation' => 'batch_flush_error'
                ]);
                $pending = array_merge($pending, $processed);
                $processed = [];
            }

            if (!empty($pending)) {
                $retries++;
                if ($retries < $retryCount) {
                    $this->logger->info('CDR Batch retry', [
                        'pgw_list' => array_unique(array_column($pending, 'pgwName')),
                        'retry_count' => $retries,
                        'pending_files' => count($pending),
                        'operation' => 'batch_retry'
                    ]);
                    sleep(1);
                }
            }

        } while (!empty($pending) && $retries < $retryCount);

        $this->logResults($batch, $processed, $pending);
        $this->sendMetricsToZabbix();
    }

    private function verifyFileExists(string $descripcionOrigen, string $descripcionCdr): bool
    {
        $result = $this->entityManager->createQuery(
            'SELECT COALESCE(MAX(c.id), 0) 
             FROM Athonet\CDR\Entity\CdrProcesado c 
             WHERE c.descripcionorigen = :origen 
             AND c.descripcioncdr = :cdr'
        )
            ->setParameters([
                'origen' => $descripcionOrigen,
                'cdr' => $descripcionCdr
            ])
            ->getSingleScalarResult();

        return $result > 0;
    }

    private function createCdrProcesado(array $item): CdrProcesado
    {
        $cdrProcesado = new CdrProcesado();
        $cdrProcesado->setDescripcioncdr($item['filename']);
        $cdrProcesado->setDescripcionorigen($item['pgwName']);
        $cdrProcesado->setOrigenip($item['pgwIp']);
        $cdrProcesado->setEstado(0);
        $cdrProcesado->setFecha(new DateTime());
        $cdrProcesado->setFechaCreacionCdr($item['created']);
        $cdrProcesado->setFechaInicioProceso(new DateTime());

        return $cdrProcesado;
    }

    private function updatePgwMetrics(string $pgwName, array $metrics = []): void
    {
        if (!isset($this->pgwMetrics[$pgwName])) {
            $this->pgwMetrics[$pgwName] = [
                'inserted' => 0,
                'processed' => 0,
                'failed' => 0,
                'processing_time' => 0
            ];
        }

        $this->pgwMetrics[$pgwName]['processed']++;

        if (!empty($metrics)) {
            foreach ($metrics as $key => $value) {
                if (isset($this->pgwMetrics[$pgwName][$key])) {
                    $this->pgwMetrics[$pgwName][$key] += $value;
                }
            }
        }

        $this->logger->debug('CDR Metrics updated', [
            'pgw' => $pgwName,
            'current_metrics' => $this->pgwMetrics[$pgwName],
            'operation' => 'metrics_update'
        ]);
    }

    private function logResults(array $batch, array $processed, array $pending): void
    {
        $pgwList = array_unique(array_column($batch, 'pgwName'));

        $this->logger->info('CDR Batch processing completed', [
            'pgw_list' => $pgwList,
            'total_files' => count($batch),
            'processed' => count($processed),
            'failed' => count($pending),
            'metrics_by_pgw' => $this->pgwMetrics,
            'operation' => 'batch_completion'
        ]);
    }

    private function sendMetricsToZabbix(): void
    {
        foreach ($this->pgwMetrics as $pgw => $metrics) {
            $metricsToSend = [
                'pgw' => $pgw,
                'new_records' => $metrics['inserted'] ?? 0,
                'total_files' => $metrics['processed'] ?? 0,
                'failed_files' => $metrics['failed'] ?? 0,
                'processing_time' => round($metrics['processing_time'] ?? 0, 3),
                'timestamp' => time()
            ];

            if ($metricsToSend['total_files'] > 0 || $metricsToSend['failed_files'] > 0) {
                $this->logger->createLog(
                    'cdr_metrics',
                    $metricsToSend,
                    200,
                    'info'
                );

                $this->logger->info('CDR Metrics sent to Zabbix', [
                    'pgw' => $pgw,
                    'metrics' => $metricsToSend,
                    'operation' => 'metrics_sent'
                ]);
            }
        }

        $totalMetrics = [
            'total_records_inserted' => 0,
            'total_files_processed' => 0,
            'total_failed_files' => 0,
            'total_processing_time' => 0,
            'pgw_list' => array_keys($this->pgwMetrics),
            'timestamp' => time()
        ];

        foreach ($this->pgwMetrics as $metrics) {
            $totalMetrics['total_records_inserted'] += $metrics['inserted'] ?? 0;
            $totalMetrics['total_files_processed'] += $metrics['processed'] ?? 0;
            $totalMetrics['total_failed_files'] += $metrics['failed'] ?? 0;
            $totalMetrics['total_processing_time'] += $metrics['processing_time'] ?? 0;
        }

        if ($totalMetrics['total_files_processed'] > 0 || $totalMetrics['total_failed_files'] > 0) {
            $totalMetrics['total_processing_time'] = round($totalMetrics['total_processing_time'], 3);

            $this->logger->createLog(
                'cdr_metrics_total',
                $totalMetrics,
                200,
                'info'
            );

            $this->logger->info('CDR Total metrics sent to Zabbix', [
                'total_metrics' => $totalMetrics,
                'operation' => 'total_metrics_sent'
            ]);
        }

        $this->pgwMetrics = [];
    }
}