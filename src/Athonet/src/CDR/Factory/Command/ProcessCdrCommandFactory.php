<?php

namespace Athonet\CDR\Factory\Command;

use Athonet\CDR\Command\ProcessCdrCommand;
use Athonet\CDR\Factory\Service\loggerConfigTrait;
use Athonet\CDR\Service\CdrBatchProcessor;
use Core\Service\MonologLogService;
use DateMalformedStringException;
use Monolog\Handler\MissingExtensionException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use RuntimeException;

class ProcessCdrCommandFactory
{
    use loggerConfigTrait;
    /**
     * @throws NotFoundExceptionInterface
     * @throws ContainerExceptionInterface
     * @throws MissingExtensionException|DateMalformedStringException
     */
    public function __invoke(ContainerInterface $container): ProcessCdrCommand
    {
        $config = $container->get('config');
        $cdrConfig = $config['cdr'] ?? [];

        if (empty($cdrConfig['pgw_servers']) || empty($cdrConfig['base_dir'])) {
            throw new RuntimeException('Required CDR configuration is missing');
        }

        // Crear logger con soporte de Zabbix
        $logger = $this->createLogger($container);

        $entityManager = $container->get('doctrine.entity_manager.orm_default');

        // Crear CdrBatchProcessor
        $batchProcessor = new CdrBatchProcessor(
            entityManager: $entityManager,
            logger: $logger
        );

        return new ProcessCdrCommand(
            logger: $logger,
            entityManager: $entityManager,
            batchProcessor: $batchProcessor,
            pgwServers: $cdrConfig['pgw_servers'],
            baseDir: $cdrConfig['base_dir'],
            processingConfig: $cdrConfig['processing'] ?? []
        );
    }


}