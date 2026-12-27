<?php

namespace Tests\Feature;

use App\Jobs\Transcode;
use App\Media;
use App\Models\User;
use App\Play;
use App\Studio;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class StudioTest extends TestCase
{
    use DatabaseMigrations;

    public function staff($role)
    {
        return User::factory()->create(compact('role'));
    }

    public function test_auth_and_seed(): void
    {
        $this->seed();
        $this->seed();
        $this->assertDatabaseCount('versions', 39);
        $this->get('/studio')->assertRedirect('/');
        $u = $this->staff('learner');
        $this->post('/login', ['email' => $u->email, 'password' => 'password'])->assertSessionHasErrors();
        $this->actingAs($u)->get('/studio')->assertForbidden();
        $this->actingAs($this->staff('editor'))->get('/studio/1')->assertOk()->assertSee('Hook and yarn basics');
        $this->get('/studio?filter=Crochet%20Flower')->assertOk()->assertSee('Crochet Flower');
        $this->post('/studio/save', ['title' => 'Fixture', 'subcategory_id' => 2])->assertRedirect('/studio/40');
        $this->post('/studio/review/40', ['state' => 'draft', 'notes' => 'Submission'])->assertSessionHasErrors();
        $this->assertDatabaseMissing('versions', ['state' => 'published']);
    }

    public function test_editorial_flow(): void
    {
        Storage::fake();
        $this->seed();
        $owner = $this->staff('owner');
        $reviewer = $this->staff('reviewer');
        $this->actingAs($owner)->post('/studio/creator', ['name' => 'Fixture', 'credit' => 'Test only'])->assertSessionHasNoErrors();
        $this->post('/studio/media', ['creator_id' => 1, 'consent' => 'on', 'scope' => 'Internal test only', 'embed' => true, 'evidence' => 'Test only', 'alt' => 'Test', 'file' => UploadedFile::fake()->image('test.png')])->assertSessionHasNoErrors();
        $this->post('/studio/media', ['creator_id' => 1, 'consent' => 'on', 'scope' => 'Internal test only', 'embed' => true, 'evidence' => 'Test only', 'alt' => 'Test', 'source' => 'https://youtu.be/abcdefghijk'])->assertSessionHasNoErrors();
        $this->post('/studio/save', ['video' => 2, 'project_id' => 4, 'title' => 'Fixture', 'subcategory_id' => 2, 'description' => 'Fixture', 'outcome' => 'Fixture', 'safety' => 'Fixture', 'cover' => 1, 'minutes' => 5, 'dimensions' => 'Fixture', 'difficulty' => 'Beginner', 'paid' => 1, 'creator_id' => 1, 'materials' => [['name' => 'Test', 'quantity' => '1', 'unit' => 'piece']], 'steps' => [['instruction' => 'Fixture', 'details' => ['terms' => 'US', 'hook' => 'Fixture', 'yarn' => 'Fixture']]]])->assertRedirect('/studio/40');
        $this->get('/studio/40')->assertOk();
        $move = fn ($state, $data = []) => $this->post('/studio/review/40', $data + ['state' => $state, 'notes' => 'Test only']);
        DB::table('media')->whereId(1)->update(['alt' => '']);
        $move('draft')->assertSessionHasErrors();
        DB::table('media')->whereId(1)->update(['alt' => 'Test']);
        $move('draft')->assertSessionHasNoErrors();
        $move('rights_review')->assertForbidden();
        $this->actingAs($this->staff('rights'));
        $move('rights_review')->assertSessionHasErrors();
        $move('rights_review', ['rights' => 'on'])->assertSessionHasNoErrors();
        $this->actingAs($reviewer);
        $move('technical_review', ['confirmed' => 'on'])->assertSessionHasNoErrors();
        $move('physical_test_required', ['confirmed' => 'on'])->assertSessionHasErrors();
        $move('physical_test_required', ['confirmed' => 'on', 'tested_on' => today()->toDateString(), 'materials_used' => 'Fixture'])->assertSessionHasNoErrors();
        $this->actingAs($owner);
        config(['iteration.publishing' => false]);
        $move('approved', ['pdf' => 'on'])->assertForbidden();
        config(['iteration.publishing' => true]);
        $move('approved', ['pdf' => 'on'])->assertSessionHasErrors();
        $this->post('/studio/pdf/40', ['sku' => 'test.1'])->assertSessionHasNoErrors();
        $this->assertStringStartsWith('%PDF', Storage::get(DB::table('guides')->value('path')));
        $move('approved', ['pdf' => 'on', 'schedule' => now()->addHours(2)->format('Y-m-d\TH:i')])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('versions', ['id' => 40, 'state' => 'scheduled']);
        $this->get('/watch/40')->assertNotFound();
        $this->travel(3)->hours();
        Studio::releaseDue();
        config(['iteration.publishing' => false]);
        $this->get('/watch/40')->assertNotFound();
        config(['iteration.publishing' => true]);
        $this->get('/watch/40')->assertOk()->assertSee('youtube.com/embed/abcdefghijk');
        $this->assertDatabaseHas('versions', ['id' => 40, 'state' => 'published']);
        $move('approved')->assertConflict();
        $this->getJson('/api/v1/projects?category=1&section=2&level=Beginner&minutes=10')->assertJsonPath('total', 1);
        $this->getJson('/api/v1/projects?category=2')->assertJsonPath('total', 0);
        $this->getJson('/api/v1/projects?page=2')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/projects?q=Fixture')->assertOk()->assertJsonPath('total', 1);
        $item = $this->getJson('/api/v1/projects/40')->assertOk()->json();
        $this->get(collect($item['assets'])->firstWhere('id', $item['cover'])['url'])->assertOk();
        for ($i = 0; $i < 12; $i++) {
            $this->get(collect($item['assets'])->firstWhere('id', $item['cover'])['url'])->assertOk();
        }
        $this->get('/api/v1/assets/40/1')->assertForbidden();
        $this->getJson('/api/v1/projects/4')->assertNotFound();
        $user = $this->staff('learner');
        $this->app['auth']->forgetGuards();
        $this->withToken($user->createToken('test')->plainTextToken);
        $payload = ['serial' => 0, 'saved' => true, 'downloaded' => false, 'cursor' => 0, 'done' => [0], 'counters' => ['0-0' => 3]];
        $this->putJson('/api/v1/library/40', $payload)->assertOk()->assertJsonPath('serial', 1);
        $this->putJson('/api/v1/library/40', $payload)->assertOk();
        $this->putJson('/api/v1/library/40', ['done' => []] + $payload)->assertConflict();
        $this->getJson('/api/v1/library')->assertJsonCount(1, 'data');
        $this->postJson('/api/v1/guides/1')->assertForbidden();
        $this->postJson('/api/v1/verify', ['sku' => 'test.1', 'token' => 'invalid'])->assertStatus(503);
        $this->playStates($user);
        $this->actingAs($this->staff('editor'), 'web')->post('/studio/withdraw/1', ['confirm' => 1])->assertForbidden();
        $this->actingAs($this->staff('rights'), 'web')->post('/studio/withdraw/1', ['confirm' => 1])->assertRedirect();
        $this->assertDatabaseHas('audit', ['action' => 'permission-withdrawn']);
        $this->getJson('/api/v1/projects/40')->assertNotFound();
        $this->get('/watch/40')->assertNotFound();
        DB::table('media')->whereId(1)->update(['withdrawn_at' => null]);
        DB::table('versions')->whereId(40)->update(['expires' => today()->toDateString()]);
        $this->getJson('/api/v1/projects/40')->assertNotFound();
        $this->get(collect($item['assets'])->firstWhere('id', $item['cover'])['url'])->assertNotFound();
    }

    private function playStates($user): void
    {
        config(['studio.enabled' => true, 'studio.package' => 'internal.test', 'studio.key' => __FILE__]);
        $play = new class extends Play
        {
            protected function client()
            {
                return Http::acceptJson();
            }
        };
        $seq = Http::fakeSequence();
        $response = ['productLineItem' => [['productId' => 'test.1']], 'obfuscatedExternalAccountId' => Play::account($user->id), 'purchaseStateContext' => ['purchaseState' => 'PURCHASED'], 'acknowledgementState' => 'ACKNOWLEDGEMENT_STATE_ACKNOWLEDGED'];
        $seq->push(['obfuscatedExternalAccountId' => 'wrong'] + $response)
            ->push(['acknowledgementState' => 'ACKNOWLEDGEMENT_STATE_PENDING'] + $response)
            ->push(['acknowledgementState' => 'ACKNOWLEDGEMENT_STATE_PENDING'] + $response)
            ->push(['purchaseStateContext' => ['purchaseState' => 'PENDING']] + $response)
            ->push(['acknowledgementState' => 'ACKNOWLEDGEMENT_STATE_PENDING'] + $response)
            ->push([], 200)->push($response)->push($response)
            ->push(['productLineItem' => [['productId' => 'test.1', 'refundableQuantity' => 0]]] + $response)
            ->push(['purchaseStateContext' => ['purchaseState' => 'CANCELLED']] + $response);
        $this->app->instance(Play::class, $play);
        $input = ['sku' => 'test.1', 'token' => 'fixture'];
        $this->postJson('/api/v1/verify', $input)->assertForbidden();
        $this->postJson('/api/v1/verify', $input + ['client_completion' => true])->assertOk()->assertJsonPath('state', 'requires_completion');
        $this->postJson('/api/v1/verify', $input + ['client_completed' => true])->assertStatus(503);
        $this->assertDatabaseHas('purchases', ['state' => 'completing']);
        foreach (['pending', 'active', 'active'] as $state) {
            $this->assertSame($state, $play->verify($user->id, 'test.1', 'fixture')['state']);
        }
        Http::assertSent(fn ($r) => str_ends_with($r->url(), ':acknowledge') && $r->method() === 'POST');
        $this->getJson('/api/v1/purchases')->assertJsonPath('data.0.available', true);
        DB::table('media')->whereId(2)->update(['withdrawn_at' => now()]);
        $this->getJson('/api/v1/purchases')->assertJsonPath('data.0.available', false)->assertJsonPath('data.0.state', 'active');
        $this->postJson('/api/v1/guides/1')->assertForbidden();
        DB::table('media')->whereId(2)->update(['withdrawn_at' => null]);
        $url = $this->postJson('/api/v1/guides/1')->assertOk()->json('url');
        $this->get($url)->assertOk();
        $this->travel(4)->minutes();
        $this->get($url)->assertForbidden();
        $this->travelBack();
        $this->assertSame('revoked', $play->verify($user->id, 'test.1', 'fixture')['state']);
        $this->get($url)->assertForbidden();
        $this->assertSame('revoked', $play->verify($user->id, 'test.1', 'fixture')['state']);
        $this->assertDatabaseCount('purchases', 1);
        $this->postJson('/api/v1/guides/1')->assertForbidden();
    }

    public function test_session_lifecycle(): void
    {
        $data = ['email' => 'learner@example.test', 'password' => bin2hex(random_bytes(10))];
        $this->postJson('/api/v1/auth/register', $data)->assertAccepted()->assertJsonMissingPath('token');
        $this->postJson('/api/v1/auth/login', $data)->assertForbidden();
        User::whereEmail($data['email'])->update(['email_verified_at' => now()]);
        $token = $this->postJson('/api/v1/auth/login', $data)->assertOk()->json('token');
        $this->withToken($token)->getJson('/api/v1/me')->assertOk();
        $this->deleteJson('/api/v1/me', ['password' => $data['password']])->assertAccepted();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->postJson('/api/v1/auth/login', $data)->assertUnauthorized();
    }

    public function test_providers(): void
    {
        $this->assertSame('youtube', Media::source('https://youtu.be/abcdefghijk')[0]);
        $this->assertSame('instagram', Media::source('https://www.instagram.com/reel/test/')[0]);
        $this->expectException(ValidationException::class);
        Media::source('https://invalid.example/reel/test');
    }

    public function test_staff_sign_in_and_provider_boundaries(): void
    {
        $u = $this->staff('owner');
        $this->post('/login', ['email' => $u->email, 'password' => 'password'])->assertRedirect('/studio');
        $this->get('/studio')->assertOk()->assertSee('New project');
        $this->post('/photos/start')->assertStatus(503);
        config(['photos.id' => 'test', 'photos.secret' => 'fixture']);
        $this->get('/photos/callback?state=invalid&code=invalid')->assertForbidden();
        $this->postJson('/api/v1/play/notifications')->assertStatus(503);
        $this->getJson('/api/v1/projects')->assertJsonPath('total', 0)->assertHeader('X-Request-ID');
        $this->post('/logout')->assertRedirect('/');
        $this->get('/studio')->assertRedirect('/');
    }

    public function test_local_video_pipeline(): void
    {
        $ffmpeg = (new ExecutableFinder)->find('ffmpeg');
        if (! $ffmpeg) {
            $this->markTestSkipped('Requires FFmpeg.');
        }
        Storage::fake();
        $this->actingAs($this->staff('owner'));
        $this->post('/studio/creator', ['name' => 'Fixture', 'credit' => 'Internal test']);
        $src = tempnam(sys_get_temp_dir(), 'fixture');
        try {
            (new Process([$ffmpeg, '-v', 'error', '-y', '-f', 'lavfi', '-i', 'color=green:size=64x64:duration=0.25', '-c:v', 'libx264', '-f', 'mp4', $src]))->mustRun();
            $file = new UploadedFile($src, 'test.mp4', 'video/mp4', null, true);
            $this->post('/studio/media', ['creator_id' => 1, 'consent' => 'on', 'scope' => 'Internal test only', 'embed' => true, 'evidence' => 'Test only', 'alt' => 'Test', 'file' => $file])->assertSessionHasNoErrors();
            $m = DB::table('media')->first();
            $this->assertSame('ready', $m->status);
            Storage::assertExists($m->poster);
            (new Transcode($m->id))->handle();
            $this->assertSame($m->digest, DB::table('media')->find($m->id)->digest);
            $this->assertSame(hash('sha256', Storage::get($m->path)), $m->digest);
        } finally {
            @unlink($src);
        }
    }
}
