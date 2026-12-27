<?php

namespace Tests\Feature;

use App\Embed;
use App\Jobs\EraseLearner;
use App\Jobs\Transcode;
use App\Models\User;
use Google\Auth\AccessToken;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class IterationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_account_erasure_public_and_api(): void
    {
        $this->get('/delete-account')->assertOk();
        $u = User::factory()->create();
        $u->createToken('test');
        $this->post('/delete-account', ['email' => $u->email, 'password' => 'wrong', 'confirm' => 1])->assertSessionHasErrors();
        $this->assertDatabaseCount('erasures', 0);
        $this->post('/delete-account', ['email' => $u->email, 'password' => 'password', 'confirm' => 1])->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $u->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertNotNull(DB::table('erasures')->value('completed'));
        $this->assertNotNull(DB::table('erasures')->value('notified'));
        $this->seed();
        $u = User::factory()->create();
        DB::table('guides')->insert(['version_id' => 1, 'path' => 'test', 'digest' => 'test', 'sku' => 'internal']);
        DB::table('purchases')->insert(['guide_id' => 1, 'user_id' => $u->id, 'digest' => 'test', 'token' => encrypt('test'), 'state' => 'revoked']);
        DB::table('library')->insert(['user_id' => $u->id, 'version_id' => 1, 'saved' => true, 'downloaded' => false, 'cursor' => 0, 'done' => '[]', 'counters' => '{}', 'serial' => 1]);
        $this->withToken($u->createToken('app')->plainTextToken)->deleteJson('/api/v1/me', ['password' => 'password'])->assertAccepted();
        $this->assertDatabaseCount('library', 0);
        $this->assertDatabaseCount('purchases', 1);
        $this->assertDatabaseMissing('users', ['email' => $u->email]);
        $this->assertSame('Removed', $u->fresh()->name);
        (new EraseLearner($u->id, $u->email))->handle();
        $this->assertDatabaseCount('erasures', 2);
    }

    public function test_provider_scope_expiry_permissions_and_fallbacks(): void
    {
        config(['photos.id' => 'test', 'photos.secret' => 'test', 'app.url' => 'https://studio.example.test']);
        $this->actingAs(User::factory()->create(['role' => 'editor']))->post('/photos/start')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'media']));
        $url = $this->post('/photos/start')->headers->get('Location');
        parse_str(parse_url($url, PHP_URL_QUERY), $params);
        $this->assertSame('https://studio.example.test/photos/callback', $params['redirect_uri']);
        $this->assertSame('https://www.googleapis.com/auth/photospicker.mediaitems.readonly', $params['scope']);
        Http::preventStrayRequests();
        Http::fake(['oauth2.googleapis.com/token' => Http::response(['access_token' => 'fixture']), 'photospicker.googleapis.com/v1/sessions' => Http::response(['id' => 'fixture', 'pickerUri' => 'https://photos.google.com/test']), 'photospicker.googleapis.com/v1/sessions/fixture' => Http::response(['mediaItemsSet' => true]), 'photospicker.googleapis.com/v1/mediaItems*' => Http::response(['mediaItems' => [['id' => 'test', 'type' => 'VIDEO', 'mediaFile' => ['baseUrl' => 'https://lh3.googleusercontent.com/test', 'mediaFileMetadata' => ['videoMetadata' => ['processingStatus' => 'READY']]]]]]), 'lh3.googleusercontent.com/*' => Http::response('', 302, ['Location' => 'https://example.invalid']), 'oauth2.googleapis.com/revoke' => Http::response([]), 'graph.facebook.com/*' => Http::sequence()->push(['html' => 'official'])->push([], 403)]);
        $this->get('/photos/callback?code=test&state='.$params['state'])->assertRedirect('https://photos.google.com/test/autoclose');
        $this->get('/photos/callback?code=test&state='.$params['state'])->assertForbidden();
        DB::table('creators')->insert(['name' => 'Fixture', 'credit' => 'Test only']);
        $input = ['creator_id' => 1, 'scope' => 'Test', 'alt' => 'Test', 'consent' => 1, 'evidence' => 'Test'];
        $this->post('/photos/import', $input)->assertSessionHasErrors('photos');
        $this->assertDatabaseCount('media', 0);
        $this->post('/photos/disconnect')->assertRedirect()->assertSessionMissing('picker');
        Http::assertSent(fn ($r) => $r->url() === 'https://oauth2.googleapis.com/revoke');
        $this->withSession(['picker' => encrypt(['fixture', 'fixture', time() - 1])])->post('/photos/import', $input)->assertStatus(410);
        $this->assertFalse(Embed::instagram('https://www.instagram.com/p/test/'));
        config(['iteration.graph' => 'v27.0', 'iteration.meta' => true, 'iteration.token' => 'fixture']);
        $this->assertTrue(Embed::instagram('https://www.instagram.com/p/test/'));
        $this->assertFalse(Embed::instagram('https://www.instagram.com/p/test/'));
    }

    public function test_disabled_controls_and_consent(): void
    {
        $this->getJson('/api/v1/placements')->assertExactJson(['home' => false, 'master' => false, 'explore' => false, 'category' => false]);
        $this->getJson('/api/v1/health')->assertOk();
        $this->postJson('/api/v1/events', ['event' => 'open', 'consent' => false])->assertUnprocessable();
        $this->assertDatabaseCount('events', 0);
        $this->actingAs(User::factory()->create(['role' => 'owner']));
        $this->post('/controls/ads', ['placement' => 'master', 'enabled' => 1])->assertForbidden();
        $this->post('/controls/ads', ['placement' => 'master', 'enabled' => 0])->assertRedirect();
        $this->assertDatabaseHas('audit', ['action' => 'ads-disabled']);
    }

    public function test_notification_auth_and_duplicate_delivery(): void
    {
        config(['studio.enabled' => true, 'studio.package' => 'internal.test', 'studio.key' => __FILE__, 'studio.audience' => 'fixture', 'studio.subscription' => 'fixture', 'studio.email' => 'fixture']);
        $verifier = \Mockery::mock(AccessToken::class);
        $verifier->shouldReceive('verify')->times(3)->with('test', ['audience' => 'fixture', 'issuer' => 'https://accounts.google.com'])->andReturn(false, ['email' => 'fixture', 'email_verified' => true], ['email' => 'fixture', 'email_verified' => true]);
        $this->app->instance(AccessToken::class, $verifier);
        $path = '/api/v1/play/notifications';
        $msg = ['subscription' => 'fixture', 'message' => ['messageId' => 'test', 'data' => base64_encode(json_encode(['packageName' => 'internal.test', 'testNotification' => []]))]];
        $this->postJson($path, $msg)->assertUnauthorized();
        $this->withToken('test')->postJson($path, $msg)->assertForbidden();
        $this->postJson($path, $msg)->assertNoContent();
        $this->postJson($path, $msg)->assertNoContent();
        $this->assertDatabaseCount('purchase_events', 1);
    }

    public function test_selected_google_video_import_and_worker_failure_retry(): void
    {
        Storage::fake();
        config(['photos.id' => 'fixture', 'photos.secret' => 'fixture']);
        $this->actingAs(User::factory()->create(['role' => 'media']));
        DB::table('creators')->insert(['name' => 'Test', 'credit' => 'Internal']);
        $clip = (new Process(['ffmpeg', '-v', 'error', '-f', 'lavfi', '-i', 'color=blue:size=64x64:duration=0.25', '-c:v', 'libx264', '-movflags', 'frag_keyframe+empty_moov', '-f', 'mp4', 'pipe:1']))->mustRun()->getOutput();
        Http::preventStrayRequests();
        $item = ['id' => 'fixture', 'type' => 'VIDEO', 'mediaFile' => ['baseUrl' => 'https://lh3.googleusercontent.com/private', 'mediaFileMetadata' => ['videoMetadata' => ['processingStatus' => 'READY']]]];
        Http::fake(['oauth2.googleapis.com/revoke' => Http::response([]), 'photospicker.googleapis.com/v1/sessions/*' => Http::response(['mediaItemsSet' => true]), 'photospicker.googleapis.com/v1/mediaItems*' => Http::response(['mediaItems' => [$item]]), 'lh3.googleusercontent.com/private=dv' => Http::response($clip, 200, ['Content-Type' => 'video/mp4'])]);
        $this->withSession(['picker' => encrypt(['fixture', 'fixture', time() + 90])])->post('/photos/import', ['creator_id' => 1, 'scope' => 'Internal', 'alt' => 'Fixture', 'consent' => 1, 'evidence' => 'Test'])->assertSessionHasNoErrors()->assertSessionMissing('picker');
        $m = DB::table('media')->first();
        $this->assertSame('ready', $m->status);
        $this->withSession(['picker' => encrypt(['fixture', 'fixture', time() + 90])])->post('/photos/import', ['creator_id' => 1, 'scope' => 'Test', 'alt' => 'Fixture', 'consent' => 1, 'evidence' => 'Test'])->assertConflict();
        $this->assertDatabaseCount('media', 1);
        Http::assertSent(fn ($r) => $r->url() === 'https://oauth2.googleapis.com/revoke');
        $this->assertStringNotContainsString('googleusercontent', json_encode($m));
        Storage::assertExists($m->poster);
        $this->assertCount(0, Storage::files('quarantine'));
        $this->assertDatabaseHas('audit', ['action' => 'photos-import']);
        $this->post('/studio/retry/'.$m->id)->assertConflict();
        Storage::put('quarantine/fixture', 'invalid');
        DB::table('media')->whereId($m->id)->update(['status' => 'queued', 'path' => 'quarantine/fixture']);
        try {
            (new Transcode($m->id))->handle();
            $this->fail('Invalid file accepted');
        } catch (\RuntimeException) {
            $this->assertDatabaseHas('media', ['status' => 'failed']);
        }
        Storage::put('quarantine/fixture', $clip);
        $this->post('/studio/retry/'.$m->id)->assertRedirect();
        $this->assertDatabaseHas('media', ['status' => 'ready']);
    }

    public function test_limits_and_public_reads(): void
    {
        $this->seed();
        for ($i = 0; $i < 100; $i++) {
            $this->getJson('/api/v1/projects')->assertOk()->assertJsonPath('total', 0);
        }
        $this->getJson('/api/v1/projects')->assertStatus(429);
        $this->travel(2)->minutes();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [])->assertSessionHasErrors();
        }
        $this->post('/login', [])->assertStatus(429);
        $this->travel(2)->minutes();
        $this->actingAs(User::factory()->create(['role' => 'media']));
        for ($i = 0; $i < 40; $i++) {
            $this->postJson('/studio/media', [])->assertUnprocessable();
        }
        $this->postJson('/studio/media', [])->assertStatus(429);
    }
}
