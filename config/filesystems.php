<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // Generated pictures from grading:samples, for trying the grading screens locally.
        'grading_samples' => [
            'driver' => 'local',
            'root' => storage_path('app/grading-samples'),
            'throw' => false,
            'report' => false,
        ],

        // The original phone photos in Cloudflare R2. This app only ever reads them.
        'grading' => [
            'driver' => 's3',
            'key' => env('GRADING_R2_ACCESS_KEY_ID'),
            'secret' => env('GRADING_R2_SECRET_ACCESS_KEY'),
            'region' => 'auto',
            'bucket' => env('GRADING_R2_BUCKET'),
            'endpoint' => env('GRADING_R2_ENDPOINT'),
            'use_path_style_endpoint' => true,
            'response_checksum_validation' => 'when_required',
            'http' => ['connect_timeout' => 5, 'timeout' => 30],
            'read-only' => true,
            'throw' => false,
            'report' => true,
        ],

        // Small copies of those photos for the screens. Private, and can be deleted at any time.
        'grading_derived' => [
            'driver' => 'local',
            'root' => storage_path('app/grading-derived'),
            'throw' => false,
            'report' => true,
        ],

        // Receipt photos from shop visits. Private: only the Data Hub serves them.
        'price_receipts' => [
            'driver' => 'local',
            'root' => storage_path('app/price-receipts'),
            'throw' => true,
            'report' => true,
        ],

        // Photos of damage from laptop customers. Private: only staff who may see the request can open them.
        'trade_in_photos' => [
            'driver' => 'local',
            'root' => storage_path('app/trade-in-photos'),
            'throw' => true,
            'report' => true,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
