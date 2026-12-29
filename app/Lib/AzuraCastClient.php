<?php

namespace App\Lib;

use Illuminate\Support\Facades\Http;

class AzuraCastClient
{
    public static function __callStatic($name, $arguments)
    {
        return Http::baseUrl(env('AZURA_CAST_API'))
            ->withToken(env('AZURA_CAST_AUTH_TOKEN'))
            ->asJson()
            ->$name(...$arguments);
    }
}
