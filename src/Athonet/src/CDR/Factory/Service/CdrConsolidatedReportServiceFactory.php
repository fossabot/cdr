<?php

namespace Athonet\CDR\Factory\Service;

use Athonet\CDR\Service\CdrConsolidatedReportService;
use Monolog\Handler\MissingExtensionException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;

class CdrConsolidatedReportServiceFactory
{
    use loggerConfigTrait;

    /**
     * @throws NotFoundExceptionInterface
     * @throws MissingExtensionException
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): CdrConsolidatedReportService
    {
        $entityManager = $container->get('doctrine.entity_manager.orm_default');
        $connection = $entityManager->getConnection();
        $config = $container->get('config')['cdr'] ?? [];
        $logger = $this->createLogger($container);
        return new CdrConsolidatedReportService($connection, $config, $logger);
    }
}