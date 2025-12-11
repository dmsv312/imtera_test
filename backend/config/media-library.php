<?php

return [
    'disk_name' => env('MEDIA_DISK', 'public'),

    'max_file_size' => 1024 * 1024 * 100,

    'queue_connection_name' => env('QUEUE_CONNECTION', 'sync'),

    'media_model' => Spatie\MediaLibrary\MediaCollections\Models\Media::class,

    'temporary_directory_path' => storage_path('media-library/temp'),
];
