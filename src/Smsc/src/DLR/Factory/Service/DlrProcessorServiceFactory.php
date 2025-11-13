<?php

namespace Smsc\DLR\Factory\Service;

use Athonet\CDR\Factory\Service\loggerConfigTrait;
use Monolog\Handler\MissingExtensionException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Smsc\DLR\Service\DlrProcessorService;

class DlrProcessorServiceFactory
{
    use loggerConfigTrait;

    /**
     * @throws NotFoundExceptionInterface
     * @throws MissingExtensionException
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): DlrProcessorService
    {
        $entityManager = $container->get('doctrine.entity_manager.orm_default');
        $connection = $entityManager->getConnection();
        $config = $container->get('config')['dlr'] ?? [];
        $logger = $this->createLogger($container, 'dlr');
        return new DlrProcessorService($connection, $config, $logger);
    }

}