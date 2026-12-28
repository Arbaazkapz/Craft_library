<?php

namespace App;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDOException;
use Throwable;

class Health
{
    /**
     * Checks what the catalogue needs. Results are kept for five seconds in a local file, not in the database
     * being checked, so repeated public requests stay cheap. Only the words ok and unavailable are returned.
     */
    public static function ready()
    {
        $checks = Cache::store('file')->remember('health-ready', 5, fn () => [
            'database' => self::passes(fn () => DB::table('projects')->select('sample')->limit(1)->get()),
            'storage' => self::passes(fn () => Storage::disk()->exists('health/probe')),
        ]);
        $ready = ! in_array('unavailable', $checks, true);

        return response()->json(['status' => $ready ? 'ok' : 'unavailable', 'checks' => $checks], $ready ? 200 : 503)->header('Cache-Control', 'no-store');
    }

    private static function passes(callable $check): string
    {
        try {
            $check();

            return 'ok';
        } catch (Throwable) {
            return 'unavailable';
        }
    }

    /** True when the database could not be reached, as opposed to a faulty query. */
    public static function databaseUnreachable(Throwable $error): bool
    {
        return $error instanceof PDOException && preg_match('/SQLSTATE\[(08\w{3}|57P0\d|53300)\]|SQLSTATE\[HY000\] \[(2002|2003|2006|2013)\]/', $error->getMessage()) === 1;
    }
}
