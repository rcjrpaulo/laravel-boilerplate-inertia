<?php

namespace App\Services\Exceptions;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class StoreExceptionsService
{
    /**
     * Envia os dados do erro para a API do Bootbox (monitoramento).
     * Sem BOOTBOX_URL_API/BOOTBOX_TOKEN_API no .env nada é enviado.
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
            // Bootbox fora do ar não pode impedir a resposta de erro da aplicação
            return null;
        }
    }
}
