<?php

return [
    'enabled' => env('QUERYLOG_ENABLED', true),
    'path' => env('QUERYLOG_PATH', storage_path('logs/querylog')),
    'max_file_size_mb' => env('QUERYLOG_MAX_FILE_SIZE_MB', 100),
    'include_bindings' => env('QUERYLOG_INCLUDE_BINDINGS', true),
];
