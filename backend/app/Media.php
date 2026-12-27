<?php

namespace App;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Media
{
    public static function source(string $url): array
    {
        if (preg_match('~^https://(?:(?:www\.|m\.)?youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([\w-]{11})(?:[?&#].*)?$~D', $url, $m)) {
            return ['youtube', 'https://www.youtube.com/watch?v='.$m[1]];
        }
        if (preg_match('~^https://(?:www\.)?instagram\.com/(reel|p)/([\w-]{1,50})/?(?:\?.*)?$~D', $url, $m)) {
            return ['instagram', "https://www.instagram.com/$m[1]/$m[2]/"];
        }
        Studio::check(false, 'Enter a supported YouTube or Instagram HTTPS URL.');
    }

    /** Re-encode as an upright JPEG on white, without the metadata that phones embed. */
    private static function photo(string $path): string
    {
        $size = @getimagesize($path);
        Studio::check($size && $size[0] > 0 && $size[1] > 0, 'Image cannot be decoded.');
        [$w, $h] = $size;
        Studio::check($w * $h <= 16000000, 'Use an image under 16 megapixels.');
        $im = @imagecreatefromstring(file_get_contents($path));
        Studio::check($im, 'Image cannot be decoded.');
        imagepalettetotruecolor($im);
        if (max($w, $h) > 1800) {
            $im = imagescale($im, (int) max(1, $w * 1800 / max($w, $h)));
        }
        $flat = imagecreatetruecolor(imagesx($im), imagesy($im));
        imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $im, 0, 0, 0, 0, imagesx($im), imagesy($im));
        // Orientation is stored beside the pixels and is lost on re-encoding, so apply it here.
        $turn = $size[2] === IMAGETYPE_JPEG ? (int) ((@exif_read_data($path) ?: [])['Orientation'] ?? 1) : 1;
        if (in_array($turn, [2, 4, 5, 7], true)) {
            imageflip($flat, IMG_FLIP_HORIZONTAL);
        }
        $angle = [3 => 180, 4 => 180, 5 => 90, 6 => 270, 7 => 270, 8 => 90][$turn] ?? 0;
        if ($angle) {
            $flat = imagerotate($flat, $angle, 0);
        }
        ob_start();
        imagejpeg($flat, null, 88);

        return ob_get_clean();
    }

    public static function add($r)
    {
        Studio::allow('media');
        $d = $r->validate(['creator_id' => 'required|exists:creators,id', 'evidence' => 'required|string|max:5000', 'alt' => 'required|string|max:200', 'consent' => 'accepted', 'source' => 'nullable|required_without:file|url:https|max:512|prohibits:file', 'file' => 'nullable|required_without:source|file|mimetypes:image/jpeg,image/png,image/webp,video/mp4,video/quicktime|max:204800']);
        unset($d['file'],$d['source'],$d['consent']);
        $d['scope'] = $r->validate(['scope' => 'required|string|max:240', 'valid_until' => 'nullable|date_format:Y-m-d|after:today'])['scope'];
        $d['valid_until'] = $r->valid_until;
        $d['verified_at'] = now();
        $status = 'ready';
        $digest = null;
        if ($r->source) {
            [$kind,$path] = self::source($r->source);
            $d['source_id'] = $kind === 'youtube' ? Str::after($path, '?v=') : basename($path);
            $d['embed_status'] = $r->boolean('embed') ? 'allowed' : 'link';
        } else {
            Studio::durable();
            $file = $r->file('file');
            if (str_starts_with($file->getMimeType(), 'image/')) {
                $kind = 'image';
                $bytes = self::photo($file->path());
                $digest = hash('sha256', $bytes);
                $path = 'images/'.Str::uuid().'.jpg';
                abort_unless(Storage::put($path, $bytes), 503);
            } else {
                $kind = 'video';
                $status = 'queued';
                $path = $file->store('quarantine');
                abort_unless($path, 503);
            }
        }
        $id = DB::table('media')->insertGetId($d + compact('kind', 'path', 'digest', 'status') + ['created_at' => now()]);
        Studio::audit('media', $id);
        if ($status === 'queued') {
            Jobs\Transcode::dispatch($id)->afterCommit();
        }
    }
}
