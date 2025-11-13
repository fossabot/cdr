<?php

declare(strict_types=1);

namespace Core\Handler;

use Core\Config\ConfigInterface;
use Core\Exception\MethodNotAllowedException;
use Core\Exception\OutOfBoundsException;
use Core\Exception\ParametersInvalidException;
use Core\InputFilter\PaginatorInputFilter;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Exception;
use Laminas\Diactoros\Exception\UploadedFileErrorException;
use Laminas\Diactoros\Response\JsonResponse;
use Laminas\Http\Response;
use Laminas\Hydrator\HydratorInterface;
use Laminas\Hydrator\Strategy\StrategyInterface;
use Mezzio\ProblemDetails\Exception\ProblemDetailsExceptionInterface;
use PDOException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Ramsey\Uuid\Uuid;
use RuntimeException;
use function method_exists;
use function sprintf;
use function strtolower;
use function strtoupper;

class BaseHandler implements RequestHandlerInterface
{
    const uuidParam = "/{uuid}";
    protected ConfigInterface $config;
    protected HydratorInterface $hydrator;
    protected StrategyInterface $collectionHydrator;

    /**
     * @throws MethodNotAllowedException
     */
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $method = strtolower($request->getMethod());
        if (method_exists($this, $method)) {
            return $this->$method($request);
        }
        throw MethodNotAllowedException::create(
            sprintf(
                'Método %s no ha sido implementado para este recurso',
                strtoupper($method)
            )
        );
    }

    public function errorResponse(
        Exception              $exception,
        int                    $status = Response::STATUS_CODE_400,
        ServerRequestInterface $request = null
    ): ResponseInterface
    {
        $messages = $exception->getMessage();
        $detail = [];
        $title = '';
        $logUuid = Uuid::uuid4()->toString();
        $env = $_ENV['APP_ENV'];
        $query = '';
        $state = '';

        if ($exception instanceof RuntimeException) {
            $status = '500';
            $detail = [
                'message' => base64_encode($exception->getMessage()) . ' ' . $logUuid
            ];
        }

        if ($exception instanceof PDOException) {
            $status = '500';
            $messages = 'Ocurrio un error interno (500: ' . get_class($exception) . ')';
            $detail = [
                'message' => base64_encode($exception->getMessage()) . ' ' . $logUuid
            ];
        }

        if ($exception instanceof UploadedFileErrorException) {
            $title = 'Error al subir el archivo';
            $status = '400';
            $messages = 'Ha ocurrido un error al momento de subir el archivo (archivo inválido)';
            $detail = [
                'message' => base64_encode($exception->getMessage())
            ];
        }

        if ($exception instanceof ProblemDetailsExceptionInterface) {
            $detail = $exception->getAdditionalData();
            $status = $exception->getStatus();
            $title = $exception->getTitle();
        }

        //        if (!is_null($this->logger)) {
        //            $this->logger->crit($messages, [
        //                $logUuid,
        //                $title,
        //                $status,
        //                $detail,
        //                $exception::class,
        //                $exception->getTraceAsString()
        //            ]);
        //        }

        if ($exception instanceof DriverException) {
            $messages = 'Ha ocurrido un problema en el servidor';
            $query = [
                'sql' => $exception?->getQuery()?->getSQL(),
                'params' => $exception?->getQuery()?->getParams(),
                'types' => $exception?->getQuery()?->getTypes(),
            ];
            $state = $exception?->getSQLState();
        }

        if ($exception instanceof UniqueConstraintViolationException) {
            $messages = 'Se ha encontrado un valor duplicado';
            $detail = [
                $exception->getMessage(),
            ];
        }
        $error = [
            'title' => $title,
            'message' => $messages,
            'detail' => $detail,
            'log' => $logUuid
        ];

        if ($env === 'dev') {
            $error['exception'] = [
                'code' => $exception->getCode(),
                'exception_class' => get_class($exception),
                'message' => $exception->getMessage(),
                'query' => $query,
                'state' => $state,
                'trace' => $exception->getTrace(),
            ];

            $error['request'] = [
                'body' => $request?->getParsedBody(),
                'header' => $request?->getHeaders(),
            ];
        }

//        var_dump($status);
//        exit;
        return $this->restResponse(
            [
                'error' => $error
            ],
            intval($status)
        );
    }


    /**
     * @param array|string $messages
     * @param int $status
     * @return ResponseInterface
     */
    public function restResponse(array $messages = [], int $status = Response::STATUS_CODE_200): ResponseInterface
    {
        return new JsonResponse($messages, $status);
    }

    /**
     * @param ServerRequestInterface $request
     * @param  $instance
     * @return ResponseInterface
     */
    public function createResponse(ServerRequestInterface $request, $instance): ResponseInterface
    {
        try {
            return new JsonResponse(
                $instance
            );
        } catch (OutOfBoundsException $e) {
            throw OutOfBoundsException::create($e->getMessage());
        }
    }

    public function prepareQueryParams(ServerRequestInterface $request): PaginatorInputFilter
    {
        $queryParams = $request->getQueryParams();
        $paginatorInputFilter = new PaginatorInputFilter();
        $paginatorInputFilter->init();
        $paginatorInputFilter->setData($queryParams);
        if (!$paginatorInputFilter->isValid()) {
            throw ParametersInvalidException::create('Parámetros inválido', $paginatorInputFilter->getMessages());
        }
        return $paginatorInputFilter;
    }
}
