<?php

namespace App;

use Illuminate\Support\Facades\DB;

class LibrarySync
{
    public static function all($user)
    {
        return DB::table('library')->join('versions', 'versions.id', '=', 'library.version_id')->whereUserId($user)->select('library.*', 'versions.title')->selectSub(DB::table('steps')->selectRaw('COUNT(*)')->whereColumn('steps.version_id', 'library.version_id'), 'total')->get()->map(function ($x) {
            foreach (['done', 'counters'] as $k) {
                $x->$k = json_decode($x->$k);
            }

            return $x;
        });
    }

    public static function save($r, $id)
    {
        $data = $r->validate(['serial' => 'required|integer|min:0', 'saved' => 'required|boolean', 'downloaded' => 'required|boolean', 'cursor' => 'required|integer|min:0', 'done' => 'present|array|list|max:300', 'done.*' => 'integer|min:0|distinct', 'counters' => 'present|array|max:600', 'counters.*' => 'integer|min:0|max:999999']);
        $count = DB::table('steps')->whereVersionId($id)->count();
        Studio::check($count > max([$data['cursor'], ...$data['done']]), 'Unknown step.');
        foreach (array_keys($data['counters']) as $key) {
            Studio::check(preg_match('/^(\d+)-(0|1)$/D', $key, $m) && $m[1] < $count, 'Unknown counter.');
        }
        $user = $r->user()->id;

        return DB::transaction(function () use ($data, $user, $id) {
            abort_unless(DB::table('users')->whereId($user)->whereNull('deletion_requested_at')->lockForUpdate()->first(), 403);
            $key = ['user_id' => $user, 'version_id' => $id];
            $old = DB::table('library')->where($key)->first();
            if (! $old) {
                abort_unless(Catalogue::live()->where('v.id', $id)->exists(), 404);
            }
            foreach (['done', 'counters'] as $k) {
                $data[$k] = json_encode($data[$k]);
            }
            if (($old->serial ?? 0) != $data['serial']) {
                if ($old && $old->serial == $data['serial'] + 1 && $old->cursor == $data['cursor'] && $old->saved == $data['saved'] && $old->downloaded == $data['downloaded'] && json_decode($old->done, true) == json_decode($data['done'], true) && json_decode($old->counters, true) == json_decode($data['counters'], true)) {
                    return ['serial' => $old->serial];
                }
                abort(409, 'Newer progress exists.');
            }
            $data['serial']++;
            DB::table('library')->updateOrInsert($key, $data + ['updated_at' => now(), 'created_at' => $old?->created_at ?? now()]);

            return ['serial' => $data['serial']];
        });
    }
}
