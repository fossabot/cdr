<?php

namespace Athonet\CDR\Factory\Service;

use Athonet\CDR\Service\CdrFileProcessor;
use Interop\Container\Containerinterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class CdrFileProcessorFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function __invoke(ContainerInterface $container): CdrFileProcessor
    {
        return new CdrFileProcessor(
            $container->get('LoggerInterface')
        );
    }
}