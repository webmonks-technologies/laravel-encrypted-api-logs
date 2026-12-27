<?php

declare(strict_types=1);

namespace Webmonks\ApiLogs\Tests;

use GuzzleHttp\Psr7\NoSeekStream;
use GuzzleHttp\Psr7\Response as PsrResponse;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase;
use Webmonks\ApiLogs\ApiLog;
use Webmonks\ApiLogs\ApiLogsServiceProvider;

final class ApiLogsTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [ApiLogsServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
        $app['config']->set('database.default', 'test');
        $app['config']->set('database.connections.test', getenv('TEST_MYSQL_PORT')
            ? ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => getenv('TEST_MYSQL_PORT'), 'database' => getenv('TEST_MYSQL_DB'), 'username' => 'root', 'password' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '']
            : ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropAllTables();
        (require __DIR__.'/../database/migrations/2026_01_01_000000_create_api_logs_table.php')->up();

        Route::middleware('api.log')->group(function () {
            Route::any('api/echo', fn () => response()->json(['ok' => true, 'access_token' => 'tok-789', 'note' => 'visible-note'], 201));
            Route::get('api/crash', function () {
                throw new \RuntimeException('boom');
            });
            Route::get('api/stream', fn () => response()->stream(function () {
                echo 'x';
            }));
            Route::get('api/xml', fn () => response('<password>xml-pw</password>', 200, ['Content-Type' => 'text/xml']));
        });
    }

    private function raw(): string
    {
        return json_encode(DB::table('api_logs')->get());
    }

    public function test_incoming_calls_are_encrypted_and_masked(): void
    {
        $user = (new User)->forceFill(['id' => 7]);
        $this->actingAs($user)->postJson('api/echo?api_key=qk-1&page=2', [
            'email' => 'asha@example.com', 'password' => 'pw-123', 'card' => '4111 1111 1111 1111', 'at' => 1735300000000,
            'deep' => [['userOtp' => '445566', 'shipping' => 'Surat']], 'json' => '{"clientSecret":"cs-1","city":"Pune"}',
        ], ['Authorization' => 'Bearer abc.def', 'X-Api-Key' => 'hk-1'])->assertStatus(201);

        $raw = $this->raw();
        foreach (['asha@example.com', 'visible-note', 'Surat', 'qk-1', 'page=2'] as $private) {
            self::assertStringNotContainsString($private, $raw);
        }

        $log = ApiLog::query()->sole();
        self::assertSame(['incoming', 'POST', 'http://localhost/api/echo', 201, '7'], [$log->direction, $log->method, $log->url, (int) $log->status, (string) $log->user_id]);
        self::assertNotNull($log->duration_ms);
        $all = json_encode([$log->request, $log->response]);
        foreach (['pw-123', '4111', '445566', 'cs-1', 'abc.def', 'hk-1', 'qk-1', 'tok-789'] as $secret) {
            self::assertStringNotContainsString($secret, $all);
        }
        $body = $log->request['body'];
        self::assertSame(['asha@example.com', '[card]', 1735300000000, 'Surat'], [$body['email'], $body['card'], $body['at'], $body['deep'][0]['shipping']]);
        self::assertSame('{"clientSecret":"[hidden]","city":"Pune"}', $body['json']);
        self::assertSame('2', $log->request['query']['page']);
        self::assertSame('visible-note', $log->response['body']['note']);
        self::assertArrayNotHasKey('request', $log->toArray());
    }

    public function test_files_forms_errors_streams_and_other_formats(): void
    {
        $this->post('api/echo', ['name' => 'Asha', 'pin' => '1234', 'photo' => UploadedFile::fake()->create('me.pdf', 2)]);
        $this->call('PUT', 'api/echo', [], [], [], ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'], 'name=Ravi&pin=9876');
        $this->get('api/crash')->assertStatus(500);
        $this->get('api/stream');
        $this->get('api/xml');
        $this->postJson('api/echo', ['text' => str_repeat('a', 70000)]);

        $logs = ApiLog::query()->orderBy('id')->get();
        self::assertSame(['Asha', '[hidden]', '[file me.pdf, 2048 bytes]'], [$logs[0]->request['body']['name'], $logs[0]->request['body']['pin'], $logs[0]->request['body']['photo']]);
        self::assertSame(['name' => 'Ravi', 'pin' => '[hidden]'], $logs[1]->request['body']);
        self::assertSame(500, (int) $logs[2]->status);
        self::assertSame('[stream]', $logs[3]->response['body']);
        self::assertSame('[text/xml, 27 bytes, not stored]', $logs[4]->response['body']);
        self::assertSame('[application/json, 70011 bytes, not stored]', $logs[5]->request['body']);
    }

    public function test_outgoing_calls(): void
    {
        Http::fake([
            'pay.test/*' => Http::response(['id' => 'pay_1', 'client_secret' => 'cs-2'], 402, ['Content-Type' => 'application/json']),
            'stream.test/*' => fn () => \GuzzleHttp\Promise\Create::promiseFor(new PsrResponse(200, [], new NoSeekStream(Utils::streamFor('keep me')))),
        ]);
        $response = Http::withToken('out-token')->withOptions([])->post('https://user:urlpw@pay.test/charge?token=qt-1&ref=9', ['amount' => 500, 'cvv' => '321']);
        self::assertSame('pay_1', $response->json('id'));
        self::assertSame('keep me', Http::get('https://stream.test/x')->toPsrResponse()->getBody()->getContents());

        [$pay, $stream] = ApiLog::query()->orderBy('id')->get()->all();
        self::assertSame(['outgoing', 'https://pay.test/charge', 402], [$pay->direction, $pay->url, (int) $pay->status]);
        self::assertSame(['amount' => 500, 'cvv' => '[hidden]'], $pay->request['body']);
        self::assertSame(['id' => 'pay_1', 'client_secret' => '[hidden]'], $pay->response['body']);
        foreach (['out-token', 'urlpw', 'qt-1', 'cs-2'] as $secret) {
            self::assertStringNotContainsString($secret, json_encode([$pay->request, $pay->response]).$this->raw());
        }
        self::assertSame('[stream]', $stream->response['body']);
    }

    public function test_a_failed_connection_is_logged(): void
    {
        try {
            Http::timeout(2)->get('http://127.0.0.1:9/down');
            self::fail('Expected a connection error.');
        } catch (ConnectionException $e) {
            $log = ApiLog::query()->sole();
            self::assertNull($log->status);
            self::assertSame('http://127.0.0.1:9/down', $log->url);
        }
    }

    public function test_switches_and_a_broken_log_never_break_the_call(): void
    {
        config(['api-logs.except' => ['*/api/echo']]);
        $this->getJson('api/echo')->assertStatus(201);
        config(['api-logs.except' => [], 'api-logs.enabled' => false]);
        $this->getJson('api/echo')->assertStatus(201);
        config(['api-logs.enabled' => true, 'api-logs.outgoing' => false]);
        Http::fake();
        Http::get('https://pay.test/x');
        self::assertSame(0, ApiLog::query()->count());

        config(['api-logs.key' => 'too-short']);
        $this->getJson('api/echo')->assertStatus(201);
        self::assertSame(0, ApiLog::query()->count(), 'nothing is stored unencrypted');
    }

    public function test_the_queue_holds_only_encrypted_bodies(): void
    {
        Schema::create('jobs', function ($table) {
            $table->bigIncrements('id');
            $table->string('queue');
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });
        config(['api-logs.queue' => 'logs', 'queue.default' => 'database', 'queue.connections.database' => ['driver' => 'database', 'table' => 'jobs', 'queue' => 'default', 'retry_after' => 90]]);

        $this->postJson('api/echo', ['email' => 'asha@example.com', 'password' => 'pw-123'])->assertStatus(201);
        self::assertSame(0, ApiLog::query()->count());
        $job = DB::table('jobs')->sole();
        self::assertSame('logs', $job->queue);
        foreach (['asha@example.com', 'pw-123', 'visible-note'] as $private) {
            self::assertStringNotContainsString($private, $job->payload);
        }

        $sent = now()->startOfSecond();
        $this->travel(2)->hours();
        $this->artisan('queue:work', ['--once' => true, '--queue' => 'logs'])->assertExitCode(0);
        $log = ApiLog::query()->sole();
        self::assertSame(['asha@example.com', '[hidden]', 201], [$log->request['body']['email'], $log->request['body']['password'], (int) $log->status]);
        self::assertLessThan(60, abs($sent->diffInSeconds($log->created_at)), 'the time of the call, not of the worker');
    }

    public function test_a_queue_that_is_down_does_not_lose_the_log(): void
    {
        config(['api-logs.queue' => 'logs', 'queue.default' => 'database', 'queue.connections.database' => ['driver' => 'database', 'table' => 'missing', 'queue' => 'default', 'retry_after' => 90]]);

        $this->postJson('api/echo', ['email' => 'asha@example.com'])->assertStatus(201);
        self::assertSame('asha@example.com', ApiLog::query()->sole()->request['body']['email']);
        self::assertStringNotContainsString('asha@example.com', $this->raw());
    }

    public function test_only_approved_users_can_open_the_viewer(): void
    {
        config(['api-logs.key' => 'base64:'.base64_encode(str_repeat('z', 32))]);
        $this->postJson('api/echo', ['email' => 'asha@example.com', 'x' => '<script>alert(1)</script>']);
        $id = ApiLog::query()->sole()->id;

        $this->get('api-logs')->assertStatus(403);
        $this->get("api-logs/{$id}")->assertStatus(403);

        Gate::define('viewApiLogs', fn ($user) => $user->id === 1);
        $this->get("api-logs/{$id}")->assertStatus(403);
        $this->actingAs((new User)->forceFill(['id' => 2]))->get("api-logs/{$id}")->assertStatus(403);

        $this->actingAs((new User)->forceFill(['id' => 1]));
        $this->get('api-logs')->assertOk()->assertSee('http://localhost/api/echo')->assertDontSee('asha@example.com');
        $page = $this->get("api-logs/{$id}")->assertOk()->assertSee('asha@example.com')->assertDontSee('<script>alert(1)', false);
        self::assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
        $this->get('api-logs?q=ech_&status=2')->assertOk()->assertSee('No calls match these filters.');
        $this->get('api-logs?q=echo&status=2&direction=incoming&date='.now()->format('Y-m-d'))->assertOk()->assertSee('http://localhost/api/echo');
        $this->get('api-logs?q[]=1&date=x')->assertOk();

        config(['api-logs.key' => null]);
        $this->get("api-logs/{$id}")->assertOk()->assertSee('cannot be decrypted');
    }

    public function test_old_logs_are_deleted_on_a_schedule(): void
    {
        foreach ([40, 5] as $days) {
            ApiLog::query()->create(['direction' => 'incoming', 'method' => 'GET', 'url' => 'x', 'created_at' => now()->subDays($days)]);
        }
        $this->artisan('api-logs:clean', ['--days' => 'abc'])->assertExitCode(1);
        $this->artisan('api-logs:clean')->assertExitCode(0);
        self::assertSame(1, ApiLog::query()->count());

        $commands = array_map(fn ($event) => (string) $event->command, $this->app->make(Schedule::class)->events());
        self::assertStringContainsString('api-logs:clean', implode(' ', $commands));
    }
}
