<?php

declare(strict_types=1);

namespace Emanuele\QuerylogSql\Listeners;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Str;

class QueryLogger
{
    public function handle(QueryExecuted $event): void
    {
        if (!config('querylog.enabled', true)) {
            return;
        }

        if ($this->isSelectQuery($event->sql)) {
            return;
        }

        $sql = $this->prepareSql($event->sql, $event->bindings);
        $line = '/* ' . now()->format('Y-m-d H:i:s') . ' */ ' . $this->singleLine($sql);

        $this->appendLine($line);
    }

    private function isSelectQuery(string $sql): bool
    {
        return (bool) preg_match('/^\s*select\b/i', $sql);
    }

    private function prepareSql(string $sql, array $bindings): string
    {
        if (!config('querylog.include_bindings', true)) {
            return $sql;
        }

        $formattedBindings = array_map([$this, 'formatBinding'], $bindings);

        return Str::replaceArray('?', $formattedBindings, $sql);
    }

    private function formatBinding(mixed $binding): string
    {
        if (is_null($binding)) {
            return 'NULL';
        }

        if (is_bool($binding)) {
            return $binding ? '1' : '0';
        }

        if ($binding instanceof \DateTimeInterface) {
            return "'" . $binding->format('Y-m-d H:i:s') . "'";
        }

        if (is_numeric($binding)) {
            return (string) $binding;
        }

        $escaped = str_replace("'", "''", (string) $binding);

        return "'" . $escaped . "'";
    }

    private function singleLine(string $sql): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $sql));
    }

    private function appendLine(string $line): void
    {
        $directory = config('querylog.path', storage_path('logs/querylog'));
        $maxSizeMb = (int) config('querylog.max_file_size_mb', 100);
        $maxBytes = $maxSizeMb * 1024 * 1024;

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $date = now()->toDateString();
        $path = $this->resolveLogFilePath($directory, $date, $maxBytes, $line);

        file_put_contents($path, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    private function resolveLogFilePath(string $directory, string $date, int $maxBytes, string $line): string
    {
        $index = $this->resolveLatestIndex($directory, $date);
        $path = $this->buildLogPath($directory, $date, $index);

        while (file_exists($path) && filesize($path) >= $maxBytes) {
            $index++;
            $path = $this->buildLogPath($directory, $date, $index);
        }

        $estimatedSize = file_exists($path) ? filesize($path) : 0;
        $estimatedSize += strlen($line) + strlen(PHP_EOL);

        if ($estimatedSize > $maxBytes) {
            $index++;
            $path = $this->buildLogPath($directory, $date, $index);
        }

        return $path;
    }

    private function resolveLatestIndex(string $directory, string $date): int
    {
        $pattern = $directory . DIRECTORY_SEPARATOR . 'querylog-' . $date . '-*.log';
        $files = glob($pattern) ?: [];

        $indices = [];
        foreach ($files as $file) {
            if (preg_match('/querylog-' . preg_quote($date, '/') . '-(\d+)\.log$/', $file, $matches)) {
                $indices[] = (int) $matches[1];
            }
        }

        return $indices ? max($indices) : 1;
    }

    private function buildLogPath(string $directory, string $date, int $index): string
    {
        return $directory . DIRECTORY_SEPARATOR . 'querylog-' . $date . '-' . $index . '.log';
    }
}
