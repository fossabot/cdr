<?php

namespace Core\Handler\Trait;

use Core\Exception\UnprocessableEntityException;
use Exception;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

trait HandlerPatchTrait
{
    public function doPatch(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $uuid = $request->getAttribute('uuid');
            $body = $request->getParsedBody();
            $this->validateUuid($uuid);

            $this->inputFilter->setData($body);

            if (!$this->inputFilter->isValid()) {
                throw UnprocessableEntityException::create(
                    message: $this->config->getMessages()[$this->config::VALIDATION_FAIL_MESSAGE],
                    additionalData: $this->inputFilter->getMessages()
                );
            }

            $data = $this->service->findByUuid($uuid);

            $className = $this->config->getEntityClass();
            $values = $this->inputFilter->getValues();

//exit;
            if (
                method_exists($this->config, 'getFkMap')
                && !empty($this->config->getFkMap())
            ) {
                $values = $this->resolveForeignKeys($values);
            }
            $newObject = $this->hydrator->hydrate(
                data: $values,
                object: new $className()
            );
//            var_dump($newObject);
//            exit;
//            return new JsonResponse(
//                [
//                    'ddd'=>$values,
//                'xxx'=> $newObject->getIsCollection(),
//            ]
//            );


            $values['userId'] = $body['user_id'];
            $this->service->update($data, $newObject, $values);

            return $this->createResponse($request, [
                'uuid' => $data->getUuid(),
                'status' => 200,
                'message' => $this->config->getMessages()[$this->config::PATCH_SUCCESS_MESSAGE],
            ]);
        } catch (Exception $exception) {
            return $this->errorResponse(
                exception: $exception,
                request: $request
            );
        }
    }
}
