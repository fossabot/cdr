<?php

namespace Airspan\Factory\Service;

use Airspan\Service\AirspanProcessorService;
use Athonet\CDR\Factory\Service\loggerConfigTrait;
use Core\Service\ArchiveExtractorService;
use Monolog\Handler\MissingExtensionException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;

class AirspanProcessorServiceFactory
{
    use loggerConfigTrait;

    /**
     * @throws NotFoundExceptionInterface
     * @throws MissingExtensionException
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): AirspanProcessorService
    {
        $entityManager = $container->get('doctrine.entity_manager.orm_default');
        $connection = $entityManager->getConnection();
        $config = $container->get('config')['airspan_lte'] ?? [];
        $logger = $this->createLogger($container, 'airspan_lte');
        $tmpdir = $config['temp_directory'] ?? '/var/www/html/data/temp/airspan';
        $extractService = new ArchiveExtractorService($logger, $tmpdir);
        return new AirspanProcessorService($connection, $config, $logger, $extractService);
    }
}