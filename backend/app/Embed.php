<?php

namespace App;

use Illuminate\Support\Facades\Http;

class Embed
{
    public static function configured(): bool
    {
        return config('iteration.meta') === true && filled(config('iteration.token')) && preg_match('/^v[1-9][0-9]*\.0$/D', (string) config('iteration.graph'));
    }

    public static function instagram(string $url): bool
    {
        if (! self::configured()) {
            return false;
        }
        try {
            $response = Http::withToken(config('iteration.token'))->withoutRedirecting()->timeout(5)->get('https://graph.facebook.com/'.config('iteration.graph').'/instagram_oembed', ['url' => $url, 'omitscript' => 'true']);

            return $response->successful() && filled($response->json('html'));
        } catch (\Throwable) {
            return false;
        }
    }
}
