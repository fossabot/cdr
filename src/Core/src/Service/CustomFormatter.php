<?php

namespace Core\Service;

use Monolog\Formatter\LineFormatter;

class CustomFormatter extends LineFormatter
{
    private const array DETAILED_LEVELS = [
        \Monolog\Level::Error->value,
        \Monolog\Level::Critical->value,
        \Monolog\Level::Alert->value,
        \Monolog\Level::Emergency->value
    ];

    public function format(array|\Monolog\LogRecord $record): string
    {
        if (!in_array($record['level'], self::DETAILED_LEVELS)) {
            unset($record['extra']['file']);
            unset($record['extra']['line']);
            unset($record['extra']['class']);
            unset($record['extra']['function']);
        } else {
            // Si es un error y viene información de origen en el contexto, la usamos
            if (isset($record['context']['error_file'])) {
                $record['extra']['file'] = $record['context']['error_file'];
                $record['extra']['line'] = $record['context']['error_line'] ?? '?';
                $record['extra']['class'] = $record['context']['error_class'] ?? '';
                $record['extra']['function'] = $record['context']['error_function'] ?? '';
            }
            // Si no hay información en el contexto pero hay una excepción
            elseif (isset($record['context']['exception']) && $record['context']['exception'] instanceof \Throwable) {
                $exception = $record['context']['exception'];
                $record['extra']['file'] = $exception->getFile();
                $record['extra']['line'] = $exception->getLine();
                // Opcionalmente podemos obtener más información del stack trace
                $trace = $exception->getTrace()[0] ?? [];
                $record['extra']['class'] = $trace['class'] ?? '';
                $record['extra']['function'] = $trace['function'] ?? '';
            }
        }

        return parent::format($record);
    }


}