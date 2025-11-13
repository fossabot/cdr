<?php

namespace Core\Handler\Trait;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

trait HandlerDeleteTrait
{
    public function doDelete(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $uuid = $request->getAttribute('uuid');
            $this->validateUuid($uuid);

            $body = $request->getParsedBody();

            $data = $this->service->findByUuid($uuid);

            $this->service->archive($data, [
                'userId' => $body['user_id'] ?? null
            ]);

            return $this->createResponse($request, [
                'uuid' => $data->getUuid(),
                'status' => 200,
                'message' => $this->config->getMessages()[$this->config::DELETE_SUCCESS_MESSAGE],
            ]);
        } catch (Throwable $exception) {
            return $this->errorResponse(
                exception: $exception,
                request: $request
            );
        }
    }
}
