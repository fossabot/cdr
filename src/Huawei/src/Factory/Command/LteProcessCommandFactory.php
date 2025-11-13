<?php

namespace Huawei\Factory\Command;

use Athonet\CDR\Factory\Service\loggerConfigTrait;
use Huawei\Command\LteProcessCommand;
use Huawei\Service\LteProcessorService;
use Monolog\Handler\MissingExtensionException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;

class LteProcessCommandFactory
{
    use loggerConfigTrait;

    /**
     * @throws NotFoundExceptionInterface
     * @throws MissingExtensionException
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): LteProcessCommand
    {
        $lteProcessor = $container->get(LteProcessorService::class);
        $logger = $this->createLogger($container, 'huawei_lte');

        return new LteProcessCommand($lteProcessor, $logger);
    }
}