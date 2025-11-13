<?php

namespace Core\Handler\Trait;

use Psr\Http\Message\ServerRequestInterface;

trait RequestUtisTrait
{
    public function getUuid(ServerRequestInterface $request)
    {
        $uuid = $request->getAttribute('uuid');
        if (!is_null($uuid)) {
            $this->validateUuid($uuid);
        }
        return $uuid;
    }
}
