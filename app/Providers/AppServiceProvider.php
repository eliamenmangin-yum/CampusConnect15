<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('database.default') === 'sqlite' || config('app.env') === 'testing') {
            \Illuminate\Support\Facades\Event::listen(\Illuminate\Database\Events\ConnectionEstablished::class, function ($event) {
                if ($event->connection instanceof \Illuminate\Database\SQLiteConnection) {
                    $event->connection->getPdo()->sqliteCreateFunction('FIELD', function (...$args) {
                        $value = array_shift($args);
                        $pos = array_search($value, $args);
                        return $pos === false ? 0 : $pos + 1;
                    });
                }
            });

            try {
                if (\Illuminate\Support\Facades\DB::connection() instanceof \Illuminate\Database\SQLiteConnection) {
                    \Illuminate\Support\Facades\DB::connection()->getPdo()->sqliteCreateFunction('FIELD', function (...$args) {
                        $value = array_shift($args);
                        $pos = array_search($value, $args);
                        return $pos === false ? 0 : $pos + 1;
                    });
                }
            } catch (\Throwable $e) {
                // Ignore if connection not ready yet
            }
        }
    }
}
