<?php

return [
    // Set TRUSTED_PROXIES when something in front of the app ends HTTPS, or the redirect to HTTPS loops.
    'proxies' => env('TRUSTED_PROXIES'),
];
