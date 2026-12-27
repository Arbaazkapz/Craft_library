<?php

namespace App;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Photos
{
    const BASE = 'https://photospicker.googleapis.com/v1/';

    public static function enabled(): bool
    {
        return (app()->environment('local', 'testing') || str_starts_with(config('app.url'), 'https://')) && filled(config('photos.id')) && filled(config('photos.secret'));
    }

    public function start(Request $r)
    {
        Studio::allow('media');
        abort_unless(self::enabled(), 503);
        Studio::durable();
        abort_if($r->session()->has('picker'), 409, 'Disconnect the previous selection first.');
        $state = Str::random(48);
        $r->session()->put('oauth_state', [$state, time() + 600]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query(['state' => $state, 'client_id' => config('photos.id'), 'redirect_uri' => rtrim(config('app.url'), '/').'/photos/callback', 'response_type' => 'code', 'scope' => 'https://www.googleapis.com/auth/photospicker.mediaitems.readonly']));
    }

    public function callback(Request $r)
    {
        Studio::allow('media');
        abort_unless(self::enabled(), 503);
        $state = $r->session()->pull('oauth_state');
        abort_unless($state && is_string($r->state) && $state[1] >= time() && hash_equals($state[0], $r->state), 403);
        if ($r->error === 'access_denied') {
            return redirect('/studio')->withErrors(['photos' => 'Selection cancelled.']);
        }
        abort_unless(is_string($r->code), 403);
        $exchange = Http::withoutRedirecting()->timeout(10)->asForm()->post('https://oauth2.googleapis.com/token', ['client_id' => config('photos.id'), 'client_secret' => config('photos.secret'), 'redirect_uri' => rtrim(config('app.url'), '/').'/photos/callback', 'grant_type' => 'authorization_code', 'code' => $r->code]);
        $token = $exchange->successful() ? $exchange->json('access_token') : null;
        abort_unless($token, 502);
        $created = Http::withoutRedirecting()->timeout(10)->withToken($token)->withBody('{}', 'application/json')->post(self::BASE.'sessions');
        $s = $created->successful() ? $created->json() : null;
        abort_unless(isset($s['id'],$s['pickerUri']) && str_starts_with($s['pickerUri'], 'https://photos.google.com/'), 502);
        $r->session()->put('picker', encrypt([$token, $s['id'], min(time() + 900, time() + (int) $exchange->json('expires_in', 3600), isset($s['expireTime']) ? strtotime($s['expireTime']) : PHP_INT_MAX)]));

        return redirect()->away($s['pickerUri'].'/autoclose');
    }

    public function disconnect(Request $r)
    {
        Studio::allow('media');
        $r->session()->forget('oauth_state');
        if ($value = $r->session()->pull('picker')) {
            [$token,$id] = decrypt($value);
            try {
                Http::withoutRedirecting()->timeout(10)->withToken($token)->delete(self::BASE.'sessions/'.rawurlencode($id));
            } catch (\Throwable) {
            }
            try {
                $ok = Http::withoutRedirecting()->timeout(10)->asForm()->post('https://oauth2.googleapis.com/revoke', ['token' => $token])->successful();
            } catch (\Throwable) {
                $ok = false;
            }
            if (! $ok) {
                return back()->withErrors(['photos' => 'Local session cleared. Remove access in Google Account settings.']);
            }
        }

        return back()->with('message', 'Disconnected.');
    }

    public function import(Request $r)
    {
        Studio::allow('media');
        abort_unless(self::enabled() && $r->session()->has('picker'), 403);
        $d = $r->validate(['scope' => 'required|string|max:240', 'creator_id' => 'required|exists:creators,id', 'evidence' => 'required|string|max:3000', 'alt' => 'required|string|max:180', 'consent' => 'accepted']);
        unset($d['consent']);
        [$token,$id,$expires] = decrypt($r->session()->get('picker'));
        if ($expires <= time()) {
            $this->disconnect($r);
            abort(410, 'Selection expired.');
        }
        $sessionDigest = hash('sha256', $id);
        abort_if(DB::table('picker_imports')->whereDigest($sessionDigest)->exists(), 409);
        $d['verified_at'] = now();
        $api = Http::withoutRedirecting()->timeout(10)->withToken($token);
        $selection = $api->get(self::BASE.'sessions/'.rawurlencode($id));
        if (in_array($selection->status(), [401, 403, 404, 410])) {
            $this->disconnect($r);
            abort(410);
        }
        Studio::check($selection->successful() && $selection->json('mediaItemsSet') === true, 'Finish your selection or reconnect.');
        $list = $api->get(self::BASE.'mediaItems', ['sessionId' => $id, 'pageSize' => 6])->json();
        $items = $list['mediaItems'] ?? [];
        Studio::check(count($items) > 0 && count($items) <= 5 && empty($list['nextPageToken']), 'Select one to five videos.');
        Studio::check(count(array_unique(array_column($items, 'id'))) === count($items), 'Duplicate item.');
        foreach ($items as $item) {
            $file = $item['mediaFile'];
            Studio::check(($item['type'] ?? '') === 'VIDEO' && data_get($file, 'mediaFileMetadata.videoMetadata.processingStatus') === 'READY', 'Select only ready videos.');
            Studio::check(preg_match('~^https://[a-zA-Z0-9-]+\.googleusercontent\.com/~D', $file['baseUrl']), 'Unsupported Google media host.');
        }
        $paths = [];
        try {
            foreach ($items as $item) {
                abort_if(time() >= $expires, 410);
                $url = $item['mediaFile']['baseUrl'].'=dv';
                $tmp = tmpfile();
                try {
                    $result = Http::withoutRedirecting()->timeout(100)->withToken($token)->withOptions(['sink' => $tmp, 'progress' => function ($total, $downloaded) {
                        if (max($total, $downloaded) > 209715200) {
                            throw new \RuntimeException('Too large');
                        }
                    }])->get($url);
                    abort_unless($result->status() === 200 && in_array(strtolower(trim(explode(';', $result->header('Content-Type'))[0])), ['video/mp4', 'video/quicktime', 'application/octet-stream']), 502);
                    $path = stream_get_meta_data($tmp)['uri'];
                    Studio::check(filesize($path) > 0 && filesize($path) <= 209715200, 'Invalid size.');
                    Studio::check(in_array(mime_content_type($path), ['video/mp4', 'video/quicktime']), 'Unsupported file.');
                    rewind($tmp);
                    $name = 'quarantine/'.Str::uuid();
                    $paths[] = $name;
                    abort_unless(Storage::put($name, $tmp), 503);
                } finally {
                    if (is_resource($tmp)) {
                        fclose($tmp);
                    }
                }
            }
            $ids = DB::transaction(function () use ($items, $paths, $d, $sessionDigest) {
                DB::table('picker_imports')->insert(['digest' => $sessionDigest, 'received' => now()]);
                $ids = [];
                foreach ($items as $index => $item) {
                    $d['source_id'] = hash('sha256', $item['id']);
                    $media = DB::table('media')->insertGetId($d + ['kind' => 'video', 'status' => 'queued', 'path' => $paths[$index], 'created_at' => now()]);
                    Studio::audit('photos-import', $media);
                    $ids[] = $media;
                }

                return $ids;
            });
        } catch (\Throwable) {
            Storage::delete($paths);

            return back()->withErrors(['photos' => 'Import failed. Check size and format or select again.']);
        }
        $cleanup = $this->disconnect($r);
        foreach ($ids as $media) {
            Jobs\Transcode::dispatch($media);
        }

        return $cleanup->with('message', 'Selected videos queued. Check Google Account settings for remaining access.');
    }
}
