<?php

namespace Tests\Feature;

use App\Catalogue;
use App\Models\User;
use App\Play;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Regression tests for the findings in docs/DEFECT_REGISTER.md. */
class HardeningTest extends TestCase
{
    use DatabaseMigrations;

    private function upload(string $bytes, string $name)
    {
        $path = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($path, $bytes);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return $this->post('/studio/media', ['creator_id' => 1, 'scope' => 'Test only', 'evidence' => 'Fixture', 'consent' => 1, 'alt' => 'Test', 'file' => new UploadedFile($path, $name, null, null, true)]);
    }

    private function mediaDesk(): void
    {
        Storage::fake();
        $this->actingAs(User::factory()->create(['role' => 'media']));
        DB::table('creators')->insert(['name' => 'Fixture', 'credit' => 'Test only']);
    }

    /** PCL-001 */
    public function test_purchase_verification_survives_ordinary_api_use(): void
    {
        $this->seed();
        config(['studio.enabled' => true, 'studio.package' => 'internal.test', 'studio.key' => __FILE__]);
        $u = User::factory()->create();
        DB::table('guides')->insert(['version_id' => 1, 'path' => 'fixture', 'digest' => 'fake', 'sku' => 'one', 'approved_at' => now()]);
        $this->app->instance(Play::class, new class extends Play
        {
            protected function client()
            {
                return Http::acceptJson();
            }
        });
        Http::fake(['*' => Http::response(['productLineItem' => [['productId' => 'one']], 'obfuscatedExternalAccountId' => Play::account($u->id), 'purchaseStateContext' => ['purchaseState' => 'PURCHASED'], 'acknowledgementState' => 'ACKNOWLEDGEMENT_STATE_ACKNOWLEDGED'])]);
        $this->withToken($u->createToken('test')->plainTextToken);
        for ($i = 0; $i < 20; $i++) {
            $this->getJson('/api/v1/library')->assertOk();
        }
        $this->postJson('/api/v1/verify', ['sku' => 'one', 'token' => 'fixture'])->assertOk()->assertJsonPath('state', 'active');
    }

    /** PCL-001 */
    public function test_every_rate_limit_has_its_own_counter(): void
    {
        $seen = [];
        foreach (Route::getRoutes() as $route) {
            foreach ($route->gatherMiddleware() as $middleware) {
                if (is_string($middleware) && preg_match('/^throttle:(\d+,\d+)(?:,(.+))?$/', $middleware, $m)) {
                    $this->assertNotEmpty($m[2] ?? null, $route->uri().' shares the default counter');
                    $this->assertSame($seen[$m[2]] ?? $m[1], $m[1], 'Prefix '.$m[2].' is reused with another limit');
                    $seen[$m[2]] = $m[1];
                }
            }
        }
        $this->assertNotEmpty($seen);
    }

    /** PCL-004 */
    public function test_phone_photo_orientation_is_applied(): void
    {
        $this->mediaDesk();
        $im = imagecreatetruecolor(400, 200);
        imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
        imagefilledrectangle($im, 0, 0, 80, 80, imagecolorallocate($im, 255, 0, 0));
        ob_start();
        imagejpeg($im, null, 95);
        $jpeg = ob_get_clean();
        // Where the stored top-left corner belongs once each EXIF orientation is honoured.
        $corners = [1 => 'top left', 2 => 'top right', 3 => 'bottom right', 4 => 'bottom left', 5 => 'top left', 6 => 'top right', 7 => 'bottom right', 8 => 'bottom left'];
        foreach ($corners as $orientation => $corner) {
            $tiff = "II*\0".pack('V', 8).pack('v', 1).pack('vvVvv', 0x0112, 3, 1, $orientation, 0).pack('V', 0);
            $app1 = "\xFF\xE1".pack('n', strlen($tiff) + 8)."Exif\0\0".$tiff;
            $this->upload(substr($jpeg, 0, 2).$app1.substr($jpeg, 2), 'phone.jpg')->assertSessionHasNoErrors();
            $bytes = Storage::get(DB::table('media')->latest('id')->value('path'));
            $this->assertStringNotContainsString('Exif', $bytes);
            $out = imagecreatefromstring($bytes);
            [$w, $h] = [imagesx($out), imagesy($out)];
            $this->assertSame($orientation > 4 ? [200, 400] : [400, 200], [$w, $h], "Orientation $orientation");
            [$vertical, $horizontal] = explode(' ', $corner);
            $pixel = imagecolorat($out, $horizontal === 'left' ? 20 : $w - 20, $vertical === 'top' ? 20 : $h - 20);
            $this->assertLessThan(60, $pixel & 0xFF, "Orientation $orientation should place the mark at the $corner");
        }
    }

    /** PCL-005 */
    public function test_transparent_diagram_gets_a_white_background(): void
    {
        $this->mediaDesk();
        $im = imagecreatetruecolor(60, 60);
        imagesavealpha($im, true);
        imagealphablending($im, false);
        imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
        ob_start();
        imagepng($im);
        $this->upload(ob_get_clean(), 'diagram.png')->assertSessionHasNoErrors();
        $stored = imagecreatefromstring(Storage::get(DB::table('media')->value('path')));
        $this->assertGreaterThan(245, imagecolorat($stored, 30, 30) & 0xFF);
    }

    /** PCL-006 */
    public function test_damaged_image_is_rejected_cleanly(): void
    {
        $this->mediaDesk();
        $im = imagecreatetruecolor(60, 60);
        ob_start();
        imagepng($im);
        $this->upload(substr(ob_get_clean(), 0, 60), 'cut.png')->assertSessionHasErrors();
        $this->assertDatabaseCount('media', 0);
    }

    /** PCL-007 */
    public function test_guide_keeps_line_breaks_in_instructions(): void
    {
        $html = view('guide', [
            'v' => (object) ['title' => 'T', 'cover' => 1, 'difficulty' => 'Beginner', 'minutes' => 1, 'description' => 'D', 'outcome' => 'O', 'dimensions' => 'D', 'notice' => null, 'safety' => "One\nTwo", 'substitutions' => null, 'troubleshooting' => null, 'finishing' => null],
            'pictures' => [1 => ['uri' => '', 'alt' => '', 'credit' => '']], 'credit' => 'C', 'generated' => now(), 'materials' => collect(),
            'steps' => collect([(object) ['position' => 1, 'image' => null, 'instruction' => "Round 1: 6 sc\nRound 2: <b>inc</b>", 'details' => (object) []]]),
        ])->render();
        $this->assertMatchesRegularExpression('~Round 1: 6 sc<br />\s*Round 2: &lt;b&gt;~', $html);
        $this->assertMatchesRegularExpression('~One<br />\s*Two~', $html);
    }

    /** PCL-008 */
    public function test_malformed_studio_filter_is_not_a_server_error(): void
    {
        $this->seed();
        $this->actingAs(User::factory()->create(['role' => 'editor']))->get('/studio?filter[]=x')->assertOk();
    }

    /** PCL-001 */
    public function test_photo_loading_does_not_use_up_the_api_allowance(): void
    {
        $this->seed();
        $url = Catalogue::link(1, 1);
        for ($i = 0; $i < 120; $i++) {
            $this->get($url)->assertNotFound();
        }
        $this->getJson('/api/v1/projects')->assertOk();
    }

    /** PCL-009 */
    public function test_unknown_account_costs_the_same_password_check(): void
    {
        Hash::shouldReceive('check')->twice()->withArgs(fn ($plain, $hash) => str_starts_with($hash, '$2y$12$'))->andReturn(true);
        $this->postJson('/api/v1/auth/login', ['email' => 'nobody@example.org', 'password' => 'anything'])->assertUnauthorized();
        $this->post('/delete-account', ['email' => 'nobody@example.org', 'password' => 'anything', 'confirm' => 1])->assertSessionHasErrors('email');
        $this->assertDatabaseCount('erasures', 0);
    }

    /** PCL-010 */
    public function test_progress_list_names_projects_that_left_the_catalogue(): void
    {
        $this->seed();
        $u = User::factory()->create();
        DB::table('library')->insert(['user_id' => $u->id, 'version_id' => 4, 'saved' => true, 'downloaded' => false, 'cursor' => 0, 'done' => '[]', 'counters' => '{}', 'serial' => 1]);
        $this->withToken($u->createToken('test')->plainTextToken);
        $this->getJson('/api/v1/projects/4')->assertNotFound();
        $this->getJson('/api/v1/library')->assertOk()->assertJsonPath('data.0.title', 'Crochet Flower')->assertJsonPath('data.0.id', 1);
        // A version that was replaced before its first sync answers 404. The app keeps that progress locally (PCL-003).
        DB::table('steps')->insert(['version_id' => 5, 'position' => 1, 'instruction' => 'Fixture', 'details' => '{}']);
        $this->putJson('/api/v1/library/5', ['serial' => 0, 'saved' => true, 'downloaded' => false, 'cursor' => 0, 'done' => [], 'counters' => []])->assertNotFound();
    }

    /** PCL-011 */
    public function test_image_address_is_stable_within_a_quarter_hour(): void
    {
        $this->travelTo('2026-12-27 10:16:00');
        $first = Catalogue::link(1, 1);
        $this->travelTo('2026-12-27 10:29:59');
        $this->assertSame($first, Catalogue::link(1, 1));
        $this->travelTo('2026-12-27 10:30:00');
        $this->assertNotSame($first, Catalogue::link(1, 1));
        $this->travelTo('2026-12-27 11:29:00');
        $this->get($first)->assertNotFound();
        $this->travelTo('2026-12-27 11:31:00');
        $this->get($first)->assertForbidden();
    }

    /** PCL-007 */
    public function test_line_endings_are_stored_consistently(): void
    {
        $this->seed();
        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $this->post('/studio/save', ['title' => 'Fixture', 'subcategory_id' => 2, 'safety' => "One\r\nTwo", 'steps' => [['instruction' => "Round 1\r\nRound 2"]]])->assertRedirect('/studio/40');
        $this->assertSame("One\nTwo", DB::table('versions')->whereId(40)->value('safety'));
        $this->assertSame("Round 1\nRound 2", DB::table('steps')->value('instruction'));
    }

    /** PCL-012 */
    public function test_busy_purchase_lock_asks_the_app_to_retry(): void
    {
        Route::get('/api/busy', fn () => throw new LockTimeoutException);
        $this->getJson('/api/busy')->assertStatus(503)->assertJsonMissingPath('exception');
    }

    /** PCL-013 */
    public function test_production_https_responses_set_transport_security(): void
    {
        $this->get('https://localhost/')->assertHeaderMissing('Strict-Transport-Security');
        config(['app.url' => 'https://localhost', 'app.debug' => false]);
        $this->app['env'] = 'production';
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security');
        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
        $this->app['env'] = 'testing';
    }

    public function test_api_document_matches_the_routes(): void
    {
        $document = json_decode(file_get_contents(base_path('../docs/openapi.json')), true, flags: JSON_THROW_ON_ERROR);
        $documented = [];
        foreach ($document['paths'] as $path => $operations) {
            foreach (array_keys($operations) as $method) {
                $documented[] = strtoupper($method).' '.$path;
            }
        }
        $actual = [];
        foreach (Route::getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'api/v1/')) {
                foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                    $actual[] = $method.' '.substr($route->uri(), 6);
                }
            }
        }
        sort($documented);
        sort($actual);
        $this->assertSame($actual, $documented);
    }

    public function test_launch_switches_are_off_in_the_example_configuration(): void
    {
        if (! is_file(base_path('.env.example'))) {
            $this->markTestSkipped('.env.example is missing. Browser uploads to GitHub leave it out.');
        }
        $example = file_get_contents(base_path('.env.example'));
        foreach (['PLAY_ENABLED', 'PUBLIC_PUBLISHING', 'ADS_ENABLED', 'META_EMBEDS'] as $switch) {
            $this->assertMatchesRegularExpression("/^$switch=false$/m", $example);
        }
    }

    public function test_hosted_configuration_keeps_launch_switches_off(): void
    {
        $file = file_get_contents(base_path('../render.yaml'));
        foreach (['PLAY_ENABLED', 'PUBLIC_PUBLISHING', 'ADS_ENABLED', 'META_EMBEDS', 'APP_DEBUG'] as $switch) {
            $this->assertMatchesRegularExpression("/- key: $switch\n\s+value: \"false\"/", $file);
        }
    }

    public function test_server_preparation_creates_accounts_once(): void
    {
        config(['iteration.seed' => true]);
        $set = function (array $values) {
            foreach ($values as $name => $value) {
                putenv("$name=$value");
            }
        };
        $this->beforeApplicationDestroyed(fn () => array_map(putenv(...), ['OWNER_EMAIL', 'OWNER_PASSWORD', 'TESTER_EMAIL', 'TESTER_PASSWORD']));
        $set(['OWNER_EMAIL' => 'Owner@example.test', 'OWNER_PASSWORD' => 'too short', 'TESTER_EMAIL' => 'maker@example.test', 'TESTER_PASSWORD' => 'a fixture phrase']);
        $this->artisan('studio:prepare')->expectsOutputToContain('OWNER account not created')->assertSuccessful();
        $this->assertDatabaseCount('users', 1);
        $set(['OWNER_PASSWORD' => 'a longer fixture phrase']);
        $this->artisan('studio:prepare')->assertSuccessful();
        $set(['OWNER_PASSWORD' => 'a different fixture phrase', 'TESTER_PASSWORD' => 'another fixture phrase', 'OWNER_EMAIL' => 'intruder@example.test']);
        $this->artisan('studio:prepare')->assertSuccessful();
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('versions', 39);
        $this->assertDatabaseMissing('versions', ['state' => 'published']);
        $this->postJson('/api/v1/auth/login', ['email' => 'maker@example.test', 'password' => 'a fixture phrase'])->assertOk()->assertJsonStructure(['token']);
        $this->post('/login', ['email' => 'maker@example.test', 'password' => 'a fixture phrase'])->assertSessionHasErrors();
        $this->post('/login', ['email' => 'owner@example.test', 'password' => 'a longer fixture phrase'])->assertRedirect('/studio');
    }

    public function test_uploads_are_refused_without_permanent_storage(): void
    {
        $this->mediaDesk();
        config(['iteration.ephemeral' => true]);
        $im = imagecreatetruecolor(10, 10);
        ob_start();
        imagepng($im);
        $bytes = ob_get_clean();
        $this->upload($bytes, 'a.png')->assertSessionHasErrors('studio');
        $this->assertDatabaseCount('media', 0);
        config(['iteration.ephemeral' => false]);
        $this->upload($bytes, 'a.png')->assertSessionHasNoErrors();
    }
}
