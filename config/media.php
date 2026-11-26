<?php

return [

    /*
    | Disk that stores vehicle photos. Use "local" in development (private,
    | served through signed temporary URLs) and an S3-compatible disk such as
    | Cloudflare R2 in production. The application code does not change.
    */
    'disk' => env('MEDIA_DISK', 'local'),

    'max_photo_size_kb' => 10240,

    'max_photos_per_vehicle' => 35,

    'accepted_extensions' => ['jpg', 'jpeg', 'png', 'webp', 'heic', 'heif'],

    'thumbnail_width' => 800,

    'url_ttl_minutes' => 30,

];
