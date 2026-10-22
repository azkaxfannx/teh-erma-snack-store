<?php

// Override terjemahan Filament (digabung di atas file paket): istilah sama dengan halaman login ("password", bukan "kata sandi").
return [

    'title' => 'Reset password',

    'heading' => 'Buat password baru',

    'form' => [

        'email' => [
            'label' => 'Email',
        ],

        'password' => [
            'label' => 'Password baru',
            'validation_attribute' => 'password',
        ],

        'password_confirmation' => [
            'label' => 'Ulangi password baru',
        ],

        'actions' => [

            'reset' => [
                'label' => 'Simpan password baru',
            ],

        ],

    ],

];
