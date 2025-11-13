<?php

namespace Huawei\Factory\Command;

use Athonet\CDR\Factory\Service\loggerConfigTrait;
use Huawei\Command\McpttProcessCommand;
use Huawei\Service\McpttProcessorService;
use Psr\Container\ContainerInterface;

class McpttProcessCommandFactory
{
    use loggerConfigTrait;

    public function __invoke(ContainerInterface $container): McpttProcessCommand
    {
        $mcpttProcessor = $container->get(McpttProcessorService::class);
        $logger = $this->createLogger($container, 'cdr_mcptt');

        return new McpttProcessCommand($mcpttProcessor, $logger);
    }
}