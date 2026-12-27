<?php

namespace App;

use Google\Auth\AccessToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PlayNotification
{
    public function __invoke(Request $r, Play $play)
    {
        abort_unless(Play::ready() && config('studio.audience') && config('studio.email') && config('studio.subscription'), 503);
        abort_unless($r->bearerToken(), 401);
        try {
            $claims = app(AccessToken::class)->verify($r->bearerToken(), ['audience' => config('studio.audience'), 'issuer' => 'https://accounts.google.com']);
        } catch (\Throwable) {
            abort(401);
        }
        abort_unless(($claims['email_verified'] ?? false) === true && ($claims['email'] ?? null) === config('studio.email') && $r->subscription === config('studio.subscription'), 403);
        $r->validate(['message.messageId' => 'required|string|max:120', 'message.data' => 'required|string|max:50000']);
        $msg = json_decode(base64_decode($r->input('message.data'), true) ?: '', true);
        abort_unless(is_array($msg) && ($msg['packageName'] ?? null) === config('studio.package'), 422);
        $message = $r->input('message.messageId');

        return Cache::lock('notification:'.hash('sha256', $message), 120)->block(3, function () use ($play, $msg, $message) {
            if (DB::table('purchase_events')->whereMessage($message)->exists()) {
                return response()->noContent();
            }
            $token = data_get($msg, 'oneTimeProductNotification.purchaseToken') ?? data_get($msg, 'voidedPurchaseNotification.purchaseToken');
            $purchase = is_string($token) ? DB::table('purchases')->whereDigest(hash('sha256', $token))->first() : null;
            $result = 'unmatched';
            if (isset($msg['voidedPurchaseNotification'])) {
                abort_unless(is_string($token) && $token !== '' && strlen($token) <= 4096 && ! isset($msg['oneTimeProductNotification']), 422);
                $digest = hash('sha256', $token);
                Cache::lock("purchase:$digest", 90)->block(5, function () use ($digest) {
                    DB::transaction(function () use ($digest) {
                        DB::table('voided_receipts')->insertOrIgnore(['digest' => $digest, 'received' => now()]);
                        DB::table('purchases')->whereDigest($digest)->update(['state' => 'revoked', 'updated_at' => now()]);
                    });
                });
                $result = 'revoked';
            } elseif ($purchase) {
                $sku = DB::table('guides')->find($purchase->guide_id)->sku;
                abort_unless(data_get($msg, 'oneTimeProductNotification.sku') === $sku, 422);
                $result = $play->verify($purchase->user_id, $sku, $token)['state'];
            }
            DB::table('purchase_events')->insert(['message' => $message, 'purchase_id' => $purchase?->id, 'result' => $result, 'created_at' => now()]);

            return response()->noContent();
        });
    }
}
