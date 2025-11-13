<?php

namespace Huawei\Factory\Command;

use Athonet\CDR\Factory\Service\loggerConfigTrait;
use Huawei\Command\MtcReportCommand;
use Huawei\Service\MtcReportService;
use Monolog\Handler\MissingExtensionException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;

class MtcReportCommandFactory
{
    use loggerConfigTrait;

    /**
     * @throws NotFoundExceptionInterface
     * @throws MissingExtensionException
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container)
    {
        $config = $container->get('config');
        $logger = $this->createLogger($container, 'huawei_lte');
        $service = $container->get(MtcReportService::class);
        return new MtcReportCommand($service, $logger, $config);

    }
}