<?php

declare(strict_types=1);

namespace Emanuele\QuerylogSql;

use Emanuele\QuerylogSql\Listeners\QueryLogger;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class QueryLogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/querylog.php', 'querylog');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/querylog.php' => config_path('querylog.php'),
        ], 'querylog-config');

        Event::listen(QueryExecuted::class, [QueryLogger::class, 'handle']);
    }
}
