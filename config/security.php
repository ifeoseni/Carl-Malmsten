<?php

return [
    // Administrators must set up two-step sign-in before using the admin.
    'require_mfa' => env('ADMIN_REQUIRE_MFA', env('APP_ENV') === 'production'),

    // First administrator, used once by db:seed. An empty value counts as not set.
    'admin' => [
        'name' => env('ADMIN_NAME') ?: 'Carl',
        'email' => env('ADMIN_EMAIL') ?: 'admin@carlmalmsten.test',
        'password' => env('ADMIN_PASSWORD') ?: null,
    ],
];
