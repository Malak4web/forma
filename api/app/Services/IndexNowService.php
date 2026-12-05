<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class IndexNowService
{
    /**
     * Submit one or more URLs to IndexNow (Bing, ChatGPT Search, Yandex, Seznam).
     */
    public function submit(array $urls, ?string $host = null): array
    {
        $urls = array_values(array_filter(array_unique($urls)));
        if ($urls === []) {
            return ['ok' => false, 'status' => 0, 'message' => 'No URLs provided'];
        }

        $key = (string) config('forma.indexnow_key');
        $parsedHost = $host ?: (parse_url($urls[0], PHP_URL_HOST) ?: 'felforma.com');
        $scheme = parse_url($urls[0], PHP_URL_SCHEME) ?: 'https';
        $keyLocation = "{$scheme}://{$parsedHost}/{$key}.txt";

        $response = Http::timeout(15)->post('https://api.indexnow.org/indexnow', [
            'host' => $parsedHost,
            'key' => $key,
            'keyLocation' => $keyLocation,
            'urlList' => $urls,
        ]);

        return [
            'ok' => $response->successful() || $response->status() === 202,
            'status' => $response->status(),
            'count' => count($urls),
            'body' => $response->body(),
        ];
    }
}
