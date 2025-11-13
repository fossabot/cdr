<?php

namespace Core\Utils;

use Monolog\Formatter\LineFormatter;
use Monolog\LogRecord;

class MonologFormatter extends LineFormatter
{
    private string $appName;

    public function __construct(string $appName)
    {
        parent::__construct();
        $this->appName = $appName;
    }

    public function format(\Monolog\LogRecord $record): string
    {
        $timestamp = $record->datetime->getTimestamp();
        $hostname = gethostname();
        $metrics = $this->extractMetrics($record->context);

        $formattedLines = [];
        foreach ($metrics as $key => $value) {
            $formattedLines[] = sprintf(
                "%d %s %s,%s,%s\n",
                $timestamp,
                $hostname,
                $this->appName,
                $key,
                $value
            );
        }

        return implode('', $formattedLines);
    }

    private function extractMetrics(array $context): array
    {
        $metrics = [];

        if (isset($context['status_code'])) {
            $metrics['status'] = $context['status_code'];
        }

        if (isset($context['data']) && is_array($context['data'])) {
            foreach ($context['data'] as $key => $value) {
                if (is_numeric($value)) {
                    $metrics[$key] = $value;
                }
            }
        }

        return $metrics;
    }
}