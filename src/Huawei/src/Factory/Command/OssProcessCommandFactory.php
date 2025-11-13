<?php

namespace Huawei\Factory\Command;

use Athonet\CDR\Factory\Service\loggerConfigTrait;
use Core\Service\MonologLogService;
use Huawei\Command\OssProcessCommand;
use Huawei\Service\OssProcessorService;
use Monolog\Handler\MissingExtensionException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;

class OssProcessCommandFactory
{
    use loggerConfigTrait;

    /**
     * @throws NotFoundExceptionInterface
     * @throws MissingExtensionException
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): OssProcessCommand
    {
        $processor = $container->get(OssProcessorService::class);
        $logger = $this->createLogger($container, 'cdr_oss');

        return new OssProcessCommand($processor, $logger);
    }


}