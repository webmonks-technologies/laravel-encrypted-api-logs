<?php

return [
    'enabled' => env('API_LOGS_ENABLED', true),

    // Own key for the logs: "base64:..." in the same format as APP_KEY. Empty uses APP_KEY.
    // Old logs cannot be read after the key changes.
    'key' => env('API_LOGS_KEY'),

    'connection' => env('API_LOGS_CONNECTION'),

    // Name of the queue that writes the logs, for example "default". Empty writes them directly.
    'queue' => env('API_LOGS_QUEUE'),
    'table' => 'api_logs',

    // Calls your app makes with Laravel's HTTP client.
    'outgoing' => env('API_LOGS_OUTGOING', true),

    // Not logged. Matched against the URL without its query string; "*" matches anything.
    'except' => [],

    // Replaced by [hidden] before encryption, at any depth, in headers, query, form and JSON.
    // Case, "-" and "_" are ignored, so "*apikey*" also covers X-Api-Key and api_key.
    // Card numbers are masked wherever they appear.
    'mask' => [
        '*password*', '*passwd*', 'pwd', '*passcode*', '*secret*', '*token*', '*apikey*', '*privatekey*', '*accesskey*', '*credential*',
        '*authorization*', 'cookie', 'setcookie', 'otp', '*otp', 'otpcode', 'pin', 'mpin', 'upipin', 'cvv', 'cvv2', 'cvc', '*signature*',
        'cardnumber', 'pan', 'aadhaar*', 'aadhar*',
    ],

    // Larger bodies are not stored, only their size.
    'max_body_kb' => 64,

    // Delete after this many days, every day through Laravel's scheduler. Null keeps everything.
    'keep_days' => env('API_LOGS_KEEP_DAYS', 30),

    // The page is closed until you define the "viewApiLogs" gate.
    'viewer' => [
        'enabled' => true,
        'path' => 'api-logs',
        'middleware' => ['web'],
    ],
];
