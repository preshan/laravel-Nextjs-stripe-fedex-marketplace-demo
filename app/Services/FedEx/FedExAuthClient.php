<?php

namespace App\Services\FedEx;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class FedExAuthClient
{
    public function hasCredentials(): bool
    {
        return filled(config('services.fedex.client_id'))
            && filled(config('services.fedex.client_secret'));
    }

    public function accessToken(bool $forceRefresh = false): string
    {
        $cacheKey = 'fedex_oauth_token_'.md5((string) config('services.fedex.token_url'));

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, 3300, function () {
            $response = Http::asForm()
                ->acceptJson()
                ->post(config('services.fedex.token_url'), [
                    'grant_type' => 'client_credentials',
                    'client_id' => config('services.fedex.client_id'),
                    'client_secret' => config('services.fedex.client_secret'),
                ]);

            if (! $response->successful()) {
                throw new \RuntimeException(
                    'FedEx OAuth failed ('.$response->status().'): '.$response->body()
                );
            }

            $token = $response->json('access_token');
            if (! filled($token)) {
                throw new \RuntimeException('FedEx OAuth response missing access_token.');
            }

            return $token;
        });
    }
}
