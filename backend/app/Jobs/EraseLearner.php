<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class EraseLearner implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public function __construct(private int $id, private string $recipient) {}

    public static function request(User $user): void
    {
        DB::transaction(function () use ($user) {
            $u = User::whereRole('learner')->lockForUpdate()->findOrFail($user->id);
            if ($u->deletion_requested_at) {
                return;
            }
            DB::table('learner_links')->whereUserId($u->id)->delete();
            $u->deletion_requested_at = now();
            $u->save();
            $u->tokens()->delete();
            DB::table('erasures')->insert(['account' => $u->id, 'requested' => now()]);
            self::dispatch($u->id, $u->email)->afterCommit();
        });
    }

    public function handle(): void
    {
        $notify = DB::transaction(function () {
            $q = DB::table('erasures')->whereAccount($this->id);
            $event = $q->lockForUpdate()->first();
            if (! $event || $event->notified) {
                return false;
            }
            if ($event->completed) {
                return true;
            }
            $u = User::whereRole('learner')->whereNotNull('deletion_requested_at')->lockForUpdate()->findOrFail($this->id);
            foreach (['sessions', 'library'] as $table) {
                DB::table($table)->whereUserId($u->id)->delete();
            }
            DB::table('password_reset_tokens')->whereEmail($u->email)->delete();
            $u->tokens()->delete();
            if (DB::table('purchases')->whereUserId($u->id)->exists()) {
                $u->forceFill(['email' => Str::uuid().'@removed.invalid', 'name' => 'Removed', 'email_verified_at' => null, 'preferences' => null, 'password' => Str::random(48), 'remember_token' => null])->save();
            } else {
                $u->delete();
            }
            $q->update(['completed' => now()]);

            return true;
        });
        if (! $notify) {
            return;
        }
        if (in_array(config('mail.default'), ['log', 'array']) && ! app()->runningUnitTests()) {
            throw new \RuntimeException('Configure transactional mail.');
        }
        try {
            Mail::raw('Your account and project progress have been removed. Limited purchase records may remain for transaction reconciliation.', fn ($m) => $m->to($this->recipient)->subject('Account deletion completed'));
        } catch (\Throwable) {
            throw new \RuntimeException('Delivery failed');
        }
        DB::table('erasures')->whereAccount($this->id)->update(['notified' => now()]);
    }
}
