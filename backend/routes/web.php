<?php

use App\Catalogue;
use App\Credentials;
use App\Jobs\EraseLearner;
use App\Jobs\Transcode;
use App\LearnerLinks;
use App\Media;
use App\Models\User;
use App\Photos;
use App\Studio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::view('/', 'login')->name('login');
Route::post('/login', function (Request $r) {
    $credentials = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
    if (! Auth::attempt($credentials + ['role' => ['owner', 'reviewer', 'rights', 'editor', 'support', 'media']])) {
        return back()->withErrors(['email' => 'Staff login failed.']);
    }
    $r->session()->regenerate();
    Studio::audit('login', Auth::id());

    return redirect('/studio');
})->middleware('throttle:5,1,staff-login');
Route::middleware('auth')->group(function () {
    Route::post('/logout', function (Request $r) {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/');
    });
    Route::get('/studio/{id?}', function ($id = null) {
        Studio::allow('reviewer', 'rights', 'media', 'editor', 'support');
        $finance = in_array(Auth::user()->role, ['owner', 'support']);
        $purchases = $finance ? DB::table('purchases')->select('id', 'user_id', 'guide_id', 'state', 'updated_at')->latest('updated_at')->limit(100)->get() : [];
        if (Auth::user()->role === 'support') {
            return view('studio', compact('purchases'));
        }
        $filter = is_string(request('filter')) ? request('filter') : null;
        $live = DB::table('versions')->whereState('published')->pluck('id', 'project_id');
        $versions = DB::table('versions')->when($filter, fn ($q, $f) => $q->where(fn ($q) => $q->whereLike('title', "%$f%")->orWhere('state', $f)))->orderByDesc('id')->paginate(25)->withQueryString();
        $v = $id ? DB::table('versions')->find($id) : null;
        abort_if($id && ! $v, 404);
        $creators = DB::table('creators')->get();
        $assets = DB::table('media')->get();
        $categories = DB::table('categories')->get();
        $subs = DB::table('subcategories')->get();
        $guide = DB::table('guides')->whereVersionId($id)->first();
        $reviews = DB::table('reviews')->whereVersionId($id)->get();
        $audit = Auth::user()->role === 'owner' ? DB::table('audit')->latest()->limit(50)->get() : [];

        return view('studio', compact('filter', 'live', 'versions', 'v', 'assets', 'creators', 'categories', 'subs', 'guide', 'reviews', 'audit', 'purchases') + Studio::parts($id));
    })->whereNumber('id');
    Route::get('/inspect/{type}/{id}', function ($type, $id) {
        Studio::allow('editor', 'reviewer', 'rights', 'media');
        abort_unless(in_array($type, ['media', 'guides']), 404);
        $asset = DB::table($type)->find($id);
        abort_unless($asset, 404);
        if ($type === 'media') {
            abort_unless($asset->status === 'ready', 409);
            if (in_array($asset->kind, ['youtube', 'instagram'])) {
                return redirect()->away($asset->path);
            }
        }

        return Storage::response($asset->path);
    });
    Route::post('/studio/{action}/{id?}', function (Request $r, $action, $id = null) {
        return DB::transaction(function () use ($r, $action, $id) {
            switch ($action) {
                case 'save':return redirect('/studio/'.Studio::draft($r));
                case 'review':Studio::review($r, $id);
                    break;
                case 'pdf':Studio::pdf($id, $r);
                    break;
                case 'withdraw':
                    Studio::allow('rights');
                    $r->validate(['confirm' => 'accepted']);
                    abort_unless(DB::table('media')->whereId($id)->whereNull('withdrawn_at')->update(['withdrawn_at' => now()]), 409);
                    Studio::audit('permission-withdrawn', $id);
                    break;
                case 'retry':
                    Studio::allow('media');
                    abort_unless(DB::table('media')->whereId($id)->whereKind('video')->whereStatus('failed')->update(['status' => 'queued']), 409);
                    Studio::audit('retry', $id);
                    Transcode::dispatch($id)->afterCommit();
                    break;
                case 'media':Media::add($r);
                    break;
                case 'creator':Studio::allow('editor');
                    $d = $r->validate(['name' => 'required|string|max:160', 'credit' => 'required|string|max:1000', 'profile' => 'nullable|url:https|max:250', 'contact' => 'nullable|string|max:300']);
                    if ($r->contact) {
                        $d['contact'] = encrypt($r->contact);
                    }Studio::audit('creator', DB::table('creators')->insertGetId($d));
                    break;
                case 'section':Studio::allow('editor');
                    Studio::audit('section', DB::table('subcategories')->insertGetId($r->validate(['name' => 'required|string|max:100', 'category_id' => 'required|exists:categories,id'])));
                    break;
                default:abort(404);
            }

            return back()->with('message', 'Changes saved.');
        });
    })->whereNumber('id')->middleware('throttle:40,1,studio');
});
Route::middleware(['auth', 'throttle:12,1,photos'])->prefix('photos')->controller(Photos::class)->group(function () {
    Route::post('start', 'start');
    Route::get('callback', 'callback')->name('photos.callback');
    Route::post('import', 'import');
    Route::post('disconnect', 'disconnect');
});
Route::get('/watch/{id}', function ($id) {
    $v = (object) Catalogue::detail($id);
    $asset = $v->assets->firstWhere('id', request('media', $v->video));
    abort_unless($asset && $asset->kind !== 'image', 404);

    $origin = match ($asset->kind) {
        'youtube' => 'https://www.youtube.com','instagram' => 'https://www.instagram.com',default => "'none'"
    };

    return response()->view('watch', compact('v', 'asset'))->header('Cache-Control', 'no-store')->header('Content-Security-Policy', "base-uri 'none'; form-action 'none'; object-src 'none'; frame-ancestors 'none'; frame-src $origin; script-src $origin");
})->whereNumber('id')->middleware('throttle:60,1,watch')->name('watch');

Route::view('/delete-account', 'delete')->middleware('throttle:20,1,delete-page');
Route::post('/delete-account', function (Request $r) {
    $r->validate(['email' => 'required|email', 'password' => 'required|string', 'confirm' => 'accepted']);
    $u = User::whereRole('learner')->whereEmail(strtolower($r->email))->first();
    if (! Credentials::match($u, $r->password)) {
        return back()->withErrors(['email' => 'Unable to confirm account.']);
    }
    EraseLearner::request($u);

    return back()->with('message', 'Deletion requested. Your session access has been revoked.');
})->middleware('throttle:5,1,delete-submit');
Route::post('/controls/ads', function (Request $r) {
    Studio::allow();
    $r->validate(['placement' => 'required|in:home,explore,category,master', 'enabled' => 'required|boolean']);
    abort_if($r->boolean('enabled') && ! config('iteration.ads'), 403);
    DB::transaction(function () use ($r) {
        DB::table('controls')->updateOrInsert(['name' => $r->placement], ['enabled' => $r->boolean('enabled')]);
        Studio::audit($r->boolean('enabled') ? 'ads-enabled' : 'ads-disabled', $r->placement);
    });

    return back()->with('message', 'Placement updated.');
})->middleware(['auth', 'throttle:40,1,studio']);

Route::get('/account/{purpose}', fn ($purpose) => response()->view('account', compact('purpose'))->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer'))->whereIn('purpose', ['verify', 'reset']);
Route::post('/account/{purpose}', [LearnerLinks::class, 'consume'])->whereIn('purpose', ['verify', 'reset'])->middleware('throttle:10,1,links');
