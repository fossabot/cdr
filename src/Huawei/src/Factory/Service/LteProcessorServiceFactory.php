<?php

namespace Huawei\Factory\Service;

use Athonet\CDR\Factory\Service\loggerConfigTrait;
use Huawei\Service\LteProcessorService;
use Monolog\Handler\MissingExtensionException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;

class LteProcessorServiceFactory
{
    use loggerConfigTrait;

    /**
     * @throws NotFoundExceptionInterface
     * @throws MissingExtensionException
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): LteProcessorService
    {
        $entityManager = $container->get('doctrine.entity_manager.orm_default');
        $connection = $entityManager->getConnection();
        $config = $container->get('config')['huawei_lte'] ?? [];


        $logger = $this->createLogger($container, 'huawei_lte');

        return new LteProcessorService($connection, $config, $logger);
    }
}