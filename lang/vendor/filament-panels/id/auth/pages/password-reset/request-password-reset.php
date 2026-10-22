<?php

// Override terjemahan Filament (digabung di atas file paket): istilah sama dengan halaman login ("password", bukan "kata sandi").
return [

    'title' => 'Reset password',

    'heading' => 'Lupa password?',

    'form' => [

        'email' => [
            'label' => 'Email',
        ],

        'actions' => [

            'request' => [
                'label' => 'Kirim link reset',
            ],

        ],

    ],

    'notifications' => [

        'sent' => [
            'body' => 'Kalau email itu terdaftar, link reset password masuk dalam beberapa menit. Cek juga folder spam.',
        ],

    ],

];
