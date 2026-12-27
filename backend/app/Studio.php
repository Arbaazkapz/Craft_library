<?php

namespace App;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Studio
{
    const FIELDS = ['crochet' => ['yarn', 'hook', 'terms', 'glossary', 'round', 'stitches', 'repeat'], 'stems' => ['stems', 'cut', 'bend', 'parts', 'assembly'], 'beads' => ['beads', 'thread', 'sequence', 'knot', 'findings']];

    const FLOW = ['draft' => ['editor', 'rights_review'], 'rights_review' => ['rights', 'technical_review'], 'technical_review' => ['reviewer', 'physical_test_required'], 'physical_test_required' => ['reviewer', 'approved'], 'approved' => ['owner', 'published'], 'scheduled' => ['owner', 'archived'], 'published' => ['owner', 'archived']];

    public static function allow(string ...$roles): void
    {
        abort_unless(in_array(auth()->user()?->role, ['owner', ...$roles], true), 403);
    }

    public static function check($ok, $why): void
    {
        if (! $ok) {
            throw ValidationException::withMessages(['studio' => $why]);
        }
    }

    /** A test server without permanent storage loses files when it sleeps. Refuse them rather than lose them. */
    public static function durable(): void
    {
        self::check(! config('iteration.ephemeral') || config('filesystems.default') !== 'local', 'This test server has no permanent file storage. Connect storage before adding files.');
    }

    public static function audit($action, $subject): void
    {
        DB::table('audit')->insert(['actor' => auth()->id(), 'action' => $action, 'subject' => $subject, 'created_at' => now()]);
    }

    public static function parts($id): array
    {
        $materials = DB::table('materials')->whereVersionId($id)->orderBy('id')->get();
        $steps = DB::table('steps')->whereVersionId($id)->orderBy('position')->get()->map(function ($s) {
            $s->details = json_decode($s->details);

            return $s;
        });

        return compact('materials', 'steps');
    }

    public static function draft($r)
    {
        self::allow('editor');
        // Browsers submit CRLF. Store plain line feeds so the app and the PDF break lines identically.
        $input = $r->all();
        array_walk_recursive($input, function (&$value) {
            $value = is_string($value) ? str_replace("\r\n", "\n", $value) : $value;
        });
        $r->replace($input);
        $data = $r->validate(['project_id' => 'nullable|exists:projects,id', 'title' => 'required|string|max:150', 'subcategory_id' => 'required|exists:subcategories,id', 'creator_id' => 'nullable|exists:creators,id', 'substitutions' => 'nullable|string', 'finishing' => 'nullable|string', 'description' => 'nullable|string', 'outcome' => 'nullable|string', 'minutes' => 'nullable|integer|min:1|max:99999', 'difficulty' => 'nullable|in:Beginner,Intermediate,Advanced', 'dimensions' => 'nullable|string', 'safety' => 'nullable|string', 'notice' => 'nullable|string', 'troubleshooting' => 'nullable|string', 'cover' => 'nullable|exists:media,id', 'video' => 'nullable|exists:media,id', 'offline' => 'sometimes|boolean', 'paid' => 'sometimes|boolean']);
        $project = $data['project_id'] ?? DB::table('projects')->insertGetId(['slug' => Str::slug($data['title']).'-'.Str::uuid(), 'created_at' => now()]);
        $p = DB::table('projects')->lockForUpdate()->find($project);
        self::check(! $p->foundation || ! $r->boolean('paid'), 'Foundation lessons must stay free.');
        $craft = DB::table('subcategories')->join('categories', 'categories.id', '=', 'category_id')->where('subcategories.id', $data['subcategory_id'])->value('craft');
        $fields = self::FIELDS[$craft];
        $rows = $r->validate(['materials' => 'sometimes|array|max:100', 'materials.*.name' => 'required|string|max:150', 'materials.*.quantity' => 'required|string|max:60', 'materials.*.unit' => 'required|string|max:60', 'materials.*.tool' => 'sometimes|boolean', 'steps' => 'sometimes|array|max:300', 'steps.*.instruction' => 'required|string|max:5000', 'steps.*.video_id' => 'nullable|exists:media,id', 'steps.*.image' => 'nullable|exists:media,id', 'steps.*.details' => 'nullable|array:'.implode(',', $fields), 'steps.*.details.*' => 'nullable|string|max:600'] + ($craft === 'crochet' ? ['steps.*.details.terms' => 'nullable|in:US,UK'] : []));
        $rev = 1 + DB::table('versions')->whereProjectId($project)->max('revision');
        $id = DB::table('versions')->insertGetId(array_merge($data, ['project_id' => $project, 'author' => auth()->id(), 'revision' => $rev, 'state' => 'draft', 'created_at' => now()]));
        foreach ($rows['materials'] ?? [] as $m) {
            DB::table('materials')->insert(['version_id' => $id, 'name' => $m['name'], 'quantity' => $m['quantity'], 'unit' => $m['unit'], 'tool' => $m['tool'] ?? false]);
        }
        foreach (array_values($rows['steps'] ?? []) as $i => $s) {
            DB::table('steps')->insert(['version_id' => $id, 'position' => $i + 1, 'instruction' => $s['instruction'], 'video_id' => $s['video_id'] ?? null, 'image' => $s['image'] ?? null, 'details' => json_encode((object) array_filter($s['details'] ?? [], fn ($v) => $v !== null))]);
        }
        self::audit('draft', $id);

        return $id;
    }

    public static function complete($v): void
    {
        foreach (['description', 'outcome', 'creator_id', 'minutes', 'difficulty', 'safety', 'cover', 'dimensions'] as $k) {
            self::check(filled($v->$k), "Missing $k");
        }
        self::check(filled(DB::table('creators')->whereId($v->creator_id)->value('credit')), 'Missing creator credit.');
        $parts = self::parts($v->id);
        self::check($parts['materials']->isNotEmpty() && $parts['steps']->isNotEmpty(), 'Add materials and tutorial steps.');
        $craft = DB::table('subcategories')->join('categories', 'categories.id', '=', 'category_id')->where('subcategories.id', $v->subcategory_id)->value('craft');
        foreach ($parts['materials'] as $m) {
            self::check(filled($m->name) && filled($m->quantity) && filled($m->unit) && (! is_numeric($m->quantity) || (float) $m->quantity > 0), 'Check material quantities and units.');
        }
        foreach ($parts['steps'] as $i => $step) {
            self::check($step->position == $i + 1 && filled($step->instruction), 'Steps must be contiguous.');
        }
        $required = ['crochet' => ['terms', 'yarn', 'hook'], 'stems' => ['stems', 'bend', 'assembly'], 'beads' => ['beads', 'thread', 'sequence', 'knot']];
        foreach ($required[$craft] as $field) {
            self::check($parts['steps']->contains(fn ($step) => filled($step->details->$field ?? null)), "Missing craft detail $field");
        }
        if ($craft === 'crochet') {
            self::check(in_array($parts['steps'][0]->details->terms ?? null, ['US', 'UK'], true), 'Set terminology in step one.');
        }
        $videos = $parts['steps']->pluck('video_id')->push($v->video)->filter()->unique();
        $images = $parts['steps']->pluck('image')->push($v->cover)->filter()->unique();
        self::check($images->intersect($videos)->isEmpty(), 'Separate image and video assets.');
        foreach ([...$images, ...$videos] as $id) {
            $m = DB::table('media')->find($id);
            self::check($m && ! $m->withdrawn_at && filled($m->alt) && $m->status === 'ready' && filled($m->evidence) && filled($m->scope) && $m->verified_at && ($videos->contains($id) ? in_array($m->kind, ['video', 'youtube', 'instagram']) : $m->kind === 'image'), 'Verify every asset and permitted use.');
            self::check(! $m->valid_until || $m->valid_until > today()->toDateString(), 'Asset rights expired.');
            if ($m->valid_until && (! $v->expires || $v->expires > $m->valid_until)) {
                $v->expires = $m->valid_until;
            }
            self::check(filled(DB::table('creators')->whereId($m->creator_id)->value('credit')), 'Missing asset attribution.');
        }
        if (in_array($v->state, ['approved', 'scheduled'])) {
            $reviews = DB::table('reviews')->whereVersionId($v->id)->where('reviewer', '<>', $v->author)->get();
            foreach (['technical_review', 'physical_test_required', 'approved'] as $stage) {
                self::check($reviews->contains(fn ($x) => $x->action === $stage && filled($x->notes) && ($stage !== 'approved' || ($x->tested_on && filled($x->materials_used)))), 'Review record missing.');
            }
        }
        self::check(! $v->expires || $v->expires > today()->toDateString(), 'Rights expired.');
    }

    public static function review($r, $id)
    {
        $project = DB::table('versions')->whereId($id)->value('project_id');
        abort_unless($project, 404);
        DB::table('projects')->lockForUpdate()->find($project);
        $v = DB::table('versions')->find($id);
        abort_unless(isset(self::FLOW[$v->state]) && $r->state === $v->state, 409);
        [$role,$next] = self::FLOW[$v->state];
        self::allow($role);
        $r->validate(['notes' => 'required|string|min:5|max:5000']);
        $change = [];
        if ($next !== 'archived') {
            self::check(DB::table('versions')->whereProjectId($project)->max('revision') == $v->revision, 'Review the latest revision.');
            if ($role === 'reviewer' || $role === 'rights') {
                abort_if($v->author === auth()->id(), 403);
            }
            if ($r->boolean('reject')) {
                $next = 'corrections_required';
            } else {
                self::complete($v);
                if ($role === 'rights') {
                    $r->validate(['rights' => 'accepted', 'expires' => 'nullable|date_format:Y-m-d|after:today']);
                    $change['expires'] = collect([$v->expires, $r->expires])->filter()->min();
                }
                if ($role === 'reviewer') {
                    $r->validate(['confirmed' => 'accepted']);
                }
                if ($next === 'approved') {
                    $r->validate(['tested_on' => 'required|date_format:Y-m-d|before_or_equal:today', 'materials_used' => 'required|string|max:2000']);
                }
                if ($next === 'published') {
                    abort_unless(config('iteration.publishing'), 403);
                    if ($v->paid) {
                        $r->validate(['pdf' => 'accepted']);
                        self::check(DB::table('guides')->whereVersionId($id)->update(['approved_at' => now()]), 'Generate and inspect this PDF first.');
                    }
                    if ($r->filled('schedule')) {
                        $r->validate(['schedule' => 'date_format:Y-m-d\TH:i|after:now']);
                        $date = Carbon::parse($r->schedule);
                        self::check(! $v->expires || $date->toDateString() < $v->expires, 'Scheduled after expiry.');
                        $next = 'scheduled';
                        $change['scheduled_at'] = $date;
                    } else {
                        DB::table('versions')->whereProjectId($project)->whereState('published')->update(['state' => 'archived']);
                    }
                }
            }
        }
        DB::table('reviews')->insert(['reviewer' => auth()->id(), 'version_id' => $id, 'action' => $next, 'notes' => $r->notes, 'tested_on' => $next === 'approved' ? $r->tested_on : null, 'materials_used' => $next === 'approved' ? $r->materials_used : null, 'created_at' => now()]);
        DB::table('versions')->whereId($id)->update($change + ['state' => $next, 'updated_at' => now()]);
        self::audit($next, $id);
    }

    public static function releaseDue(): void
    {
        if (! config('iteration.publishing')) {
            return;
        }
        foreach (DB::table('versions')->whereState('scheduled')->where('scheduled_at', '<=', now())->lazyById() as $v) {
            DB::transaction(function () use ($v) {
                DB::table('projects')->lockForUpdate()->find($v->project_id);
                if (DB::table('versions')->find($v->id)->state !== 'scheduled') {
                    return;
                }
                $state = 'published';
                try {
                    self::complete($v);
                } catch (ValidationException) {
                    $state = 'corrections_required';
                }
                if (DB::table('versions')->whereProjectId($v->project_id)->max('revision') != $v->revision) {
                    $state = 'archived';
                }
                if ($state === 'published') {
                    DB::table('versions')->whereProjectId($v->project_id)->whereState('published')->update(['state' => 'archived']);
                }
                DB::table('versions')->whereId($v->id)->update(['state' => $state, 'updated_at' => now()]);
                $actor = DB::table('reviews')->whereVersionId($v->id)->whereAction('scheduled')->value('reviewer');
                DB::table('audit')->insert(['actor' => $actor, 'subject' => $v->id, 'action' => 'scheduled-'.$state, 'created_at' => now()]);
            });
        }
    }

    public static function pdf($id, $r)
    {
        self::allow('editor');
        $v = DB::table('versions')->lockForUpdate()->find($id);
        abort_unless($v && $v->paid && $v->state === 'approved', 409);
        self::durable();
        self::complete($v);
        $r->validate(['sku' => ['required', 'regex:/^[a-z0-9][a-z0-9_.]{1,119}$/', 'unique:guides']]);
        self::check(! DB::table('guides')->whereVersionId($id)->exists(), 'Already generated.');
        $generated = now();
        $bytes = Guide::render($v, $generated);
        $path = 'guides/'.Str::uuid().'.pdf';
        abort_unless(Storage::put($path, $bytes), 503);
        DB::table('guides')->insert(['sku' => $r->sku, 'version_id' => $id, 'path' => $path, 'digest' => hash('sha256', $bytes), 'created_at' => $generated]);
        self::audit('generate', $id);
    }
}
