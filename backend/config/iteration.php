<?php

return ['queue_limit' => (int) env('OPS_QUEUE_LIMIT', 100), 'free_mb' => (int) env('OPS_MIN_FREE_MB', 1024), 'proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXY_IPS', ''))), fn ($ip) => filter_var($ip, FILTER_VALIDATE_IP))), 'graph' => env('META_GRAPH_VERSION'), 'publishing' => env('PUBLIC_PUBLISHING', false), 'ads' => env('ADS_ENABLED', false), 'meta' => env('META_EMBEDS', false), 'token' => env('META_OEMBED_TOKEN'), 'scanner' => env('MEDIA_SCANNER')];
