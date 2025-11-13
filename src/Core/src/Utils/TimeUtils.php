<?php

declare(strict_types=1);

namespace Core\Utils;

use DateTime;

trait TimeUtils
{
    /**
     * @param string $format
     * @return string
     */
    public function getNow(string $format = 'Y-m-d H:i:s'): string
    {
        $datetime = new DateTime();
        return $datetime->format($format);
    }

    public function format($date, string $format = 'Y-m-d H:i:s'): string
    {
        $datetime = new DateTime($date);
        return $datetime->format($format);
    }

    public function calulateTimeAgo($datetime)
    {
        $now = new  DateTime();
        $createAt = date_create_from_format('Y-m-d H:i:s', $datetime);

        $publicaHace = 'Publicado hace un instante';
        $dateDiff = $now->diff($createAt);
        if ($dateDiff->i > 0) {
            $publicaHace = sprintf('Publicado hace %s minuto(s)', $dateDiff->i);
        }
        if ($dateDiff->h > 0) {
            $publicaHace = sprintf('Publicado hace %s horas', $dateDiff->h);
        }

        if ($dateDiff->days > 0) {
            $publicaHace = sprintf('Publicado hace %s día(s)', $dateDiff->days);
        }

        if ($dateDiff->m > 0) {
            $publicaHace = sprintf('Publicado hace %s mes(es)', $dateDiff->m);
        }

        if ($dateDiff->y > 0) {
            $publicaHace = sprintf('Publicado hace %s año(s)', $dateDiff->y);
        }

        return $publicaHace;
    }
}
