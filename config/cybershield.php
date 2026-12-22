<?php

return [

    // ClamAV runs locally (Docker) and must only listen on 127.0.0.1.
    'clamav' => [
        'host'    => env('CLAMAV_HOST', '127.0.0.1'),
        'port'    => (int) env('CLAMAV_PORT', 3310),
        'timeout' => (float) env('CLAMAV_TIMEOUT', 10),
    ],

    // Maximum upload size for the File Scanner, in kilobytes (10 MB).
    'max_upload_kb' => 10240,

];
