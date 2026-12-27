<?php

use App\Models\User;
use App\Play;
use App\Studio;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schedule;

Artisan::command('studio:user {email} {role}', function () {
    $email = strtolower($this->argument('email'));
    $role = $this->argument('role');
    $password = $this->secret('New staff password (16+ characters)');
    validator(compact('password', 'email', 'role'), ['password' => 'required|string|min:16|max:72', 'email' => 'required|email|unique:users', 'role' => 'required|in:owner,editor,media,rights,reviewer,support'])->validate();
    DB::transaction(function () use ($email, $role, $password) {
        $u = new User(['name' => explode('@', $email)[0], 'email' => $email, 'password' => $password]);
        $u->role = $role;
        $u->save();
        DB::table('audit')->insert(['actor' => $u->id, 'action' => 'cli-create', 'subject' => $role, 'created_at' => now()]);
    });
});
Schedule::command('sanctum:prune-expired')->daily();
Artisan::command('play:reconcile', function () {
    if (! Play::ready()) {
        return 1;
    }
    $failed = false;
    foreach (DB::table('purchases')->whereIn('state', ['active', 'pending', 'unknown', 'completing'])->lazyById() as $p) {
        try {
            app(Play::class)->verify($p->user_id, DB::table('guides')->find($p->guide_id)->sku, decrypt($p->token));
        } catch (Throwable) {
            $failed = true;
            $this->error('Recheck purchase '.$p->id);
        }
    }

    return (int) $failed;
});
Schedule::command('play:reconcile')->hourly()->when(fn () => Play::ready())->withoutOverlapping();
Schedule::call(fn () => Studio::releaseDue())->name('release-due')->everyMinute()->withoutOverlapping();

Schedule::call(fn () => DB::table('learner_links')->where('expires', '<=', now())->delete())->name('expire-links')->hourly();
Artisan::command('studio:monitor', function () {
    $signals = ['queued' => Queue::size('default') + Queue::size('media'), 'failed' => DB::table('failed_jobs')->count(), 'free_mb' => (int) (disk_free_space(storage_path()) / 1048576)];
    $this->line(json_encode($signals));
    if ($signals['queued'] >= config('iteration.queue_limit') || $signals['failed'] || $signals['free_mb'] < config('iteration.free_mb')) {
        Log::critical('studio.capacity', $signals);

        return 1;
    }

    return 0;
});
Schedule::command('studio:monitor')->everyFiveMinutes()->withoutOverlapping();
