<?php

// Override terjemahan Filament (digabung di atas file paket): istilah yang dikenal user, sama dengan login kasir.
return [

    'actions' => [
        'request_password_reset' => [
            'label' => 'Lupa password?',
        ],
    ],

    'form' => [
        'password' => [
            'label' => 'Password',
        ],
    ],

    'messages' => [
        'failed' => 'Email atau password salah.',
    ],

];
