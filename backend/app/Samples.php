<?php

namespace App;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Labelled records for checking the app against a test server. They hold no craft instructions.
 * They are visible only while SAMPLE_PROJECTS is on, and never in production.
 */
class Samples
{
    public static function enabled(): bool
    {
        return (bool) config('iteration.samples') && ! app()->isProduction();
    }

    /** Safe to repeat. Pictures are redrawn when missing, because a free server loses files when it sleeps. */
    public static function install(): int
    {
        if (! self::enabled()) {
            return 0;
        }
        $creator = DB::table('creators')->where('name', 'Sample data')->value('id')
            ?? DB::table('creators')->insertGetId(['name' => 'Sample data', 'credit' => 'Generated test pictures. No real creator.']);
        $count = 0;
        foreach (DB::table('categories')->orderBy('id')->get() as $category) {
            $section = DB::table('subcategories')->whereCategoryId($category->id)->whereName('Designs')->value('id');
            if (! $section) {
                continue;
            }
            DB::transaction(function () use ($creator, $category, $section) {
                $cover = self::picture($creator, $category->craft, 'cover', 'SAMPLE');
                $step = self::picture($creator, $category->craft, 'step', 'TEST PICTURE');
                $slug = 'sample-'.$category->craft;
                if (DB::table('projects')->whereSlug($slug)->exists()) {
                    return;
                }
                $project = DB::table('projects')->insertGetId(['slug' => $slug, 'sample' => true, 'created_at' => now()]);
                $version = DB::table('versions')->insertGetId([
                    'project_id' => $project, 'revision' => 1, 'subcategory_id' => $section, 'creator_id' => $creator, 'state' => 'published',
                    'title' => "SAMPLE · $category->name screen test",
                    'description' => 'This record checks that the app can show a project. It is not a craft tutorial.',
                    'outcome' => 'Nothing is made from this sample.', 'dimensions' => 'Not applicable',
                    'safety' => 'Sample text. A real project shows its tested safety guidance here.',
                    'notice' => 'SAMPLE for testing the app only.',
                    'troubleshooting' => 'Sample text. A real project lists common mistakes here.',
                    'difficulty' => 'Beginner', 'minutes' => 5, 'cover' => $cover, 'offline' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('materials')->insert([
                    ['version_id' => $version, 'name' => 'Sample material', 'quantity' => '1', 'unit' => 'item', 'tool' => false],
                    ['version_id' => $version, 'name' => 'Sample tool', 'quantity' => '1', 'unit' => 'item', 'tool' => true],
                ]);
                foreach ([
                    ['Sample step. Check that this text is easy to read, then tap Complete step.', null],
                    ["Sample step with three lines.\nThis is line two.\nThis is line three.", null],
                    ['Sample step with a picture. Check that the picture loads and is upright.', $step],
                    ['Last sample step. Close the app, open it again and check that your progress is still here.', null],
                ] as $position => [$instruction, $image]) {
                    DB::table('steps')->insert(['version_id' => $version, 'position' => $position + 1, 'instruction' => $instruction, 'image' => $image, 'details' => '{}']);
                }
            });
            $count++;
        }

        return $count;
    }

    private static function picture(int $creator, string $craft, string $name, string $label): int
    {
        $path = "samples/$craft-$name.jpg";
        $id = DB::table('media')->wherePath($path)->value('id');
        if ($id && Storage::exists($path)) {
            return $id;
        }
        $bytes = self::draw($craft, $label);
        Storage::put($path, $bytes);
        $values = ['digest' => hash('sha256', $bytes), 'updated_at' => now()];
        if ($id) {
            DB::table('media')->whereId($id)->update($values);

            return $id;
        }

        return DB::table('media')->insertGetId($values + ['creator_id' => $creator, 'kind' => 'image', 'path' => $path, 'evidence' => 'Drawn by App\Samples', 'status' => 'ready', 'alt' => "Generated test picture with the word $label", 'scope' => 'Test server only', 'created_at' => now()]);
    }

    private static function draw(string $craft, string $label): string
    {
        $im = imagecreatetruecolor(1080, 800);
        imageantialias($im, true);
        [$r, $g, $b] = ['crochet' => [47, 107, 87], 'stems' => [178, 88, 62]][$craft] ?? [58, 84, 128];
        imagefill($im, 0, 0, imagecolorallocate($im, 247, 245, 240));
        $ink = imagecolorallocate($im, $r, $g, $b);
        $pale = imagecolorallocate($im, intdiv($r + 3 * 247, 4), intdiv($g + 3 * 245, 4), intdiv($b + 3 * 240, 4));
        for ($y = 0; $y < 6; $y++) {
            for ($x = 0; $x < 8; $x++) {
                imagefilledellipse($im, 68 + $x * 135, 66 + $y * 134, 84, 84, $pale);
            }
        }
        imagefilledrectangle($im, 0, 290, 1080, 510, $ink);
        $font = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');
        $box = imagettfbbox(72, 0, $font, $label);
        imagettftext($im, 72, 0, intdiv(1080 - $box[2] + $box[0], 2), 428, imagecolorallocate($im, 255, 255, 255), $font, $label);
        ob_start();
        imagejpeg($im, null, 85);

        return ob_get_clean();
    }
}
