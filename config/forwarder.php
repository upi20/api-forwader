<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Target Server URL
    |--------------------------------------------------------------------------
    |
    | This is the base URL of the target server (Server B) that this forwarder
    | will proxy requests to. All requests to the /api/forward/* endpoint
    | will be forwarded to this URL.
    |
    | Example: https://api.example.com or http://192.168.1.100:8080
    |
    */
    'target_url' => env('FORWARDER_TARGET_URL', ''),

    /*
    |--------------------------------------------------------------------------
    | Request Timeout
    |--------------------------------------------------------------------------
    |
    | Maximum time in seconds to wait for a response from the target server.
    | If the target server doesn't respond within this time, the request
    | will be aborted and an error will be returned.
    |
    */
    'timeout' => env('FORWARDER_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Connection Timeout
    |--------------------------------------------------------------------------
    |
    | Maximum time in seconds to wait for establishing a connection to
    | the target server. This is separate from the request timeout.
    |
    */
    'connect_timeout' => env('FORWARDER_CONNECT_TIMEOUT', 10),

    /*
    |--------------------------------------------------------------------------
    | Retry Configuration
    |--------------------------------------------------------------------------
    |
    | Number of times to retry a failed request before giving up.
    | Set to 0 to disable retries.
    |
    */
    'retry_times' => env('FORWARDER_RETRY_TIMES', 3),

    /*
    |--------------------------------------------------------------------------
    | Retry Delay
    |--------------------------------------------------------------------------
    |
    | Delay in milliseconds between retry attempts.
    |
    */
    'retry_delay' => env('FORWARDER_RETRY_DELAY', 100),

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    |
    | Enable or disable request/response logging. When enabled, all
    | forwarded requests will be logged to the application log.
    |
    */
    'logging_enabled' => env('FORWARDER_LOGGING', true),

];
