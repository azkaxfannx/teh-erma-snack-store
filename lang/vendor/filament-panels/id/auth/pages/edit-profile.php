<?php

// Override terjemahan Filament (digabung di atas file paket): "password", bukan "kata sandi".
return [

    'form' => [

        'password' => [
            'label' => 'Password baru',
            'validation_attribute' => 'password',
        ],

        'password_confirmation' => [
            'label' => 'Konfirmasi password baru',
            'validation_attribute' => 'konfirmasi password',
        ],

        'current_password' => [
            'label' => 'Password saat ini',
            'below_content' => 'Demi keamanan, masukkan password saat ini untuk menyimpan perubahan.',
            'validation_attribute' => 'password saat ini',
        ],

    ],

];
