<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class Transcode implements ShouldQueue
{
    use Queueable;

    public int $timeout = 900;

    public int $tries = 2;

    public function __construct(public int $id)
    {
        $this->onQueue('media');
    }

    public function middleware(): array
    {
        return [(new WithoutOverlapping('media-'.$this->id))->expireAfter(940)->dontRelease()];
    }

    public function handle(): void
    {
        $m = DB::table('media')->find($this->id);
        if ($m->status === 'ready') {
            return;
        }
        $in = tempnam(sys_get_temp_dir(), 'clip');
        $out = $in.'.mp4';
        $poster = $in.'.jpg';
        DB::table('media')->whereId($m->id)->update(['status' => 'processing', 'updated_at' => now()]);
        try {
            $stream = Storage::readStream($m->path);
            if (! $stream) {
                throw new \RuntimeException;
            }
            $tmp = fopen($in, 'wb');
            try {
                $written = stream_copy_to_stream($stream, $tmp, 209715201);
            } finally {
                fclose($tmp);
                fclose($stream);
            }
            if (! $written || $written > 209715200) {
                throw new \RuntimeException;
            }
            if (filesize($in) > 209715200 || ! in_array(mime_content_type($in), ['video/mp4', 'video/quicktime'])) {
                throw new \RuntimeException('Invalid media');
            }
            $scanner = config('iteration.scanner');
            if (! $scanner && ! app()->environment('local', 'testing')) {
                throw new \RuntimeException('Scanner required');
            }
            if ($scanner) {
                (new Process([$scanner, $in]))->setTimeout(40)->mustRun();
            }
            $base = ['-v', 'error', '-protocol_whitelist', 'file', '-f', 'mov', '-i', $in];
            $info = json_decode((new Process(['ffprobe', ...$base, '-select_streams', 'v:0', '-show_entries', 'stream=width,height:format=duration', '-of', 'json']))->mustRun()->getOutput(), true);
            $s = $info['streams'][0] ?? null;
            $length = $info['format']['duration'] ?? 0;
            if (! $s || ($s['width'] ?? 0) < 1 || ($s['height'] ?? 0) < 1 || ! is_numeric($length) || $s['width'] > 3840 || $s['height'] > 3840 || $length <= 0 || $length > 1800) {
                throw new \RuntimeException('Invalid video dimensions or length');
            }
            (new Process(['ffmpeg', '-nostdin', ...$base, '-map', '0:v:0', '-map', '0:a:0?', '-map_metadata', '-1', '-t', '1800', '-vf', 'scale=1280:1280:force_original_aspect_ratio=decrease:force_divisible_by=2', '-c:v', 'libx264', '-pix_fmt', 'yuv420p', '-c:a', 'aac', '-movflags', '+faststart', $out]))->setTimeout(830)->mustRun();
            (new Process(['ffmpeg', '-v', 'error', '-nostdin', '-i', $out, '-frames:v', '1', '-vf', 'scale=480:-2', $poster]))->mustRun();
            $thumb = "videos/$m->id.jpg";
            if (! Storage::put($thumb, fopen($poster, 'rb'))) {
                throw new \RuntimeException('Thumbnail storage');
            }
            $path = "videos/$m->id.mp4";
            if (! Storage::put($path, fopen($out, 'rb'))) {
                throw new \RuntimeException('Storage error');
            }
            DB::table('media')->whereId($m->id)->update(['poster' => $thumb, 'updated_at' => now(), 'status' => 'ready', 'path' => $path, 'digest' => hash_file('sha256', $out)]);
            try {
                if (! Storage::delete($m->path)) {
                    throw new \RuntimeException;
                }
            } catch (\Throwable) {
                \Log::warning('quarantine.cleanup_failed', ['media' => $m->id]);
            }
        } catch (\Throwable) {
            DB::table('media')->whereId($m->id)->whereStatus('processing')->update(['status' => 'failed', 'updated_at' => now()]);
            if (isset($thumb)) {
                Storage::delete([$thumb, "videos/$m->id.mp4"]);
            }
            throw new \RuntimeException('Video processing failed');
        } finally {
            @unlink($poster);
            @unlink($in);
            @unlink($out);
        }
    }

    public function failed(?\Throwable $error): void
    {
        DB::table('media')->whereId($this->id)->whereIn('status', ['queued', 'processing'])->update(['status' => 'failed']);
    }
}
