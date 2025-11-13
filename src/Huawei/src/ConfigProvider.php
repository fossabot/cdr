<?php

declare(strict_types=1);

namespace Huawei;

/**
 * The configuration provider for the Huawei module
 *
 * @see https://docs.laminas.dev/laminas-component-installer/
 */
class ConfigProvider
{
    /**
     * Returns the configuration array
     *
     * To add a bit of a structure, each section is defined in a separate
     * method which returns an array with its configuration.
     */
    public function __invoke(): array
    {
        return [
            'dependencies' => $this->getDependencies(),
            'laminas-cli' => $this->getCliConfig(),
        ];
    }

    /**
     * Returns the container dependencies
     */
    private function getDependencies(): array
    {
        return [
            'factories' => [
                // Servicios
                Service\OssProcessorService::class => Factory\Service\OssProcessorServiceFactory::class,
                Service\McpttProcessorService::class => Factory\Service\McpttProcessorServiceFactory::class,
                Service\MtcReportService::class => Factory\Service\MtcReportServiceFactory::class,
                Service\LteProcessorService::class => Factory\Service\LteProcessorServiceFactory::class,
                // Comandos
                Command\OssProcessCommand::class => Factory\Command\OssProcessCommandFactory::class,
                Command\McpttProcessCommand::class => Factory\Command\McpttProcessCommandFactory::class,
                Command\MtcReportCommand::class => Factory\Command\MtcReportCommandFactory::class,
                Command\LteProcessCommand::class => Factory\Command\LteProcessCommandFactory::class,
            ],
        ];
    }


    private function getCliConfig(): array
    {
        return [
            'commands' => [
                'huawei:oss:process' => Command\OssProcessCommand::class,
                'huawei:mcptt:process' => Command\McpttProcessCommand::class,
                'huawei:lte:process' => Command\LteProcessCommand::class,
                'huawei:lte:mtc-report' => Command\MtcReportCommand::class,

            ],
        ];
    }
}
