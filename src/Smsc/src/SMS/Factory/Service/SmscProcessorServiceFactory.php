<?php

namespace Smsc\SMS\Factory\Service;

use Athonet\CDR\Factory\Service\loggerConfigTrait;
use Monolog\Handler\MissingExtensionException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Smsc\SMS\Service\SmscProcessorService;

class SmscProcessorServiceFactory
{
    use loggerConfigTrait;

    /**
     * @throws NotFoundExceptionInterface
     * @throws MissingExtensionException
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): SmscProcessorService
    {
        $entityManager = $container->get('doctrine.entity_manager.orm_default');
        $connection = $entityManager->getConnection();
        $config = $container->get('config')['smsc'] ?? [];
        $logger = $this->createLogger($container, 'smsc');
        return new SmscProcessorService($connection, $config, $logger);
    }
}