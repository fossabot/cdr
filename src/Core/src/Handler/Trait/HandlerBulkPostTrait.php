<?php

namespace Core\Handler\Trait;

use Core\Exception\UnprocessableEntityException;
use Core\InputFilter\BulkInputFilter;
use Exception;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

trait HandlerBulkPostTrait
{
    public function doPost(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $body = $request->getParsedBody();
            $bulkValidator = new BulkInputFilter(
                config: $this->config
            );
            $bulkValidator->setItemInputFilter($this->inputFilter);
            $bulkValidator->init();
            $bulkValidator->setData(data: $body);

            if (!$bulkValidator->isValid()) {
                throw UnprocessableEntityException::create(
                    message: $this->config->getMessages()[$this->config::VALIDATION_FAIL_MESSAGE],
                    additionalData: $bulkValidator->getMessages()
                );
            }
            $values = $bulkValidator->getValues();

            if ($this->hasForeignKeyUuids()) {
                $objs = $this->collectionHydrator->hydrate($this->bulkPrepare($values));

            } else {
                $objs = $this->collectionHydrator->hydrate($values[$this->config->getBodyBulkField()]);
            }

            $results = $this->service->bulkCreate($objs, [
                'userId' => $body['user_id']
            ]);

            return new JsonResponse([
                'uuids' => array_column($this->collectionHydrator->extract($results), 'uuid'),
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

    public function hasForeignKeyUuids(): bool
    {
        return method_exists($this->config, 'getFkMap')
            && !empty($this->config->getFkMap());
    }
}
