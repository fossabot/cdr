<?php

declare(strict_types=1);

namespace Smsc;

/**
 * The configuration provider for the Smsc module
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
    public function getDependencies(): array
    {
        return [
            'invokables' => [
            ],
            'factories' => [
                SMS\Service\SmscProcessorService::class => SMS\Factory\Service\SmscProcessorServiceFactory::class,
                SMS\Command\SmscProcessCommand::class => SMS\Factory\Command\SmscProcessCommandFactory::class,
                DLR\Command\DlrProcessCommand::class => DLR\Factory\Command\DlrProcessCommandFactory::class,
                DLR\Service\DlrProcessorService::class => DLR\Factory\Service\DlrProcessorServiceFactory::class,
            ],
        ];
    }

    private function getCliConfig(): array
    {
        return [
            'commands' => [
                'dolphin:smsc:process' => SMS\Command\SmscProcessCommand::class,
                'dolphin:dlr:process' => DLR\Command\DlrProcessCommand::class,
            ]
        ];
    }

}
