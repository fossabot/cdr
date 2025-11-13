<?php

namespace Athonet\CDR\Factory\Command;

use Athonet\CDR\Command\ConsolidateReportCommand;
use Athonet\CDR\Factory\Service\loggerConfigTrait;
use Athonet\CDR\Service\CdrConsolidatedReportService;
use Monolog\Handler\MissingExtensionException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;

class ConsolidateReportCommandFactory
{
    use loggerConfigTrait;

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws MissingExtensionException
     */
    public function __invoke(ContainerInterface $container): ConsolidateReportCommand
    {
        $config = $container->get('config') ?? [];
        $service = $container->get(CdrConsolidatedReportService::class);
        $logger = $this->createLogger($container);
        return new ConsolidateReportCommand($service, $logger, $config);

    }


}