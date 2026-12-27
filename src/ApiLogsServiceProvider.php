<?php

declare(strict_types=1);

namespace Webmonks\ApiLogs;

use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Events\ConnectionFailed;
use Illuminate\Http\Client\Events\ResponseReceived;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Webmonks\ApiLogs\Http\LogApiCalls;
use Webmonks\ApiLogs\Http\ViewerController;

class ApiLogsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/api-logs.php', 'api-logs');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'api-logs');
        $this->app['router']->aliasMiddleware('api.log', LogApiCalls::class);

        Event::listen(ResponseReceived::class, static function (ResponseReceived $event) {
            Recorder::outgoing($event->request, $event->response);
        });
        Event::listen(ConnectionFailed::class, static function (ConnectionFailed $event) {
            Recorder::outgoing($event->request, null);
        });

        if (config('api-logs.viewer.enabled') && ! $this->app->routesAreCached()) {
            Route::middleware(array_merge((array) config('api-logs.viewer.middleware'), [Authorize::class.':viewApiLogs']))
                ->prefix(config('api-logs.viewer.path'))
                ->group(static function () {
                    Route::get('/', [ViewerController::class, 'index'])->name('api-logs.index');
                    Route::get('{id}', [ViewerController::class, 'show'])->where('id', '[0-9]+')->name('api-logs.show');
                });
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/api-logs.php' => config_path('api-logs.php')], 'api-logs-config');
            $this->commands([CleanCommand::class]);
            $this->callAfterResolving(Schedule::class, static function (Schedule $schedule) {
                if (config('api-logs.keep_days') !== null) {
                    $schedule->command('api-logs:clean')->daily();
                }
            });
        }
    }
}
