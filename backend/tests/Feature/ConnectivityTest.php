<?php

namespace Tests\Feature;

use App\Catalogue;
use App\Models\User;
use App\Samples;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ConnectivityTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::store('file')->forget('health-ready');
        Storage::fake();
    }

    private function samples(): void
    {
        $this->seed();
        config(['iteration.samples' => true]);
        $this->assertSame(3, Samples::install());
    }

    /** Points the default connection at a closed local port, then restores it. */
    private function withoutDatabase(callable $check): void
    {
        $normal = config('database.default');
        config(['database.connections.gone' => array_merge(config('database.connections.pgsql'), ['host' => '127.0.0.1', 'port' => 1, 'username' => 'private-name', 'password' => 'private-word', 'url' => null]), 'database.default' => 'gone']);
        try {
            $check();
        } finally {
            config(['database.default' => $normal]);
            Cache::store('file')->forget('health-ready');
        }
    }

    public function test_live_and_ready_answer_without_an_account(): void
    {
        $this->getJson('/api/v1/health/live')->assertOk()->assertExactJson(['status' => 'ok']);
        $this->getJson('/api/v1/health/ready')->assertOk()->assertExactJson(['status' => 'ok', 'checks' => ['database' => 'ok', 'storage' => 'ok']]);
        for ($i = 0; $i < 130; $i++) {
            $this->getJson('/api/v1/health/live')->assertOk();
        }
    }

    public function test_database_outage_is_reported_without_details(): void
    {
        $this->withoutDatabase(function () {
            $this->getJson('/api/v1/health/live')->assertOk();
            $this->getJson('/api/v1/health/ready')->assertStatus(503)->assertExactJson(['status' => 'unavailable', 'checks' => ['database' => 'unavailable', 'storage' => 'ok']]);
            $reply = $this->getJson('/api/v1/categories')->assertStatus(503)->assertExactJson(['message' => 'The library is temporarily unavailable.', 'code' => 'database_unavailable']);
            foreach (['private-name', 'private-word', '127.0.0.1', 'SQLSTATE'] as $secret) {
                $this->assertStringNotContainsString($secret, $reply->getContent());
            }
        });
        $this->getJson('/api/v1/categories')->assertOk();
    }

    public function test_faulty_query_is_not_mistaken_for_an_outage(): void
    {
        config(['app.debug' => false]);
        DB::statement('DROP TABLE events');
        $this->postJson('/api/v1/events', ['event' => 'open', 'consent' => true])->assertStatus(500)->assertExactJson(['message' => 'Server Error']);
        DB::statement('CREATE TABLE events (id integer)');
    }

    public function test_connected_library_without_projects_is_a_success(): void
    {
        $this->seed();
        $this->getJson('/api/v1/categories')->assertOk()->assertJsonCount(3, 'data')->assertJsonPath('data.0.name', 'Crochet');
        $this->getJson('/api/v1/projects')->assertOk()->assertJsonPath('total', 0)->assertJsonPath('data', []);
    }

    public function test_samples_are_labelled_and_work_through_the_whole_journey(): void
    {
        $this->samples();
        $list = $this->getJson('/api/v1/projects')->assertOk()->assertJsonPath('total', 3)->json('data');
        foreach ($list as $item) {
            $this->assertStringStartsWith('SAMPLE', $item['title']);
            $this->get($item['cover'])->assertOk()->assertHeader('Content-Type', 'image/jpeg');
            $detail = $this->getJson('/api/v1/projects/'.$item['id'])->assertOk()->assertJsonCount(4, 'steps')->assertJsonPath('guide', null)->json();
            $this->assertStringContainsString('SAMPLE', $detail['notice']);
            foreach ($detail['assets'] as $asset) {
                $this->assertSame($asset['digest'], hash('sha256', Storage::get('samples/'.$item['craft'].($asset['id'] === $detail['cover'] ? '-cover' : '-step').'.jpg')));
            }
            $this->getJson('/api/v1/projects?category='.$item['category_id'])->assertJsonPath('total', 1);
        }
        $this->withToken(User::factory()->create()->createToken('test')->plainTextToken)
            ->putJson('/api/v1/library/'.$list[0]['id'], ['serial' => 0, 'saved' => true, 'downloaded' => false, 'cursor' => 1, 'done' => [0], 'counters' => []])->assertOk();
    }

    public function test_samples_never_expose_real_projects_and_real_publishing_never_exposes_samples(): void
    {
        $this->samples();
        $creator = DB::table('creators')->value('id');
        DB::table('versions')->whereId(4)->update(['state' => 'published', 'creator_id' => $creator]);
        $this->getJson('/api/v1/projects/4')->assertNotFound();
        $this->getJson('/api/v1/projects/5')->assertNotFound();
        $this->assertSame(3, Catalogue::live()->count());
        config(['iteration.publishing' => true, 'iteration.samples' => false]);
        $this->assertSame([4], Catalogue::live()->pluck('id')->all());
        config(['iteration.samples' => true]);
        $this->app['env'] = 'production';
        $this->assertSame([4], Catalogue::live()->pluck('id')->all());
        $this->assertSame(0, Samples::install());
        $this->app['env'] = 'testing';
    }

    public function test_samples_survive_a_restart_that_lost_the_files(): void
    {
        $this->samples();
        $before = DB::table('media')->pluck('digest', 'path')->all();
        Storage::delete(array_keys($before));
        Samples::install();
        $this->assertSame($before, DB::table('media')->pluck('digest', 'path')->all());
        $this->assertDatabaseCount('projects', 42);
        foreach (array_keys($before) as $path) {
            Storage::assertExists($path);
        }
    }
}
