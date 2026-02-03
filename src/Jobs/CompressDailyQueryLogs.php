<?php

declare(strict_types=1);

namespace Emanuele\QuerylogSql\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CompressDailyQueryLogs implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(): void
    {
        if (!config('querylog.enabled', true)) {
            return;
        }

        $directory = config('querylog.path', storage_path('logs/querylog'));
        $date = now()->subDay()->toDateString();
        $pattern = $directory . DIRECTORY_SEPARATOR . 'querylog-' . $date . '-*.log';

        $files = glob($pattern) ?: [];
        foreach ($files as $file) {
            $gzipPath = $file . '.gz';
            $this->gzipFile($file, $gzipPath);
        }
    }

    private function gzipFile(string $sourcePath, string $gzipPath): void
    {
        $sourceHandle = fopen($sourcePath, 'rb');
        if ($sourceHandle === false) {
            return;
        }

        $gzipHandle = gzopen($gzipPath, 'wb9');
        if ($gzipHandle === false) {
            fclose($sourceHandle);
            return;
        }

        while (!feof($sourceHandle)) {
            $chunk = fread($sourceHandle, 1024 * 1024);
            if ($chunk === false) {
                break;
            }
            gzwrite($gzipHandle, $chunk);
        }

        fclose($sourceHandle);
        gzclose($gzipHandle);

        if ($this->isGzipValid($gzipPath)) {
            unlink($sourcePath);
        }
    }

    private function isGzipValid(string $gzipPath): bool
    {
        if (!file_exists($gzipPath) || filesize($gzipPath) === 0) {
            return false;
        }

        $handle = gzopen($gzipPath, 'rb');
        if ($handle === false) {
            return false;
        }

        $chunk = gzread($handle, 1);
        gzclose($handle);

        return $chunk !== false;
    }
}
