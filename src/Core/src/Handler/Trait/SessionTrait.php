<?php

namespace Core\Handler\Trait;

trait SessionTrait
{
    public function addUserIdToPayload(array $body, string $field, string $userId): mixed
    {
        $body[$field] = array_map(function ($item) use ($userId) {
            $item['oauth_user_id'] = $userId;
            return $item;
        }, $body[$field]);
        return $body;
    }
}
