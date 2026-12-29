<?php

namespace App\Lib;

use Illuminate\Support\Facades\Http;

class AzuraCastClient
{
    public static function __callStatic($name, $arguments)
    {
        return Http::baseUrl('http://18.119.177.250/api')
            ->withToken('YOUR_API_TOKEN')
            ->asJson()
            ->$name(...$arguments);
    }
}
