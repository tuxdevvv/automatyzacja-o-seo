<?php

return [
    // Shared HMAC key with the home worker. Empty or short = every worker request is refused.
    'secret' => env('WORKER_SECRET', ''),
    'max_clock_skew' => 300,     // seconds a signed request may be early or late
    'lease_seconds' => 900,      // after this a leased task goes back to the queue
    'max_attempts' => 5,
];
