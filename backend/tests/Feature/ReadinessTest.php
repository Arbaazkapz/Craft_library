<?php

namespace Tests\Feature;

use App\Jobs\EraseLearner;
use App\Models\User;
use App\Play;
use Google\Auth\AccessToken;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ReadinessTest extends TestCase
{
    use DatabaseMigrations;

    public function test_link_expiry_rotation_and_recovery(): void
    {
        $links = [];
        Event::listen(MessageSent::class, function ($event) use (&$links) {
            $links[] = trim(explode('#', $event->message->getTextBody())[1]);
        });
        $d = ['email' => 'test@example.org', 'password' => 'long enough fixture'];
        $this->postJson('/api/v1/auth/register', $d)->assertAccepted();
        $form = $d + ['password_confirmation' => $d['password']];
        $this->get('/account/verify')->assertOk()->assertHeader('Referrer-Policy', 'no-referrer');
        $this->postJson('/api/v1/auth/verify', $d)->assertAccepted();
        $this->post('/account/verify', $form + ['secret' => $links[0]])->assertGone();
        $this->travel(31)->minutes();
        $this->post('/account/verify', $form + ['secret' => $links[1]])->assertGone();
        $this->postJson('/api/v1/auth/verify', $d)->assertAccepted();
        $this->post('/account/verify', $form + ['secret' => $links[2]])->assertOk();
        $this->post('/account/verify', $form + ['secret' => $links[2]])->assertGone();
        $this->postJson('/api/v1/auth/verify', $d)->assertAccepted();
        $this->assertCount(3, $links);
        $one = $this->postJson('/api/v1/auth/login', $d)->assertOk()->json('token');
        $this->postJson('/api/v1/auth/login', $d)->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 2);
        $this->travel(2)->minutes();
        $this->postJson('/api/v1/auth/reset', ['email' => 'nobody@example.org'])->assertAccepted();
        $this->postJson('/api/v1/auth/reset', $d)->assertAccepted();
        $this->assertCount(4, $links);
        $p = ['secret' => $links[3], 'password' => 'new unique fixture', 'password_confirmation' => 'new unique fixture'];
        $this->post('/account/reset', $p)->assertOk();
        $this->post('/account/reset', $p)->assertGone();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->withToken($one)->getJson('/api/v1/me')->assertUnauthorized();
        $this->travel(2)->minutes();
        $this->postJson('/api/v1/auth/login', $d)->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', $p + $d)->assertOk();
    }

    public function test_pending_erasure_blocks_both_sessions(): void
    {
        Queue::fake();
        $u = User::factory()->create();
        $other = User::factory()->create();
        $a = $u->createToken('a')->plainTextToken;
        $b = $u->createToken('b')->plainTextToken;
        $this->withToken($a)->deleteJson('/api/v1/me', ['password' => 'wrong'])->assertForbidden();
        $this->deleteJson('/api/v1/me', ['password' => 'password', 'id' => $other->id])->assertAccepted();
        $this->assertNull($other->fresh()->deletion_requested_at);
        $this->app['auth']->forgetGuards();
        $this->withToken($b)->putJson('/api/v1/me', ['awake' => true, 'analytics' => true])->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['email' => $u->email, 'password' => 'password'])->assertUnauthorized();
        Queue::assertPushed(EraseLearner::class);
    }

    public function test_capacity_and_token_expiry(): void
    {
        config(['iteration.free_mb' => 0, 'iteration.queue_limit' => 3]);
        $this->artisan('studio:monitor')->assertSuccessful();
        config(['iteration.queue_limit' => 0]);
        $this->artisan('studio:monitor')->assertFailed();
        config(['iteration.queue_limit' => 2, 'iteration.free_mb' => PHP_INT_MAX]);
        $this->artisan('studio:monitor')->assertFailed();
        $u = User::factory()->create();
        $this->withToken($u->createToken('a', ['learner'], now()->subMinute())->plainTextToken)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_early_void_and_receipt_identity(): void
    {
        $this->seed();
        config(['studio.enabled' => true, 'studio.package' => 'internal.test', 'studio.key' => __FILE__, 'studio.audience' => 'fixture', 'studio.subscription' => 'expected', 'studio.email' => 'fixture']);
        $u = User::factory()->create();
        $token = $u->createToken('test')->plainTextToken;
        \DB::table('guides')->insert(['version_id' => 1, 'path' => 'fixture', 'digest' => 'fake', 'sku' => 'one', 'approved_at' => now()]);
        $verifier = \Mockery::mock(AccessToken::class);
        $verifier->shouldReceive('verify')->andReturn(['email' => 'fixture', 'email_verified' => true]);
        $this->app->instance(AccessToken::class, $verifier);
        $path = '/api/v1/play/notifications';
        $msg = fn ($pkg, $sub, $id) => ['subscription' => $sub, 'message' => ['messageId' => $id, 'data' => base64_encode(json_encode(['packageName' => $pkg, 'voidedPurchaseNotification' => ['purchaseToken' => 'early']]))]];
        $this->withToken('mock')->postJson($path, $msg('internal.test', 'wrong', '1'))->assertForbidden();
        $this->postJson($path, $msg('wrong', 'expected', '1'))->assertUnprocessable();
        foreach (['1', '1', '2'] as $id) {
            $this->postJson($path, $msg('internal.test', 'expected', $id))->assertNoContent();
        }
        $this->assertDatabaseCount('voided_receipts', 1);
        $this->assertDatabaseCount('purchase_events', 2);
        $play = new class extends Play
        {
            protected function client()
            {
                return \Http::acceptJson();
            }
        };
        $this->app->instance(Play::class, $play);
        $response = ['productLineItem' => [['productId' => 'one']], 'obfuscatedExternalAccountId' => Play::account($u->id), 'purchaseStateContext' => ['purchaseState' => 'PURCHASED'], 'acknowledgementState' => 'ACKNOWLEDGEMENT_STATE_ACKNOWLEDGED'];
        \Http::fakeSequence()->push(['packageName' => 'other'] + $response)->push(['productLineItem' => [['productId' => 'other']]] + $response)->push($response);
        $this->withToken($token)->postJson('/api/v1/verify', ['sku' => 'one', 'token' => 'early'])->assertJsonPath('state', 'revoked');
        $input = ['sku' => 'one', 'token' => 'later'];
        $this->postJson('/api/v1/verify', $input)->assertForbidden();
        $this->postJson('/api/v1/verify', $input)->assertForbidden();
        $this->postJson('/api/v1/verify', $input)->assertJsonPath('state', 'active');
        $this->app['auth']->forgetGuards();
        $this->withToken(User::factory()->create()->createToken('other')->plainTextToken)->postJson('/api/v1/verify', $input)->assertForbidden();
        $this->assertDatabaseCount('purchases', 1);
    }

    public function test_picker_cancel_and_remote_expiry(): void
    {
        config(['photos.id' => 'test', 'photos.secret' => 'test']);
        $this->actingAs(User::factory()->create(['role' => 'media']));
        $this->withSession(['oauth_state' => ['value', time() + 20]])->get('/photos/callback?state=value&error=access_denied')->assertSessionMissing('oauth_state')->assertSessionHasErrors('photos');
        \Http::fake(['oauth2.googleapis.com/token' => \Http::response(['access_token' => 'test', 'expires_in' => 60]), 'photospicker.googleapis.com/v1/sessions' => \Http::response(['id' => 'test', 'pickerUri' => 'https://photos.google.com/test', 'expireTime' => gmdate('c', time() + 15)])]);
        $this->withSession(['oauth_state' => ['next', time() + 20]])->get('/photos/callback?state=next&code=example')->assertRedirect();
        $this->assertLessThanOrEqual(time() + 15, decrypt(session('picker'))[2]);
        $this->withSession(['oauth_state' => ['expired', time() - 5]])->get('/photos/callback?state=expired&code=example')->assertForbidden();
    }
}
