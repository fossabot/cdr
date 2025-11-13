<?php

namespace Athonet\CDR\Service;

use Psr\Log\LoggerInterface;

class ZabbixMetricsLogger
{


    public function __construct(private readonly LoggerInterface $logger, private readonly string $zabbixHost)
    {

    }

    public function logMetrics(array $metrics): void
    {
        foreach ($metrics as $key => $value) {
            $this->logger->info("zabbix_metric", [
                'host' => $this->zabbixHost,
                'key' => "cdr.processor.$key",
                'value' => $value
            ]);
        }
    }
}