<?php

namespace Airspan\Factory\Command;

use Airspan\Command\AirspanProcessCommand;
use Airspan\Service\AirspanProcessorService;
use Athonet\CDR\Factory\Service\loggerConfigTrait;
use Monolog\Handler\MissingExtensionException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;

class AirspanProcessCommandFactory
{
    use loggerConfigTrait;

    /**
     * @throws NotFoundExceptionInterface
     * @throws MissingExtensionException
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): AirspanProcessCommand
    {
        $airspanProcessor = $container->get(AirspanProcessorService::class);
        $logger = $this->createLogger($container, 'airspan_lte');

        return new AirspanProcessCommand($airspanProcessor, $logger);
    }
}