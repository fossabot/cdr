<?php

namespace Smsc\SMS\Factory\Command;

use Athonet\CDR\Factory\Service\loggerConfigTrait;
use Monolog\Handler\MissingExtensionException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Smsc\SMS\Command\SmscProcessCommand;
use Smsc\SMS\Service\SmscProcessorService;

class SmscProcessCommandFactory
{
    use loggerConfigTrait;

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws MissingExtensionException
     */
    public function __invoke(ContainerInterface $container): SmscProcessCommand
    {
        $logger = $this->createLogger($container, 'smsc');
        $smscProcessor = $container->get(SmscProcessorService::class);
        return new SmscProcessCommand($smscProcessor, $logger);
    }
}