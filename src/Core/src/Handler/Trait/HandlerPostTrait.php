<?php

namespace Core\Handler\Trait;

use Core\Exception\UnprocessableEntityException;
use Exception;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

trait HandlerPostTrait
{
    /**
     * @param ServerRequestInterface $request
     * @return ResponseInterface
     */
    public function doPost(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $body = $request->getParsedBody();
            $this->inputFilter->setData($body);

            if (!$this->inputFilter->isValid()) {
                throw UnprocessableEntityException::create(
                    message: $this->config->getMessages()[$this->config::VALIDATION_FAIL_MESSAGE],
                    additionalData: $this->inputFilter->getMessages()
                );
            }
            $values = $this->inputFilter->getValues();
            $className = $this->config->getEntityClass();
            if (
                method_exists($this->config, 'getFkMap')
                && !empty($this->config->getFkMap())
            ) {
                $values = $this->resolveForeignKeys($values);
            }
            $data = $this->hydrator->hydrate(
                data: $values,
                object: new $className()
            );

            $values['userId'] = $body['user_id'] ?? 0;
            $this->service->create($data, $values);

            return $this->createResponse($request, [
                'uuid' => $data->getUuid(),
                'status' => 200,
                'message' => $this->config->getMessages()[$this->config::POST_SUCCESS_MESSAGE],
            ]);
        } catch (Exception $exception) {
            return $this->errorResponse(
                exception: $exception,
                request: $request
            );
        }

    }

}
