<?php

return [
    'home' => 'Back to home',
    'sign_in' => 'Sign in',
    400 => [
        'title' => 'Something got lost in the folds.',
        'description' => 'We couldn’t understand this request. Check the address and try again.',
    ],
    401 => [
        'title' => 'Who’s under the cloak?',
        'description' => 'Sign in to continue.',
    ],
    402 => [
        'title' => 'Payment is required.',
        'description' => 'This request requires payment before you can continue.',
    ],
    403 => [
        'title' => 'The cloak stays closed.',
        'description' => 'You don’t have permission to view this page.',
    ],
    404 => [
        'title' => 'This page went invisible.',
        'description' => 'We couldn’t find the page you were looking for.',
    ],
    405 => [
        'title' => 'That move won’t work here.',
        'description' => 'This page doesn’t support that action.',
    ],
    419 => [
        'title' => 'Your session vanished.',
        'description' => 'Your session expired. Sign in again to continue.',
    ],
    429 => [
        'title' => 'Give the cloak a moment.',
        'description' => 'Too many requests. Wait a little before trying again.',
    ],
    500 => [
        'title' => 'Our cloak got tangled.',
        'description' => 'Something went wrong while loading this page. Please try again in a moment.',
    ],
    503 => [
        'title' => 'The cloak is taking a break.',
        'description' => 'The service is temporarily unavailable. Please try again later.',
    ],
    '4xx' => [
        'title' => 'We couldn’t open this page.',
        'description' => 'Go back home to continue.',
    ],
    '5xx' => [
        'title' => 'The cloak slipped.',
        'description' => 'The service couldn’t complete your request. Please try again later.',
    ],
];
