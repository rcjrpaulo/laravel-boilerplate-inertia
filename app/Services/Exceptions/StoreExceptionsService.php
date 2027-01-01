<?php

namespace App\Services\Exceptions;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class StoreExceptionsService
{
    /**
     * Sends the error data to the Bootbox API (monitoring).
     * Without BOOTBOX_URL_API/BOOTBOX_TOKEN_API in .env nothing is sent.
     *
     * @param  array<string, mixed>  $data
     */
    public function run(array $data): ?Response
    {
        $url = config('services.bootbox.url');
        $token = config('services.bootbox.token');

        if (empty($url) || empty($token)) {
            return null;
        }

        try {
            return Http::withHeaders(['accessToken' => $token])
                ->asJson()
                ->post($url.'/exceptions', $data);
        } catch (Throwable) {
            // Bootbox being down must not prevent the error response of the application
            return null;
        }
    }
}
