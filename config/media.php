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

    /*
    | Size of the studio results and of the scenes they are composed on (4:3,
    | the ratio used by the main car marketplaces).
    */
    'studio_width' => 2400,

    'studio_height' => 1800,

    'background_thumbnail_width' => 480,

    /*
    | How studio photos are made:
    | - "composite": segmentation, composition on the scene, AI only around the
    |   vehicle and the original pixels pasted back on top.
    | - "generative": the AI receives the yard photo and the scene and returns
    |   the finished photo; the vehicle is redrawn by the model.
    */
    'studio_pipeline' => env('STUDIO_PIPELINE', 'composite'),

];
