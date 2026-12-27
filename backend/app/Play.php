<?php

namespace App;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class Play
{
    public static function ready(): bool
    {
        return config('studio.enabled') && config('studio.package') && (! app()->isProduction() || (config('studio.audience') && config('studio.email') && config('studio.subscription'))) && is_readable(config('studio.key') ?? '');
    }

    public static function account($user)
    {
        return hash_hmac('sha256', 'play:'.$user, config('app.key'));
    }

    protected function client()
    {
        $key = new ServiceAccountCredentials('https://www.googleapis.com/auth/androidpublisher', config('studio.key'));

        return Http::withoutRedirecting()->acceptJson()->timeout(10)->withToken($key->fetchAuthToken()['access_token']);
    }

    public function verify($user, $sku, $token, bool $clientCompletion = false, bool $clientCompleted = false)
    {
        abort_unless(self::ready(), 503);
        $guide = DB::table('guides')->whereSku($sku)->whereNotNull('approved_at')->first();
        abort_unless($guide, 404);
        $digest = hash('sha256', $token);

        return Cache::lock("purchase:$digest", 90)->block(5, function () use ($user, $sku, $token, $guide, $digest, $clientCompletion, $clientCompleted) {
            $old = DB::table('purchases')->whereDigest($digest)->first();
            abort_if($old && ($old->user_id != $user || $old->guide_id != $guide->id), 403);
            if (DB::table('voided_receipts')->whereDigest($digest)->exists()) {
                if ($old) {
                    DB::table('purchases')->whereDigest($digest)->update(['state' => 'revoked', 'updated_at' => now()]);
                }

                return ['state' => 'revoked'];
            }
            $base = 'https://androidpublisher.googleapis.com/androidpublisher/v3/applications/'.rawurlencode(config('studio.package')).'/purchases/';
            $encoded = rawurlencode($token);
            try {
                $client = $this->client();
                $result = $client->get($base.'productsv2/tokens/'.$encoded);
            } catch (\Throwable) {
                abort(503, 'Verification unavailable');
            }
            abort_unless($result->successful(), $result->status() === 404 ? 422 : 503);
            $d = $result->json();
            abort_unless(($d['packageName'] ?? config('studio.package')) === config('studio.package') && ($d['productLineItem'][0]['quantity'] ?? 1) === 1, 403);
            abort_unless(($d['obfuscatedExternalAccountId'] ?? null) === self::account($user) && count($d['productLineItem'] ?? []) === 1 && $d['productLineItem'][0]['productId'] === $sku, 403);
            abort_if(app()->isProduction() && isset($d['testPurchaseContext']), 403);
            $state = match (data_get($d, 'purchaseStateContext.purchaseState')) {
                'PURCHASED' => 'active','CANCELLED' => 'revoked','PENDING' => 'pending',default => 'unknown'
            };
            if ($state === 'active' && ($d['productLineItem'][0]['refundableQuantity'] ?? 1) === 0) {
                $state = 'revoked';
            }
            if ($old && $old->state === 'revoked') {
                $state = 'revoked';
            }
            if ($state === 'active' && ($d['acknowledgementState'] ?? '') !== 'ACKNOWLEDGEMENT_STATE_ACKNOWLEDGED') {
                abort_unless(($d['acknowledgementState'] ?? null) === 'ACKNOWLEDGEMENT_STATE_PENDING', 503);
                if ($clientCompleted || ($old && $old->state === 'completing' && $old->updated_at > now()->subMinutes(2)->toDateTimeString())) {
                    abort(503, 'Store confirmation pending.');
                }
                if ($clientCompletion) {
                    DB::table('purchases')->updateOrInsert(compact('digest'), ['guide_id' => $guide->id, 'user_id' => $user, 'state' => 'completing', 'token' => encrypt($token), 'updated_at' => now(), 'created_at' => $old?->created_at ?? now()]);

                    return ['state' => 'requires_completion'];
                }
                try {
                    $ok = $this->client()->withBody('{}', 'application/json')->post($base.'products/'.rawurlencode($sku).'/tokens/'.$encoded.':acknowledge')->successful();
                } catch (\Throwable) {
                    $ok = false;
                }
                abort_unless($ok, 503);
            }

            DB::table('purchases')->updateOrInsert(compact('digest'), ['guide_id' => $guide->id, 'user_id' => $user, 'state' => $state, 'token' => encrypt($token), 'updated_at' => now(), 'created_at' => $old?->created_at ?? now()]);

            return compact('state');
        });
    }
}
