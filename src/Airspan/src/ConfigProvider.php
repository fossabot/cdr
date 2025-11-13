<?php

declare(strict_types=1);

namespace Airspan;

use Airspan\Command\AirspanProcessCommand;
use Airspan\Factory\Command\AirspanProcessCommandFactory;
use Airspan\Factory\Service\AirspanProcessorServiceFactory;
use Airspan\Service\AirspanProcessorService;

/**
 * The configuration provider for the Airspan module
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
    public function __invoke() : array
    {
        return [
            'dependencies' => $this->getDependencies(),
            'laminas-cli' => $this->getCliConfig(),
        ];
    }

    /**
     * Returns the container dependencies
     */
    public function getDependencies() : array
    {
        return [
            'invokables' => [
            ],
            'factories'  => [
                AirspanProcessorService::class => AirspanProcessorServiceFactory::class,
                AirspanProcessCommand::class => AirspanProcessCommandFactory::class,
            ],
        ];
    }

    private function getCliConfig(): array
    {
        return [
            'commands' => [
                'airspan:lte:process' => Command\AirspanProcessCommand::class,

            ],
        ];
    }
}
