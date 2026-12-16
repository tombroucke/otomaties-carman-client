<?php

namespace Otomaties\CarmanClient;

class Carman
{

    /**
     * Edit page of the record in the Carman app
     */
    public static function resourceUrl(string $resource, int $carmanId): string
    {
        return implode('/', [
            rtrim(config('carman-client.app_url'), '/'),
            config('carman-client.company'),
            $resource.'/'.$carmanId.'/edit',
        ]);
    }
    /**
     * Edit page of the record in the Carman app
     */
    public static function url(): string
    {
        return implode('/', [
            rtrim(config('carman-client.app_url'), '/'),
            config('carman-client.company'),
        ]);
    }
}
