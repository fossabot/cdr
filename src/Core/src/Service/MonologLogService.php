<?php

namespace Core\Service;

use Core\Utils\MonologFormatter;
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\MissingExtensionException;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Handler\SlackWebhookHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Monolog\Processor\IntrospectionProcessor;
use Monolog\Processor\WebProcessor;

class MonologLogService implements \Psr\Log\LoggerInterface
{
    private Logger $logger;
    private ?Logger $zabbixLogger = null;
    private array $config;
    private string $channel;

    /**
     * @throws MissingExtensionException
     */
    public function __construct(array $config = [], string $channel = 'app')
    {
        $this->validateConfig($config);
        $this->config = $config;
        $this->channel = $channel;
        $this->initializeLogger();

        if ($this->config['zabbix']['enabled'] ?? false) {
            $this->initializeZabbixLogger();
        }
    }

    private function validateConfig(array $config): void
    {
        $requiredKeys = ['path', 'channel'];
        $missingKeys = array_diff($requiredKeys, array_keys($config));

        if (!empty($missingKeys)) {
            throw new \InvalidArgumentException(
                'Missing required configuration keys: ' . implode(', ', $missingKeys)
            );
        }
    }

    /**
     * @throws MissingExtensionException
     */
    private function initializeLogger(): void
    {
        $this->logger = new Logger($this->channel);

        if ($this->config['add_context'] ?? true) {
            $this->logger->pushProcessor(new IntrospectionProcessor());
            $this->logger->pushProcessor(new WebProcessor());
        }

        $this->setupFileHandler();

        if ($this->isSlackEnabled()) {
            $this->setupSlackHandler();
        }
    }

    private function setupFileHandler(): void
    {
        $logPath = sprintf(
            '%s/%s.log',
            rtrim($this->config['path'], '/'),
            $this->config['filename'] ?? $this->channel
        );

        $maxFiles = $this->config['max_files'] ?? 30;
        $logLevel = $this->getLogLevel($this->config['log_level'] ?? 'DEBUG');

        $handler = new RotatingFileHandler(
            $logPath,
            $maxFiles,
            $logLevel
        );

        $dateFormat = $this->config['date_format'] ?? "Y-m-d H:i:s";
        $logFormat = $this->config['log_format'] ??
            "[%datetime%] %channel%.%level_name%: %message% %context% %extra%\n";

        $formatter = new CustomFormatter($logFormat, $dateFormat);
        $handler->setFormatter($formatter);
        $this->logger->pushHandler($handler);
    }

    private function getLogLevel(string $level): \Monolog\Level
    {
        $levels = [
            'DEBUG' => \Monolog\Level::Debug,
            'INFO' => \Monolog\Level::Info,
            'NOTICE' => \Monolog\Level::Notice,
            'WARNING' => \Monolog\Level::Warning,
            'ERROR' => \Monolog\Level::Error,
            'CRITICAL' => \Monolog\Level::Critical,
            'ALERT' => \Monolog\Level::Alert,
            'EMERGENCY' => \Monolog\Level::Emergency
        ];

        return $levels[strtoupper($level)] ?? \Monolog\Level::Debug;
    }

    private function isSlackEnabled(): bool
    {
        return isset($this->config['slack']) &&
            ($this->config['slack']['enabled'] ?? false) &&
            !empty($this->config['slack']['webhook_url']);
    }

    /**
     * @throws MissingExtensionException
     */
    private function setupSlackHandler(): void
    {
        $slackConfig = $this->config['slack'];
        $handler = new SlackWebhookHandler(
            $slackConfig['webhook_url'],
            $slackConfig['channel'] ?? '#general',
            $slackConfig['username'] ?? $this->channel . 'Bot',
            $slackConfig['use_attachment'] ?? true,
            $slackConfig['icon_emoji'] ?? null,
            $slackConfig['use_short_attachment'] ?? false,
            $slackConfig['include_context'] ?? true,
            $this->getLogLevel($slackConfig['log_level'] ?? 'ERROR')
        );

        $this->logger->pushHandler($handler);
    }

    private function initializeZabbixLogger(): void
    {
        $this->zabbixLogger = new Logger($this->channel . '_zabbix');

        $zabbixConfig = $this->config['zabbix'];

        $zabbixLogPath = sprintf(
            '%s/zabbix_%s.log',
            rtrim($zabbixConfig['log_path'], '/'),
            $zabbixConfig['filename'] ?? $this->channel
        );

        $handler = new StreamHandler(
            $zabbixLogPath,
            $this->getLogLevel($zabbixConfig['log_level'] ?? 'INFO')
        );

        $formatter = new MonologFormatter($this->channel);
        $handler->setFormatter($formatter);
        $this->zabbixLogger->pushHandler($handler);
    }

    public function createLog(string $messageId, array $data, int $statusCode = 200, string $level = 'info'): void
    {
        $context = [
            'message_id' => $messageId,
            'status_code' => $statusCode,
            'data' => $data
        ];

        $this->logger->{$level}(
            sprintf('%s.%s', $this->channel, strtoupper($level)),
            $context
        );

        if ($this->zabbixLogger !== null) {
            $this->logMetricsToZabbix($context);
        }
    }

    private function logMetricsToZabbix(array $context): void
    {
        if (!empty($context['data'])) {
            $this->zabbixLogger->info('metrics', $context);
        }
    }

    /**
     * Log an exception with its original location.
     *
     * Example:
     * ```php
     * try {
     *     processCDR();
     * } catch (\Exception $e) {
     *     $logger->error('Failed to process CDR', [
     *         'exception' => $e
     *     ]);
     * }
     * ```
     *
     * This will log the error with the original file and line where the exception occurred,
     * not where it was caught.
     *
     * @param \Throwable $exception The exception to log
     * @param array $context Additional context
     */
    public function logException(\Throwable $exception, array $context = []): void
    {
        // Get the first application frame from the stack trace
        $trace = $exception->getTrace();
        $errorLocation = null;

        foreach ($trace as $frame) {
            if (isset($frame['file']) &&
                !str_contains($frame['file'], '/vendor/') &&
                !str_contains($frame['file'], '/var/')) {
                $errorLocation = $frame;
                break;
            }
        }

        $context['error'] = [
            'message' => $exception->getMessage(),
            'file' => $errorLocation['file'] ?? $exception->getFile(),
            'line' => $errorLocation['line'] ?? $exception->getLine(),
            'function' => $errorLocation['function'] ?? null,
            'class' => $errorLocation['class'] ?? null
        ];

        $formatter = new LineFormatter(
            "[%datetime%] %channel%.ERROR: %message% in %context.error.file%:%context.error.line% \n",
            "Y-m-d H:i:s"
        );

        $this->logger->error(
            $exception->getMessage(),
            $context
        );

        $this->zabbixLogger?->info('exception', [
            'status_code' => $exception->getCode() ?: 500,
            'data' => ['errors' => 1]
        ]);
    }

    public function hasZabbixLogger(): bool
    {
        return $this->zabbixLogger !== null;
    }

    /**
     * System is unusable.
     *
     * @param string $message
     * @param array $context
     * @return void
     */
    public function emergency($message, array $context = []): void
    {
        $this->logger->emergency($message, $context);
    }

    /**
     * Action must be taken immediately.
     *
     * @param string $message
     * @param array $context
     * @return void
     */
    public function alert($message, array $context = []): void
    {
        $this->logger->alert($message, $context);
    }

    /**
     * Critical conditions.
     *
     * @param string $message
     * @param array $context
     * @return void
     */
    public function critical($message, array $context = []): void
    {
        $this->logger->critical($message, $context);
    }

    /**
     * Runtime errors that do not require immediate action but should typically
     * be logged and monitored.
     *
     * @param string $message
     * @param array $context
     * @return void
     */
    public function error($message, array $context = []): void
    {
        $this->logger->error($message, $context);
    }

    /**
     * Exceptional occurrences that are not errors.
     *
     * Example: Use of deprecated APIs, poor use of an API, undesirable things
     * that are not necessarily wrong.
     *
     * @param string $message
     * @param array $context
     * @return void
     */
    public function warning($message, array $context = []): void
    {
        $this->logger->warning($message, $context);
    }

    /**
     * Normal but significant events.
     *
     * @param string $message
     * @param array $context
     * @return void
     */
    public function notice($message, array $context = []): void
    {
        $this->logger->notice($message, $context);
    }

    /**
     * Interesting events.
     *
     * Example: User logs in, SQL logs.
     *
     * @param string $message
     * @param array $context
     * @return void
     */
    public function info($message, array $context = []): void
    {
        $this->logger->info($message, $context);
    }

    /**
     * Detailed debug information.
     *
     * @param string $message
     * @param array $context
     * @return void
     */
    public function debug($message, array $context = []): void
    {
        $this->logger->debug($message, $context);
    }

    /**
     * Logs with an arbitrary level.
     *
     * @param mixed $level
     * @param string $message
     * @param array $context
     * @return void
     */
    public function log($level, $message, array $context = []): void
    {
        $this->logger->log($level, $message, $context);
    }
}