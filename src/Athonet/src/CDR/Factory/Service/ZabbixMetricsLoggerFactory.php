<?php

namespace Athonet\CDR\Factory\Service;

use Athonet\CDR\Service\ZabbixMetricsLogger;
use Interop\Container\Containerinterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ZabbixMetricsLoggerFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function __invoke(ContainerInterface $container): ZabbixMetricsLogger
    {
        $config = $container->get('config');
        $zabbixConfig = $config['zabbix'] ?? [];

        return new ZabbixMetricsLogger(
            $container->get('LoggerInterface'),
            $zabbixConfig['host'] ?? 'localhost'
        );
    }
}