<?php

namespace Huawei\Factory\Service;

use Athonet\CDR\Factory\Service\loggerConfigTrait;
use Huawei\Service\OssProcessorService;
use Monolog\Handler\MissingExtensionException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;

class OssProcessorServiceFactory
{
    use loggerConfigTrait;

    /**
     * @throws NotFoundExceptionInterface
     * @throws ContainerExceptionInterface
     * @throws MissingExtensionException
     */
    public function __invoke(ContainerInterface $container): OssProcessorService
    {
        $entityManager = $container->get('doctrine.entity_manager.orm_default');
        $connection = $entityManager->getConnection();
        $config = $container->get('config')['huawei_oss'] ?? [];
        $logger = $this->createLogger($container, 'cdr_oss');


        return new OssProcessorService($connection, $config, $logger);
    }
}