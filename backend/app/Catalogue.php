<?php

namespace App;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class Catalogue
{
    public static function permitted($query, string $version)
    {
        return $query->whereNotExists(function ($q) use ($version) {
            $q->from('media as blocked')->selectRaw('1')
                ->where(fn ($q) => $q->whereNotNull('blocked.withdrawn_at')->orWhere('blocked.valid_until', '<=', today()->toDateString()))
                ->where(fn ($q) => $q->whereColumn('blocked.id', "$version.cover")->orWhereColumn('blocked.id', "$version.video")
                    ->orWhereExists(fn ($steps) => $steps->from('steps as ref')->selectRaw('1')->whereColumn('ref.version_id', "$version.id")
                        ->where(fn ($s) => $s->whereColumn('ref.image', 'blocked.id')->orWhereColumn('ref.video_id', 'blocked.id'))));
        });
    }

    public static function live()
    {
        return self::permitted(DB::table('versions as v'), 'v')->join('subcategories as s', 's.id', '=', 'v.subcategory_id')->join('categories as c', 'c.id', '=', 's.category_id')->join('creators as a', 'a.id', '=', 'v.creator_id')->join('projects as p', 'p.id', '=', 'v.project_id')->where('v.state', 'published')
            // Real projects need the publishing switch. Samples need the test switch. With neither, nothing is visible.
            ->where(fn ($q) => $q->whereRaw('1=0')
                ->when(config('iteration.publishing'), fn ($q) => $q->orWhere('p.sample', false))
                ->when(Samples::enabled(), fn ($q) => $q->orWhere('p.sample', true)))
            ->where(fn ($q) => $q->whereNull('expires')->orWhere('expires', '>', today()->toDateString()))->select('v.id', 'project_id', 'v.title', 'revision', 'difficulty', 'minutes', 'description', 'cover', 'outcome', 'safety', 'dimensions', 'troubleshooting', 'substitutions', 'finishing', 'notice', 'offline', 'video', 'subcategory_id', 'category_id', 's.name as section', 'c.name as category', 'craft', 'a.credit', 'a.profile', 'p.sample');
    }

    public static function listing($r)
    {
        $r->validate(['q' => 'nullable|string|max:100', 'category' => 'nullable|integer', 'section' => 'nullable|integer', 'level' => 'nullable|in:Beginner,Intermediate,Advanced', 'minutes' => 'nullable|integer|min:1', 'page' => 'nullable|integer|min:1']);
        $q = self::live();
        if ($r->q) {
            $q->where(fn ($q) => $q->whereLike('v.title', "%$r->q%")->orWhereLike('description', "%$r->q%")->orWhereIn('v.id', DB::table('materials')->whereLike('name', "%$r->q%")->select('version_id')));
        }
        foreach (['category' => 'category_id', 'section' => 'subcategory_id', 'level' => 'difficulty'] as $key => $col) {
            if ($r->$key) {
                $q->where($col, $r->$key);
            }
        }
        if ($r->minutes) {
            $q->where('minutes', '<=', $r->minutes);
        }

        return $q->orderByDesc('v.updated_at')->orderByDesc('v.id')->paginate(20)->through(function ($v) {
            $v->cover = self::link($v->id, $v->cover);
            unset($v->video);

            return $v;
        });
    }

    public static function link($id, $asset)
    {
        return self::signed(compact('id', 'asset'));
    }

    /** Valid for 60 to 75 minutes. The address stays the same within each quarter hour so the app can reuse a loaded image. */
    private static function signed(array $parameters): string
    {
        return URL::temporarySignedRoute('asset', now()->startOfHour()->addMinutes(intdiv(now()->minute, 15) * 15 + 75), $parameters);
    }

    public static function detail($id)
    {
        $v = self::live()->where('v.id', $id)->first();
        abort_unless($v, 404);
        $parts = Studio::parts($id);
        $ids = $parts['steps']->pluck('image')->merge($parts['steps']->pluck('video_id'))->push($v->cover, $v->video)->filter();
        $assets = DB::table('media')->join('creators', 'creator_id', '=', 'creators.id')->whereIn('media.id', $ids)->select('media.id', 'kind', 'embed_status', 'status', 'source_id', 'poster', 'alt', 'digest', 'path', 'credit', 'profile')->get()->map(function ($a) use ($id) {
            if ($a->kind === 'instagram' && ! Embed::configured()) {
                $a->embed_status = 'link';
            }
            $a->url = in_array($a->kind, ['youtube', 'instagram']) ? $a->path : self::link($id, $a->id);
            if ($a->kind !== 'image') {
                $a->watch = route('watch', ['id' => $id, 'media' => $a->id]);
                $a->poster = $a->poster ? self::signed(['id' => $id, 'asset' => $a->id, 'poster' => 1]) : null;
            }
            unset($a->path);

            return $a;
        });
        $guide = DB::table('guides')->whereVersionId($id)->whereNotNull('approved_at')->first(['id', 'sku', 'digest']);

        return (array) $v + $parts + compact('assets', 'guide') + ['billing' => Play::ready()];
    }

    public static function asset($id, $asset)
    {
        $v = self::live()->where('v.id', $id)->first();
        abort_unless($v, 404);
        abort_unless(in_array((int) $asset, [$v->video, $v->cover], true) || DB::table('steps')->whereVersionId($id)->where(fn ($q) => $q->whereImage($asset)->orWhere('video_id', $asset))->exists(), 404);
        $m = DB::table('media')->whereStatus('ready')->find($asset);
        abort_unless($m && in_array($m->kind, ['image', 'video']), 404);
        if (request()->boolean('poster')) {
            abort_unless($m->poster, 404);

            return Storage::response($m->poster);
        }if (config('filesystems.default') === 'local') {
            return response()->file(Storage::path($m->path), ['Cache-Control' => 'private, no-store']);
        }

        return redirect()->away(Storage::temporaryUrl($m->path, now()->addMinutes(15)));
    }
}
