<?php

return [
    // Online payment through Stripe. Off: no admin screen, no pay button. The client's
    // specification asks for no second payment processor unless they approve one.
    'stripe' => (bool) env('STRIPE_PAYMENTS', false),
];
