<?php

namespace App\Lib;

use Illuminate\Support\Facades\Http;

class Infobip
{
    protected string $baseUrl = "https://k3xxre.api.infobip.com";

    public function whatsappOtp(string $otp, string $number): void
    {
        Http::withHeaders([
            'Authorization' => "App YOUR_API_KEY",
        ])->post("{$this->baseUrl}/whatsapp/1/message/template", [
            "messages" => [
                [
                    "from" => "201127341472",
                    "to" => str_replace('+', '', $number),
                    "content" => [
                        "templateName" => "hidaya",
                        "templateData" => [
                            "body" => ["placeholders" => [$otp]],
                            "buttons" => [
                                [
                                    "type" => "URL",
                                    "parameter" => $otp,
                                ],
                            ],
                        ],
                        "language" => "en_US",
                    ]
                ],
            ],
        ]);
    }
}
