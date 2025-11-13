<?php

namespace Smsc\DLR\Factory\Command;

use Athonet\CDR\Factory\Service\loggerConfigTrait;
use Monolog\Handler\MissingExtensionException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Smsc\DLR\Command\DlrProcessCommand;
use Smsc\DLR\Service\DlrProcessorService;

class DlrProcessCommandFactory
{
    use loggerConfigTrait;

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws MissingExtensionException
     */
    public function __invoke(ContainerInterface $container): DlrProcessCommand
    {
        $logger = $this->createLogger($container, 'dlr');
        $service = $container->get(DlrProcessorService::class);
        return new DlrProcessCommand($service, $logger);
    }
}