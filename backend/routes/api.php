<?php

use App\Catalogue;
use App\Credentials;
use App\Health;
use App\Jobs\EraseLearner;
use App\Learner;
use App\LearnerLinks;
use App\LibrarySync;
use App\Models\User;
use App\Play;
use App\PlayNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

// Name every rate limit. Unnamed limits share one counter per visitor, so browsing would use up the purchase allowance.
// Photos have a separate, larger allowance because one screen can load dozens of signed images.
Route::get('v1/assets/{id}/{asset}', fn ($id, $asset) => Catalogue::asset($id, $asset))->whereNumber(['id', 'asset'])->middleware(['throttle:600,1,assets', 'signed'])->name('asset');
Route::prefix('v1')->middleware('throttle:100,1,api')->group(function () {
    Route::get('placements', function () {
        $flags = DB::table('controls')->pluck('enabled', 'name');

        return collect(['master', 'home', 'explore', 'category'])->mapWithKeys(fn ($key) => [$key => config('iteration.ads') && (bool) ($flags[$key] ?? false)]);
    });
    Route::get('categories', fn () => ['data' => DB::table('categories')->get(), 'sections' => DB::table('subcategories')->get()]);
    Route::get('projects', fn (Request $r) => Catalogue::listing($r));
    Route::get('projects/{id}', fn ($id) => Catalogue::detail($id))->whereNumber('id');
    Route::post('events', function (Request $r) {
        $r->validate(['event' => 'required|in:open,start,finish,save,download', 'consent' => 'accepted']);
        if ($r->bearerToken()) {
            $u = $r->user('sanctum');
            abort_unless($u && data_get(json_decode($u->preferences ?? '{}'), 'analytics') === true, 403);
        }
        $key = ['event' => $r->event, 'day' => today()->toDateString()];
        DB::table('events')->insertOrIgnore($key + ['count' => 0]);
        DB::table('events')->where($key)->increment('count');

        return response()->noContent();
    });
    Route::post('auth/{mode}', function (Request $r, $mode) {
        if (in_array($mode, ['verify', 'reset'], true)) {
            return LearnerLinks::issue($r, $mode);
        }
        $register = $mode === 'register';
        $d = $r->validate(['email' => 'required|string|email|max:190', 'password' => ['required', 'string', $register ? 'min:12' : 'min:1', LearnerLinks::byteLimit()]]);
        $d['email'] = strtolower($d['email']);
        if ($register) {
            LearnerLinks::requireMail();
            $u = User::firstOrCreate(['email' => $d['email']], ['password' => $d['password'], 'name' => 'Maker']);
            if ($u->wasRecentlyCreated) {
                return LearnerLinks::issue($r, 'verify');
            }

            return response()->json(['status' => 'check_email'], 202);
        }

        return DB::transaction(function () use ($d) {
            $user = User::whereEmail($d['email'])->whereRole('learner')->lockForUpdate()->first();
            abort_unless(Credentials::match($user, $d['password']) && ! $user->deletion_requested_at, 401);
            abort_unless($user->email_verified_at, 403, 'Verify your email first.');

            return ['token' => $user->createToken('android', ['learner'], now()->addDays(30))->plainTextToken, 'id' => $user->id, 'account' => Play::account($user->id)];
        });
    })->whereIn('mode', ['register', 'login', 'verify', 'reset'])->middleware('throttle:6,1,auth');
    Route::middleware(['auth:sanctum', Learner::class])->group(function () {
        Route::post('logout', function (Request $r) {
            $r->user()->currentAccessToken()->delete();

            return response()->noContent();
        });
        Route::get('library', fn (Request $r) => ['data' => LibrarySync::all($r->user()->id)]);
        Route::put('library/{id}', fn (Request $r, $id) => LibrarySync::save($r, $id))->whereNumber('id');
        $history = function ($u) {
            $permitted = Catalogue::permitted(DB::table('versions as candidate'), 'candidate')
                ->where(fn ($q) => $q->whereNull('candidate.expires')->orWhere('candidate.expires', '>', today()->toDateString()))
                ->select('candidate.id');

            return DB::table('purchases')->join('guides', 'guides.id', '=', 'guide_id')->join('versions', 'versions.id', '=', 'version_id')
                ->leftJoinSub($permitted, 'usable', 'usable.id', '=', 'version_id')
                ->whereUserId($u)->get(['guide_id', 'sku', 'version_id', 'title', 'revision', 'guides.digest', 'purchases.state', 'purchases.updated_at', 'usable.id as usable_id', 'guides.approved_at'])
                ->map(function ($record) {
                    $record->available = $record->state === 'active' && $record->usable_id && $record->approved_at;
                    unset($record->usable_id,$record->approved_at);

                    return $record;
                });
        };
        Route::get('purchases', fn (Request $r) => ['data' => $history($r->user()->id)]);
        Route::post('verify', function (Request $r, Play $play) {
            $r->validate(['sku' => 'required|string|max:120', 'token' => 'required|string|max:4096']);

            return $play->verify($r->user()->id, $r->sku, $r->token, $r->boolean('client_completion'), $r->boolean('client_completed'));
        })->middleware('throttle:15,1,verify');
        Route::post('guides/{id}', function (Request $r, $id, Play $play) {
            $p = DB::table('purchases')->whereUserId($r->user()->id)->whereGuideId($id)->whereState('active')->first();
            abort_unless($p, 403);
            $g = DB::table('guides')->find($id);
            abort_unless($g->approved_at && Catalogue::permitted(DB::table('versions'), 'versions')->whereId($g->version_id)->where(fn ($q) => $q->whereNull('expires')->orWhere('expires', '>', today()->toDateString()))->exists(), 403);
            abort_unless($play->verify($p->user_id, $g->sku, decrypt($p->token))['state'] === 'active', 403);

            return ['url' => URL::temporarySignedRoute('pdf', now()->addMinutes(3), ['purchase' => $p->id]), 'digest' => $g->digest];
        });
        Route::get('pdf/{purchase}', function (Request $r, $purchase) {
            $p = DB::table('purchases')->whereUserId($r->user()->id)->whereState('active')->find($purchase);
            abort_unless($p, 403);
            $g = DB::table('guides')->find($p->guide_id);
            abort_unless(Catalogue::permitted(DB::table('versions'), 'versions')->whereId($g->version_id)->where(fn ($q) => $q->whereNull('expires')->orWhere('expires', '>', today()->toDateString()))->exists(), 403);

            abort_unless($g->approved_at, 403);

            return Storage::download($g->path, 'guide.pdf', ['Cache-Control' => 'private, no-store']);
        })->name('pdf')->middleware('signed');
        Route::get('me', fn (Request $r) => ['email' => $r->user()->email, 'preferences' => json_decode($r->user()->preferences ?? '{}'), 'library' => LibrarySync::all($r->user()->id), 'purchases' => $history($r->user()->id)]);
        Route::put('me', function (Request $r) {
            $d = $r->validate(['analytics' => 'required|boolean', 'awake' => 'required|boolean']);
            DB::transaction(function () use ($r, $d) {
                $user = User::whereNull('deletion_requested_at')->lockForUpdate()->findOrFail($r->user()->id);
                $user->forceFill(['preferences' => json_encode($d)])->save();
            });

            return $d;
        });
        Route::delete('me', function (Request $r) {
            abort_unless(is_string($r->password) && Hash::check($r->password, $r->user()->password), 403);
            EraseLearner::request($r->user());

            return response()->json(['status' => 'deletion_requested'], 202);
        });
    });
});
Route::post('v1/play/notifications', PlayNotification::class)->middleware('throttle:180,1,play');
// Live: the application started. It never touches the database, so a database fault cannot make the host restart the server in a loop.
// Ready: the catalogue can be served. Neither needs an account, and the host's frequent live checks are not rate limited.
Route::get('v1/health/live', fn () => response()->json(['status' => 'ok'])->header('Cache-Control', 'no-store'));
Route::get('v1/health/ready', fn () => Health::ready());
// Kept for monitors that already use it.
Route::get('v1/health', function () {
    try {
        DB::select('SELECT 1');
        Storage::disk()->exists('health/probe');

        return ['status' => 'ok'];
    } catch (Throwable) {
        return response()->json(['status' => 'unavailable'], 503);
    }
})->middleware('throttle:10,1,health');
