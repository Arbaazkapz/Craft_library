<?php

namespace App;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class LearnerLinks
{
    public static function requireMail(): void
    {
        if (! app()->runningUnitTests()) {
            abort_unless(config('mail.default') === 'smtp' && str_starts_with(config('app.url'), 'https://'), 503);
        }
    }

    public static function issue(Request $r, string $purpose)
    {
        self::requireMail();
        $email = strtolower($r->validate(['email' => 'required|string|email|max:190'])['email']);
        RateLimiter::attempt('learner-link:'.$purpose.hash('sha256', $email), 3, function () use ($email, $purpose) {
            $secret = bin2hex(random_bytes(32));
            $digest = hash('sha256', $secret);
            $send = DB::transaction(function () use ($email, $purpose, $digest) {
                $u = User::whereEmail($email)->whereRole('learner')->whereNull('deletion_requested_at')->lockForUpdate()->first();
                if (! $u || (bool) $u->email_verified_at !== ($purpose === 'reset')) {
                    return false;
                }
                DB::table('learner_links')->updateOrInsert(['user_id' => $u->id, 'purpose' => $purpose], ['digest' => $digest, 'expires' => now()->addMinutes(30)]);

                return true;
            });
            if ($send) {
                $title = $purpose === 'reset' ? 'Reset your password' : 'Verify your email';
                $link = rtrim(config('app.url'), '/').'/account/'.$purpose.'#'.$secret;
                try {
                    Mail::raw("$title within 30 minutes. Ignore this if you did not request it.\n$link", fn ($m) => $m->to($email)->subject($title));
                } catch (\Throwable) {
                    DB::table('learner_links')->whereDigest($digest)->delete();
                    \Log::error('Learner mail delivery failed');
                }
            }
        }, 600);

        return response()->json(['status' => 'check_email'], 202);
    }

    public static function consume(Request $r, string $purpose)
    {
        $rules = ['secret' => 'required|string|size:64'];

        $rules['password'] = ['required', 'string', 'min:12', 'confirmed', self::byteLimit()];

        $data = $r->validate($rules);
        $digest = hash('sha256', $data['secret']);
        DB::transaction(function () use ($purpose, $data, $digest) {
            $q = DB::table('learner_links')->where(compact('purpose', 'digest'));
            $u = User::whereRole('learner')->whereNull('deletion_requested_at')->lockForUpdate()->find($q->value('user_id'));
            abort_unless($u && $q->where('expires', '>', now())->delete() === 1, 410, 'Expired or already used.');
            $u->password = $data['password'];
            if ($purpose === 'verify') {
                $u->email_verified_at = now();
            }
            $u->save();
            $u->tokens()->delete();
            DB::table('learner_links')->whereUserId($u->id)->delete();
        });

        return response('Done. Return to the app and sign in.')->header('Cache-Control', 'no-store');
    }

    public static function byteLimit(): \Closure
    {
        return function ($key, $value, $fail) {
            if (! is_string($value) || strlen($value) > 72 || str_contains($value, chr(0))) {
                $fail('Use at most 72 bytes.');
            }
        };
    }
}
