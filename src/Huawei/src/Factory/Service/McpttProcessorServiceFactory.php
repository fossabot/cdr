<?php

namespace Huawei\Factory\Service;

use Athonet\CDR\Factory\Service\loggerConfigTrait;
use Core\Service\ArchiveExtractorService;
use Huawei\Service\McpttProcessorService;
use Monolog\Handler\MissingExtensionException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;

class McpttProcessorServiceFactory
{


    use loggerConfigTrait;

    /**
     * @throws NotFoundExceptionInterface
     * @throws MissingExtensionException
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): McpttProcessorService
    {
        $entityManager = $container->get('doctrine.entity_manager.orm_default');
        $connection = $entityManager->getConnection();
        $config = $container->get('config')['mcptt'] ?? [];
        $logger = $this->createLogger($container, 'cdr_mcptt');
        $tmpdir = $config['temp_directory'];
        $extractService = new ArchiveExtractorService($logger, $tmpdir);
        return new McpttProcessorService($connection, $config, $logger, $extractService);
    }
}