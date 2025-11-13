<?php

namespace Core\Middleware;

use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

class ExceptionHandlerMiddleware implements MiddlewareInterface
{
    public const UNIQUE_CONSTRAINT_MESSAGE_TEMPLATE =
        'El campo %s contiene el valor %s previamente registrado, por favor revise';
    public const FK_CONSTRAINT_MESSAGE_TEMPLATE = 'El campo %s contiene el valor %s que no existe, por favor revise';

    public function __construct(
        //        private ResponseFactoryInterface $responseFactory
    )
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            // Procesar la solicitud utilizando el siguiente middleware en la cadena
            return $handler->handle($request);
        } catch (Throwable $exception) {
            if ($this->isDoctrineException($exception)) {
                $template = $this->getTemplate($exception);
                $invalidFields = $this->processExceptionMessage($exception->getMessage());

                $message = $exception->getMessage();
                if (!empty($invalidFields['key'])) {
                    $message = sprintf($template, $invalidFields['key'], $invalidFields['value']);
                }
                if (!empty($template)) {
                    return new JsonResponse([
                        'message' => $message,
                    ], 400);
                }
            }


//
//            $contentResponse = [
//                'message' => $exception->getMessage(),
//            ];
//
//            if ($env === 'dev') {
//
//                $query = '';
//                $state = '';
//
//                if ($exception instanceof DriverException) {
////                    $messages = 'Ha ocurrido un problema en el servidor';
//                    $query = [
//                        'sql' => $exception?->getQuery()?->getSQL(),
//                        'params' => $exception?->getQuery()?->getParams(),
//                        'types' => $exception?->getQuery()?->getTypes(),
//                    ];
//                    $state = $exception?->getSQLState();
//                }
//
//                $contentResponse['request'] = [
//                    'body' => $request?->getParsedBody(),
//                    'header' => $request?->getHeaders(),
//                ];
//
//                $contentResponse['exception'] = [
//                    'code' => $exception->getCode(),
//                    'exception_class' => get_class($exception),
//                    'message' => $exception->getMessage(),
//                    'query' => $query,
//                    'state' => $state,
//                    'trace' => $exception->getTrace(),
//                ];
//            }
//
//            return new JsonResponse(['error' => $contentResponse]);

//            [
//
//                'request' => [
//                    'body' => $request?->getParsedBody(),
//                    'header' => $request?->getHeaders(),
//                ],
//            ], 400);
            throw $exception;
        }
    }

    private function isDoctrineException(Throwable $exception): bool
    {
        $class = get_class($exception);
        $doctrineExceptions = [
            UniqueConstraintViolationException::class,
            ForeignKeyConstraintViolationException::class,
        ];

        return in_array($class, $doctrineExceptions);
    }

    private function getTemplate(Throwable $exception): string
    {
        $template = '';
        switch (get_class($exception)) {
            case UniqueConstraintViolationException::class:
                $template = self::UNIQUE_CONSTRAINT_MESSAGE_TEMPLATE;
                break;
            case ForeignKeyConstraintViolationException::class:
                $template = self::FK_CONSTRAINT_MESSAGE_TEMPLATE;
                break;
            default:
        }
        return $template;
    }

    private function processExceptionMessage(string $message): array
    {
        preg_match(
            '/\((?<key>[a-zA-Z0-9_]*)\)=\((?<value>[0-9a-zA-Z-]*)\)/',
            $message,
            $matches
        );
        return [
            'key' => isset($matches['key']) ? $matches['key'] : '',
            'value' => isset($matches['value']) ? $matches['value'] : '',
            'message' => $message,
        ];
    }
}
