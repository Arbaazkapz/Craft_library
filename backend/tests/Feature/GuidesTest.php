<?php

namespace Tests\Feature;

use App\Guide;
use App\Models\User;
use App\Studio;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GuidesTest extends TestCase
{
    use DatabaseMigrations;

    public function test_three_private_synthetic_review_paths(): void
    {
        Storage::fake();
        $this->seed();
        $this->travelTo(Carbon::parse('2026-12-26 08:00:00 UTC'));
        $owner = User::factory()->create(['role' => 'owner']);
        $rights = User::factory()->create(['role' => 'rights']);
        $expert = User::factory()->create(['role' => 'reviewer']);
        $this->actingAs($owner)->post('/studio/creator', ['name' => 'Fixture', 'credit' => 'INTERNAL TEST ONLY']);
        foreach (['cover', 'diagram'] as $name) {
            $f = UploadedFile::fake()->image($name.'.jpg', 480, 170);
            $im = imagecreatetruecolor(480, 170);
            imagefill($im, 0, 0, imagecolorallocate($im, 226, 240, 231));
            imagestring($im, 5, 80, 75, 'TEST ONLY / '.strtoupper($name), imagecolorallocate($im, 20, 65, 41));
            imagejpeg($im, $f->path());
            $this->post('/studio/media', ['creator_id' => 1, 'scope' => 'Test only', 'evidence' => 'Internal fixture', 'consent' => 1, 'file' => $f, 'alt' => $name])->assertSessionHasNoErrors();
        }
        $this->post('/studio/media', ['creator_id' => 1, 'scope' => 'Test only', 'evidence' => 'Fixture', 'consent' => 1, 'source' => 'https://www.instagram.com/reel/test/', 'alt' => 'Clip'])->assertSessionHasNoErrors();
        foreach ([...array_keys(Studio::FIELDS), 'crochet'] as $i => $craft) {
            $long = $i === 3;
            $label = $long ? 'long' : $craft;
            $this->actingAs($owner);
            $details = array_fill_keys(Studio::FIELDS[$craft], 'Fixture');
            if (! $i || $long) {
                $details['terms'] = 'US';
            }
            $this->post('/studio/save', ['title' => 'INTERNAL TEST / '.$label, 'subcategory_id' => $long ? 2 : 2 * $i + 2, 'creator_id' => 1, 'cover' => 1, 'description' => 'Synthetic fixture', 'safety' => $long ? 'SAFETY CHECK · Synthetic document only. Do not use as a tutorial.' : 'Test field', 'outcome' => 'Layout check', 'minutes' => 1, 'dimensions' => '12½ × 3.75 mm ± 0.2 mm', 'difficulty' => 'Beginner', 'paid' => 1, 'substitutions' => 'Fixture', 'finishing' => 'End marker', 'troubleshooting' => 'Check', 'materials' => $long ? array_map(fn ($n) => ['name' => sprintf('MAT%02d', $n), 'quantity' => '1½', 'unit' => 'mm'], range(1, 32)) : [['name' => 'Fixture', 'quantity' => '1', 'unit' => 'unit']], 'steps' => $long ? array_map(fn ($n) => ['instruction' => sprintf('START%02d ', $n).str_repeat('Synthetic layout test for line wrapping, image boundaries and safe breaks. ', 12).sprintf('END%02d', $n), 'image' => 2, 'details' => $n === 1 ? $details : []], range(1, 18)) : [['instruction' => 'Synthetic field', 'image' => 2, 'video_id' => 3, 'details' => $details]]])->assertSessionHasNoErrors();
            $id = 40 + $i;
            $this->get("/studio/$id")->assertOk()->assertSee('Review evidence')->assertSee('Step video');
            $move = fn ($state, $args = []) => $this->post("/studio/review/$id", ['state' => $state, 'notes' => 'INTERNAL TEST ONLY'] + $args)->assertSessionHasNoErrors();
            $this->post("/studio/pdf/$id", ['sku' => "fixture.$label"])->assertConflict();
            $move('draft');
            $this->actingAs($rights);
            $move('rights_review', ['rights' => 1]);
            $this->actingAs($expert);
            $move('technical_review', ['confirmed' => 1]);
            $move('physical_test_required', ['confirmed' => 1, 'tested_on' => today()->toDateString(), 'materials_used' => 'Test only']);
            $this->actingAs($owner);
            $this->post("/studio/pdf/$id", ['sku' => "fixture.$label"])->assertSessionHasNoErrors();
            $g = DB::table('guides')->whereVersionId($id)->first();
            $bytes = Storage::get($g->path);
            $this->assertSame($g->digest, hash('sha256', $bytes));
            $this->assertSame($g->digest, hash('sha256', Guide::render(DB::table('versions')->find($id), now())));
            $this->assertGreaterThanOrEqual(2, substr_count($bytes, '/Subtype /Image'));
            if ($folder = getenv('FIXTURE_OUTPUT')) {
                file_put_contents("$folder/$label.pdf", $bytes);
            }
            $this->getJson("/api/v1/projects/$id")->assertNotFound();
        }
        $this->assertDatabaseMissing('versions', ['state' => 'published']);
    }
}
